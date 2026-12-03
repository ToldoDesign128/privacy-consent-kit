<?php
/**
 * Scansione del sito: plugin attivi + HTML di home, pagine, ultimi articoli e prodotti.
 * Confronta quello che trova con i servizi spuntati e salva il risultato (opzione pck_scan).
 * Gira a mano dal pannello e una volta a settimana con WP-Cron.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Scanner {

	const OPTION   = 'pck_scan';
	const CRON     = 'pck_weekly_scan';
	const MAX_URLS = 20;

	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'cron' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', self::CRON );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	/**
	 * Commenti attivi solo se sono aperti di default, almeno un tipo di contenuto pubblico li supporta
	 * e nessun filtro (per esempio del tema) li chiude con comments_open.
	 */
	private static function comments_enabled() {
		if ( 'open' !== get_option( 'default_comment_status' ) ) {
			return false;
		}
		$supported = false;
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			if ( post_type_supports( $type, 'comments' ) ) {
				$supported = true;
				break;
			}
		}
		return $supported && (bool) apply_filters( 'comments_open', true, 0 );
	}

	/** Segnali aggiuntivi, oltre alle regole di blocco del catalogo. */
	private static function signals() {
		return apply_filters( 'pck_scan_signals', array(
			'turnstile'    => array( 'challenges.cloudflare.com/turnstile' ),
			'recaptcha'    => array( 'google.com/recaptcha', 'recaptcha/api.js' ),
			'gtm'          => array( 'googletagmanager.com/gtm.js' ),
			'google_fonts' => array( 'fonts.googleapis.com', 'fonts.gstatic.com' ),
			'cdn'          => array( 'cdn.jsdelivr.net', 'unpkg.com', 'cdnjs.cloudflare.com' ),
			'brevo'        => array( 'sibforms.com', 'sibautomation.com' ),
			'mailchimp'    => array( 'list-manage.com', 'chimpstatic.com' ),
		) );
	}

	/** Pagine da controllare: home, pagine pubblicate, ultimi articoli, alcuni prodotti. */
	public static function urls() {
		$urls = array( home_url( '/' ) );
		$ids  = get_posts( array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'orderby'        => 'menu_order modified',
			'order'          => 'ASC',
			'fields'         => 'ids',
		) );
		$ids  = array_merge( $ids, get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 4, 'fields' => 'ids' ) ) );
		if ( post_type_exists( 'product' ) ) {
			$ids = array_merge( $ids, get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 2, 'fields' => 'ids' ) ) );
		}
		foreach ( $ids as $id ) {
			$urls[] = get_permalink( $id );
		}
		return array_slice( array_values( array_unique( array_filter( apply_filters( 'pck_scan_urls', $urls ) ) ) ), 0, self::MAX_URLS );
	}

	/**
	 * Esegue la scansione e salva il risultato.
	 * Risultato: found [id => [url, …]], new [ids], missing [ids], errors [url => msg], scanned, time, source.
	 */
	public static function run( $source = 'manual' ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 180 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$found = array();
		$add   = function ( $id, $where ) use ( &$found ) {
			$found[ $id ]   = $found[ $id ] ?? array();
			$found[ $id ][] = $where;
		};

		// Plugin attivi e impostazioni
		$plugins = array(
			'cf7'         => array( 'contact-form-7/wp-contact-form-7.php' ),
			'woocommerce' => array( 'woocommerce/woocommerce.php' ),
			'wpml'        => array( 'sitepress-multilingual-cms/sitepress.php' ),
			'polylang'    => array( 'polylang/polylang.php', 'polylang-pro/polylang.php' ),
			'akismet'     => array( 'akismet/akismet.php' ),
		);
		$active  = (array) get_option( 'active_plugins', array() );
		foreach ( $plugins as $id => $files ) {
			if ( array_intersect( $files, $active ) ) {
				$add( $id, 'plugin attivo' );
			}
		}
		// Google Site Kit carica gtag.js solo con il modulo Analytics attivo: il plugin da solo non basta.
		if ( in_array( 'google-site-kit/google-site-kit.php', $active, true )
			&& in_array( 'analytics-4', (array) get_option( 'googlesitekit_active_modules', array() ), true ) ) {
			$add( 'ga4', 'Site Kit con Analytics' );
		}
		if ( self::comments_enabled() ) {
			$add( 'comments', 'commenti aperti' );
		}

		// HTML delle pagine
		$signals = self::signals();
		$errors  = array();
		$urls    = self::urls();
		foreach ( $urls as $url ) {
			$res = wp_remote_get( $url, array( 'timeout' => 8, 'redirection' => 3, 'sslverify' => false, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
			if ( is_wp_error( $res ) ) {
				$errors[ $url ] = $res->get_error_message();
				continue;
			}
			$code = wp_remote_retrieve_response_code( $res );
			if ( $code >= 400 ) {
				$errors[ $url ] = 'HTTP ' . $code;
				continue;
			}
			$html = self::haystack( (string) wp_remote_retrieve_body( $res ) );
			$path = wp_make_link_relative( $url );
			foreach ( PCK_Services::all() as $id => $svc ) {
				$patterns = array_merge( (array) ( $svc['block'] ?? array() ), $signals[ $id ] ?? array() );
				foreach ( $patterns as $p ) {
					if ( false !== stripos( $html, $p ) ) {
						$add( $id, $path );
						break;
					}
				}
			}
			if ( wp_remote_retrieve_header( $res, 'cf-ray' ) ) {
				$add( 'cloudflare', $path );
			}
		}

		foreach ( $found as $id => $where ) {
			$found[ $id ] = array_values( array_unique( $where ) );
		}
		$result = array(
			'found'   => $found,
			'scanned' => count( $urls ) - count( $errors ),
			'total'   => count( $urls ),
			'errors'  => $errors,
			'time'    => time(),
			'source'  => $source,
		);
		$result = self::compare( $result );
		update_option( self::OPTION, $result, false );
		return $result;
	}

	/**
	 * Estrae solo ciò che carica davvero qualcosa: script JavaScript (src e codice), iframe (src/data-src), fogli di stile e preconnect.
	 * Così un indirizzo citato in un testo, in un link o nel JSON-LD non conta come servizio.
	 */
	public static function haystack( $html ) {
		$parts = array();
		if ( preg_match_all( '#<script\b([^>]*)>(.*?)</script>#is', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $sc ) {
				if ( preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $sc[1], $t ) && ! in_array( strtolower( $t[1] ), array( 'text/javascript', 'application/javascript', 'module', 'text/plain' ), true ) ) {
					continue; // JSON-LD, template, ecc. (text/plain = script già bloccato dal banner: conta)
				}
				$parts[] = $sc[1] . ' ' . $sc[2];
			}
		}
		if ( preg_match_all( '#<(?:iframe|link|img)\b[^>]*>#i', $html, $m ) ) {
			foreach ( $m[0] as $tag ) {
				if ( stripos( $tag, '<link' ) === 0 && ! preg_match( '#rel\s*=\s*["\']?(stylesheet|preconnect|dns-prefetch|preload|modulepreload)#i', $tag ) ) {
					continue;
				}
				if ( stripos( $tag, '<img' ) === 0 && ! preg_match( '#(facebook\.com/tr|linkedin\.com/collect|px\.ads|doubleclick|googleadservices)#i', $tag ) ) {
					continue; // le immagini contano solo se sono pixel di tracciamento
				}
				$parts[] = $tag;
			}
		}
		return implode( "\n", $parts );
	}

	/** Aggiunge al risultato i servizi nuovi e quelli spuntati ma non più trovati. */
	public static function compare( $result, $settings = null ) {
		$s       = $settings ? $settings : PCK_Settings::get();
		$enabled = array_keys( PCK_Services::enabled( $s ) );
		$found   = array_keys( $result['found'] );

		$result['new'] = array_values( array_diff( $found, $enabled ) );

		// "Non più rilevati": solo servizi che la scansione sa riconoscere e solo se ha letto almeno una pagina.
		$detectable = array_merge( array_keys( self::signals() ), array( 'cf7', 'woocommerce', 'wpml', 'polylang', 'akismet', 'comments', 'cloudflare' ) );
		foreach ( PCK_Services::all() as $id => $svc ) {
			if ( ! empty( $svc['block'] ) ) {
				$detectable[] = $id;
			}
		}
		$result['missing'] = $result['scanned'] > 0
			? array_values( array_diff( array_intersect( $enabled, $detectable ), $found ) )
			: array();
		return $result;
	}

	/** Ultimo risultato, ricalcolato sulle impostazioni attuali (così dopo un salvataggio "new" si svuota). */
	public static function last() {
		$r = get_option( self::OPTION );
		return is_array( $r ) && isset( $r['found'] ) ? self::compare( $r ) : null;
	}

	public static function cron() {
		$r = self::run( 'cron' );
		if ( $r['new'] && apply_filters( 'pck_scan_email', true ) ) {
			$labels = array();
			foreach ( $r['new'] as $id ) {
				$labels[] = PCK_Services::get( $id )['label'];
			}
			wp_mail(
				get_option( 'admin_email' ),
				'[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] Nuovi servizi da aggiungere a privacy e cookie policy',
				"Il controllo settimanale ha trovato servizi non ancora presenti nelle policy:\n\n- " . implode( "\n- ", $labels )
				. "\n\nControlla e aggiorna da qui:\n" . admin_url( 'options-general.php?page=privacy-consent-kit&tab=servizi' )
			);
		}
	}
}
