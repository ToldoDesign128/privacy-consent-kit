<?php
/**
 * Registro dei consensi (prova del consenso, art. 7.1 GDPR).
 * Il banner invia ogni scelta a /wp-json/pck/v1/consent con sendBeacon; qui viene salvata con
 * codice del consenso, scelte, versione, data, IP troncato e browser. Le righe più vecchie del
 * periodo di conservazione vengono cancellate ogni giorno.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Consent_Log {

	const DB_VERSION = '1';
	const CRON       = 'pck_purge_consents';
	const METHODS    = array(
		'accept'      => 'Accetta tutti',
		'reject'      => 'Rifiuta',
		'custom'      => 'Personalizzate',
		'x'           => 'Chiuso con la X',
		'close'       => 'Preferenze chiuse senza modifiche',
		'placeholder' => 'Abilitato da un contenuto',
	);

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'pck_consents';
	}

	public static function init() {
		if ( get_option( 'pck_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( self::CRON, array( __CLASS__, 'purge' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 600, 'daily', self::CRON );
		}
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id varchar(32) NOT NULL,
			created_at datetime NOT NULL,
			policy_version varchar(32) NOT NULL DEFAULT '',
			method varchar(16) NOT NULL DEFAULT '',
			choices varchar(255) NOT NULL DEFAULT '',
			ip varchar(64) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at)
		) $charset;" );
		update_option( 'pck_db_version', self::DB_VERSION );
	}

	public static function enabled( $s = null ) {
		$s = $s ? $s : PCK_Settings::get();
		return ! empty( $s['log']['enabled'] );
	}

	public static function endpoint() {
		return rest_url( 'pck/v1/consent' );
	}

	// ------------------------------------------------------------ REST

	public static function routes() {
		register_rest_route( 'pck/v1', '/consent', array(
			'methods'             => 'POST',
			'callback'            => array( __CLASS__, 'receive' ),
			'permission_callback' => '__return_true', // endpoint pubblico: chiunque veda il banner deve poter registrare la scelta
		) );
	}

	/** IPv4 senza l'ultimo ottetto, IPv6 ridotto ai primi 48 bit. */
	public static function truncate_ip( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return preg_replace( '/\.\d+$/', '.0', $ip );
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$bin = inet_pton( $ip );
			return inet_ntop( substr( $bin, 0, 6 ) . str_repeat( "\0", 10 ) );
		}
		return '';
	}

	public static function receive( WP_REST_Request $request ) {
		if ( ! self::enabled() ) {
			return new WP_REST_Response( null, 204 );
		}
		$data = json_decode( $request->get_body(), true );
		if ( ! is_array( $data ) || strlen( $request->get_body() ) > 2000 ) {
			return new WP_Error( 'pck_bad', 'Dati non validi', array( 'status' => 400 ) );
		}
		$id      = (string) ( $data['id'] ?? '' );
		$method  = (string) ( $data['m'] ?? '' );
		$version = (string) ( $data['v'] ?? '' );
		$choices = $data['c'] ?? null;
		$cats    = array_keys( PCK_Services::CATEGORIES );
		if ( ! preg_match( '/^c[a-z0-9]{6,24}$/', $id ) || ! isset( self::METHODS[ $method ] ) || ! preg_match( '/^[0-9a-z]{1,32}$/i', $version ) || ! is_array( $choices ) ) {
			return new WP_Error( 'pck_bad', 'Dati non validi', array( 'status' => 400 ) );
		}
		$clean = array();
		foreach ( $choices as $k => $v ) {
			if ( in_array( $k, $cats, true ) ) {
				$clean[ $k ] = (bool) $v;
			}
		}

		// Limite: 30 registrazioni ogni 10 minuti per indirizzo.
		$ip_raw = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$rl     = 'pck_rl_' . md5( $ip_raw . wp_salt() );
		$count  = (int) get_transient( $rl );
		if ( $count >= 30 ) {
			return new WP_Error( 'pck_rate', 'Troppe richieste', array( 'status' => 429 ) );
		}
		set_transient( $rl, $count + 1, 10 * MINUTE_IN_SECONDS );

		global $wpdb;
		$wpdb->insert( self::table(), array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			'consent_id'     => $id,
			'created_at'     => current_time( 'mysql', true ),
			'policy_version' => $version,
			'method'         => $method,
			'choices'        => wp_json_encode( $clean ),
			'ip'             => self::truncate_ip( $ip_raw ),
			'user_agent'     => substr( sanitize_text_field( $request->get_header( 'user_agent' ) ), 0, 255 ),
		) );
		return new WP_REST_Response( null, 204 );
	}

	// ------------------------------------------------------------ manutenzione

	public static function purge() {
		global $wpdb;
		$s      = PCK_Settings::get();
		$months = max( 1, (int) $s['log']['months'] );
		$limit  = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE created_at < %s', $limit ) ); // phpcs:ignore WordPress.DB
	}

	// ------------------------------------------------------------ lettura per il pannello

	public static function stats( $days = 30 ) {
		global $wpdb;
		$from = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT method, COUNT(*) AS n FROM ' . self::table() . ' WHERE created_at >= %s GROUP BY method', $from ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ $r['method'] ] = (int) $r['n'];
		}
		return $out;
	}

	public static function rows( $search = '', $limit = 50 ) {
		global $wpdb;
		$t = self::table();
		if ( '' !== $search ) {
			return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE consent_id = %s ORDER BY id DESC LIMIT %d", $search, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
		}
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function count() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() ); // phpcs:ignore WordPress.DB
	}

	/** Esporta tutto in CSV (separatore ; per Excel in italiano). */
	public static function export_csv() {
		global $wpdb;
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="registro-consensi-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'Codice consenso', 'Data e ora (UTC)', 'Versione', 'Scelta', 'Categorie accettate', 'IP troncato', 'Browser' ), ';' );
		$offset = 0;
		do {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id ASC LIMIT 1000 OFFSET %d', $offset ), ARRAY_A ); // phpcs:ignore WordPress.DB
			foreach ( $rows as $r ) {
				fputcsv( $out, array( $r['consent_id'], $r['created_at'], $r['policy_version'], self::METHODS[ $r['method'] ] ?? $r['method'], self::accepted( $r['choices'] ), $r['ip'], $r['user_agent'] ), ';' );
			}
			$offset += 1000;
		} while ( count( $rows ) === 1000 );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function accepted( $json ) {
		$c   = json_decode( (string) $json, true );
		$yes = array();
		foreach ( (array) $c as $k => $v ) {
			if ( $v && 'necessary' !== $k && isset( PCK_Services::CATEGORIES[ $k ] ) ) {
				$yes[] = PCK_Services::CATEGORIES[ $k ]['label'];
			}
		}
		return $yes ? implode( ', ', $yes ) : 'solo necessari';
	}

	public static function uninstall() {
		global $wpdb;
		$wpdb->query( 'DROP TABLE IF EXISTS ' . self::table() ); // phpcs:ignore WordPress.DB
	}
}
