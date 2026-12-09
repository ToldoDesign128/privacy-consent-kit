<?php
/**
 * Aggiornamenti dalle release GitHub.
 * Il repository si legge dall'intestazione "Update URI" del plugin (https://github.com/<owner>/<repo>).
 * WordPress chiama il filtro update_plugins_github.com: qui si legge l'ultima release e, se la
 * versione è più alta, si propone l'aggiornamento con lo zip allegato alla release.
 * Repository privato: definire in wp-config.php PCK_GITHUB_TOKEN con un token di sola lettura.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Updater {

	const CACHE = 'pck_github_release';

	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'details' ), 10, 3 );
		add_filter( 'http_request_args', array( __CLASS__, 'auth' ), 10, 2 );
		// Priorità 1: la cache va svuotata prima di wp_update_plugins(), agganciato allo stesso hook con
		// priorità 10. Prima della 0.4.1 girava dopo, e il primo "Controlla di nuovo" leggeva la release in cache.
		add_action( 'load-update-core.php', array( __CLASS__, 'flush_on_force_check' ), 1 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ) );
	}

	/** [owner, repo] dall'Update URI, o null. */
	public static function repo() {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$uri = get_plugin_data( PCK_FILE, false, false )['UpdateURI'] ?? '';
		$uri = apply_filters( 'pck_update_uri', $uri );
		if ( preg_match( '#^https://github\.com/([\w.-]+)/([\w.-]+)/?$#', $uri, $m ) ) {
			return array( $m[1], $m[2] );
		}
		return null;
	}

	private static function token() {
		return defined( 'PCK_GITHUB_TOKEN' ) ? PCK_GITHUB_TOKEN : '';
	}

	/** Ultima release (in cache per 6 ore). Restituisce [version, package, url, notes, published] o null. */
	public static function release( $force = false ) {
		$cached = get_site_transient( self::CACHE );
		if ( ! $force && is_array( $cached ) ) {
			return $cached['version'] ? $cached : null;
		}
		$repo = self::repo();
		if ( ! $repo ) {
			return null;
		}
		$headers = array( 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'privacy-consent-kit' );
		if ( self::token() ) {
			$headers['Authorization'] = 'Bearer ' . self::token();
		}
		$res = wp_remote_get( 'https://api.github.com/repos/' . $repo[0] . '/' . $repo[1] . '/releases/latest', array( 'timeout' => 10, 'headers' => $headers ) );
		$out = array( 'version' => '' );
		if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
			$rel = json_decode( wp_remote_retrieve_body( $res ), true );
			$zip = null;
			foreach ( (array) ( $rel['assets'] ?? array() ) as $a ) {
				if ( preg_match( '/\.zip$/i', $a['name'] ?? '' ) ) {
					$zip = $a;
					break;
				}
			}
			if ( $zip && ! empty( $rel['tag_name'] ) ) {
				$out = array(
					'version'   => ltrim( $rel['tag_name'], 'vV' ),
					// Con il token si scarica dall'API (funziona anche per i repository privati).
					'package'   => self::token() ? $zip['url'] : $zip['browser_download_url'],
					'url'       => $rel['html_url'] ?? 'https://github.com/' . $repo[0] . '/' . $repo[1],
					'notes'     => (string) ( $rel['body'] ?? '' ),
					'published' => (string) ( $rel['published_at'] ?? '' ),
				);
			}
		}
		// Anche un errore va in cache (1 ora), per non interrogare GitHub a ogni pagina.
		set_site_transient( self::CACHE, $out, $out['version'] ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $out['version'] ? $out : null;
	}

	public static function check( $update, $plugin_data, $plugin_file ) {
		if ( plugin_basename( PCK_FILE ) !== $plugin_file ) {
			return $update;
		}
		$rel = self::release();
		if ( ! $rel ) {
			return $update;
		}
		return array(
			'id'           => $plugin_data['UpdateURI'],
			'slug'         => dirname( $plugin_file ),
			'version'      => $rel['version'],
			'new_version'  => $rel['version'],
			'url'          => $rel['url'],
			'package'      => version_compare( $rel['version'], PCK_VERSION, '>' ) ? $rel['package'] : '',
			'requires_php' => '7.4',
		);
	}

	/** Finestra "Visualizza dettagli" con le note della release. */
	public static function details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || dirname( plugin_basename( PCK_FILE ) ) !== ( $args->slug ?? '' ) ) {
			return $result;
		}
		$rel = self::release();
		if ( ! $rel ) {
			return $result;
		}
		return (object) array(
			'name'          => 'Privacy Consent Kit',
			'slug'          => $args->slug,
			'version'       => $rel['version'],
			'author'        => 'Federico Toldo',
			'homepage'      => $rel['url'],
			'requires_php'  => '7.4',
			'last_updated'  => $rel['published'],
			'download_link' => $rel['package'],
			'sections'      => array( 'changelog' => wpautop( esc_html( $rel['notes'] ? $rel['notes'] : 'Nessuna nota per questa versione.' ) ) ),
		);
	}

	/** Per i repository privati: aggiunge il token al download dello zip dall'API di GitHub. */
	public static function auth( $args, $url ) {
		$repo = self::token() ? self::repo() : null;
		if ( $repo && 0 === strpos( $url, 'https://api.github.com/repos/' . $repo[0] . '/' . $repo[1] . '/releases/assets/' ) ) {
			$args['headers']                  = (array) ( $args['headers'] ?? array() );
			$args['headers']['Authorization'] = 'Bearer ' . self::token();
			$args['headers']['Accept']        = 'application/octet-stream';
			$args['headers']['User-Agent']    = 'privacy-consent-kit';
		}
		return $args;
	}

	public static function flush_on_force_check() {
		if ( isset( $_GET['force-check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::flush();
		}
	}

	public static function flush() {
		delete_site_transient( self::CACHE );
	}
}
