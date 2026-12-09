<?php
defined( 'ABSPATH' ) || exit;

class PCK_Settings {

	const TYPES = array(
		'impresa'      => 'Impresa o professionista',
		'associazione' => 'Associazione / ETS',
		'scuola'       => 'Scuola o ente pubblico',
	);

	public static function defaults() {
		return array(
			'owner'          => array(
				'name'    => '',
				'brand'   => '',
				'address' => '',
				'vat'     => '',
				'email'   => get_option( 'admin_email' ),
				'pec'     => '',
				'phone'   => '',
				'type'    => 'impresa',
				'dpo'     => '',
				'registry' => '',
			),
			'hosting'        => array(
				'provider' => '',
				'country'  => 'Italia',
				'mail'     => '',
			),
			'services'       => array(),
			'retention'      => 24,
			'extra'          => '',
			'banner'         => array(
				'color'    => '#1a1a1a',
				'reopen'   => 1,
				'title'    => '',
				'text'     => '',
				'title_en' => '',
				'text_en'  => '',
			),
			'pages'          => array(
				'privacy' => 0,
				'cookie'  => 0,
				'terms'   => 0,
			),
			'log'            => array(
				'enabled' => 1,
				'months'  => 24,
			),
			'terms'          => array(
				'type'          => 'none',
				'shipping'      => '',
				'payments'      => '',
				'return_cost'   => 'consumer',
				'return_address' => '',
				'withdraw_url'  => '',
				'adr'           => '',
				'law_city'      => '',
			),
			'terms_updated'  => current_time( 'Y-m-d' ),
			'policy_version' => gmdate( 'YmdHi' ),
			'updated'        => current_time( 'Y-m-d' ),
		);
	}

	public static function get() {
		$saved = get_option( PCK_OPTION, array() );
		$def   = self::defaults();
		$out   = array_merge( $def, is_array( $saved ) ? $saved : array() );
		foreach ( array( 'owner', 'hosting', 'banner', 'pages', 'log', 'terms' ) as $k ) {
			$out[ $k ] = array_merge( $def[ $k ], isset( $saved[ $k ] ) && is_array( $saved[ $k ] ) ? $saved[ $k ] : array() );
		}
		$out['services'] = array_values( array_intersect( (array) $out['services'], array_keys( PCK_Services::all() ) ) );
		return $out;
	}

	/** Pulisce i dati arrivati dal form e salva. Aggiorna data e versione se cambiano i contenuti. */
	public static function save_from_request( $post ) {
		$old = self::get();
		$new = $old;

		if ( isset( $post['owner'] ) ) {
			$o            = (array) $post['owner'];
			$new['owner'] = array(
				'name'    => sanitize_text_field( $o['name'] ?? '' ),
				'brand'   => sanitize_text_field( $o['brand'] ?? '' ),
				'address' => sanitize_text_field( $o['address'] ?? '' ),
				'vat'     => sanitize_text_field( $o['vat'] ?? '' ),
				'email'   => sanitize_email( $o['email'] ?? '' ),
				'pec'     => sanitize_email( $o['pec'] ?? '' ),
				'phone'   => sanitize_text_field( $o['phone'] ?? '' ),
				'type'    => array_key_exists( $o['type'] ?? '', self::TYPES ) ? $o['type'] : 'impresa',
				'dpo'     => sanitize_text_field( $o['dpo'] ?? '' ),
				'registry' => sanitize_text_field( $o['registry'] ?? '' ),
			);
			$h              = (array) ( $post['hosting'] ?? array() );
			$new['hosting'] = array(
				'provider' => sanitize_text_field( $h['provider'] ?? '' ),
				'country'  => sanitize_text_field( $h['country'] ?? '' ),
				'mail'     => sanitize_text_field( $h['mail'] ?? '' ),
			);
			$new['retention'] = max( 1, min( 120, (int) ( $post['retention'] ?? 24 ) ) );
			$new['extra']     = sanitize_textarea_field( $post['extra'] ?? '' );
		}

		if ( isset( $post['services_submitted'] ) ) {
			$ids             = array_map( 'sanitize_key', (array) ( $post['services'] ?? array() ) );
			$new['services'] = array_values( array_intersect( $ids, array_keys( PCK_Services::all() ) ) );
		}

		if ( isset( $post['banner'] ) ) {
			$b             = (array) $post['banner'];
			$new['banner'] = array(
				'color'    => sanitize_hex_color( $b['color'] ?? '' ) ? sanitize_hex_color( $b['color'] ) : '#1a1a1a',
				'reopen'   => empty( $b['reopen'] ) ? 0 : 1,
				'title'    => sanitize_text_field( $b['title'] ?? '' ),
				'text'     => sanitize_textarea_field( $b['text'] ?? '' ),
				'title_en' => sanitize_text_field( $b['title_en'] ?? '' ),
				'text_en'  => sanitize_textarea_field( $b['text_en'] ?? '' ),
			);
		}

		if ( isset( $post['log_submitted'] ) ) {
			$l          = (array) ( $post['log'] ?? array() );
			$new['log'] = array(
				'enabled' => empty( $l['enabled'] ) ? 0 : 1,
				'months'  => max( 1, min( 120, (int) ( $l['months'] ?? 24 ) ) ),
			);
		}

		if ( isset( $post['terms'] ) ) {
			$t            = (array) $post['terms'];
			$new['terms'] = array(
				'type'           => in_array( $t['type'] ?? '', array( 'none', 'legal', 'sales' ), true ) ? $t['type'] : 'none',
				'shipping'       => sanitize_textarea_field( $t['shipping'] ?? '' ),
				'payments'       => sanitize_text_field( $t['payments'] ?? '' ),
				'return_cost'    => 'seller' === ( $t['return_cost'] ?? '' ) ? 'seller' : 'consumer',
				'return_address' => sanitize_text_field( $t['return_address'] ?? '' ),
				'withdraw_url'   => esc_url_raw( $t['withdraw_url'] ?? '' ),
				'adr'            => sanitize_text_field( $t['adr'] ?? '' ),
				'law_city'       => sanitize_text_field( $t['law_city'] ?? '' ),
			);
		}
		if ( $old['terms'] !== $new['terms'] || $old['owner'] !== $new['owner'] ) {
			$new['terms_updated'] = current_time( 'Y-m-d' );
		}

		// Data dell'informativa: cambia solo se cambia qualcosa che finisce nei testi.
		$content_keys = array( 'owner', 'hosting', 'services', 'retention', 'extra', 'log' );
		foreach ( $content_keys as $k ) {
			if ( $old[ $k ] !== $new[ $k ] ) {
				$new['updated'] = current_time( 'Y-m-d' );
				break;
			}
		}
		// Il banner si ripresenta solo se cambiano i servizi soggetti a consenso.
		if ( self::consent_signature( $old ) !== self::consent_signature( $new ) ) {
			$v = gmdate( 'YmdHis' );
			// Deve sempre cambiare, anche con due modifiche nello stesso secondo.
			$new['policy_version'] = strcmp( $v, (string) $old['policy_version'] ) > 0 ? $v : (string) $old['policy_version'] . 'b';
		}

		update_option( PCK_OPTION, $new );
		return $new;
	}

	private static function consent_signature( $s ) {
		$ids = array();
		foreach ( PCK_Services::enabled( $s ) as $id => $svc ) {
			if ( 'necessary' !== $svc['category'] ) {
				$ids[] = $id;
			}
		}
		sort( $ids );
		return implode( ',', $ids );
	}

	/** Aggiunge e/o toglie servizi passando dal salvataggio normale (aggiorna data e versione del consenso). */
	public static function change_services( $add, $remove = array() ) {
		$s   = self::get();
		$ids = array_values( array_diff( array_unique( array_merge( $s['services'], (array) $add ) ), (array) $remove ) );
		return self::save_from_request( array( 'services_submitted' => 1, 'services' => $ids ) );
	}

	public static function set_pages( $privacy_id, $cookie_id, $terms_id = null ) {
		$s          = self::get();
		$s['pages'] = array(
			'privacy' => (int) $privacy_id,
			'cookie'  => (int) $cookie_id,
			'terms'   => null === $terms_id ? (int) $s['pages']['terms'] : (int) $terms_id,
		);
		update_option( PCK_OPTION, $s );
	}

	/** Campi del titolare ancora vuoti (per gli avvisi nel pannello). */
	public static function missing( $s = null ) {
		$s       = $s ? $s : self::get();
		$labels  = array( 'name' => 'Ragione sociale o nome', 'address' => 'Sede', 'vat' => 'P.IVA / C.F.', 'email' => 'Email per la privacy' );
		$missing = array();
		foreach ( $labels as $k => $l ) {
			if ( '' === trim( (string) $s['owner'][ $k ] ) ) {
				$missing[] = $l;
			}
		}
		if ( '' === trim( $s['hosting']['provider'] ) ) {
			$missing[] = 'Fornitore di hosting';
		}
		if ( 'scuola' === $s['owner']['type'] && '' === trim( $s['owner']['dpo'] ) ) {
			$missing[] = 'DPO (obbligatorio per scuole ed enti pubblici)';
		}
		return $missing;
	}
}
