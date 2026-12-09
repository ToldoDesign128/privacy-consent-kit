<?php
/**
 * Banner dei cookie e blocco preventivo.
 * - Stampa la configurazione e consent-banner.js come primo elemento di <head>.
 * - Riscrive l'HTML della pagina: gli script e gli iframe dei servizi soggetti a consenso
 *   diventano type="text/plain" data-category / data-src, e il banner li sblocca dopo il consenso.
 * Se nessun servizio attivo richiede consenso, non viene caricato nulla.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Banner {

	/**
	 * Testi predefiniti del banner: gli stessi di consent-banner.js, qui come chiavi del dizionario inglese.
	 * Nelle pagine italiane non vengono passati (il banner usa i suoi); in quelle inglesi sì, tradotti.
	 */
	const TEXTS = array(
		'title'      => 'Questo sito usa i cookie',
		'text'       => 'Usiamo cookie tecnici necessari al funzionamento del sito e, solo con il tuo consenso, cookie di altre categorie. Chiudendo il banner con la X continui senza accettare.',
		'accept'     => 'Accetta tutti',
		'reject'     => 'Rifiuta',
		'customize'  => 'Personalizza',
		'save'       => 'Salva preferenze',
		'close'      => 'Chiudi senza accettare',
		'policy'     => 'Cookie policy',
		'privacy'    => 'Privacy policy',
		'prefsTitle' => 'Preferenze cookie',
		'always'     => 'Sempre attivi',
		'reopen'     => 'Preferenze cookie',
		'blocked'    => 'Contenuto bloccato: richiede il consenso ai cookie "%s".',
		'enable'     => 'Abilita',
	);

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 0 );
		add_action( 'wp_head', array( __CLASS__, 'policy_css' ), 50 );
	}

	private static function active() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return false;
		}
		if ( isset( $_GET['pck_off'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return false; // utile per diagnosticare problemi di blocco
		}
		return PCK_Services::needs_consent( PCK_Services::enabled() );
	}

	/** Configurazione per consent-banner.js. */
	public static function config() {
		$s        = PCK_Settings::get();
		$services = PCK_Services::localize( PCK_Services::enabled( $s ) );
		$cats     = array();

		foreach ( PCK_Services::used_categories( $services ) as $cat ) {
			$names = array();
			$purge = array();
			foreach ( $services as $svc ) {
				if ( $svc['category'] !== $cat ) {
					continue;
				}
				if ( 'necessary' !== $cat ) {
					$names[] = preg_replace( '/\s*\(.*\)$/', '', $svc['label'] );
				}
				$purge = array_merge( $purge, (array) ( $svc['purge'] ?? array() ) );
			}
			$desc = PCK_I18n::t( PCK_Services::CATEGORIES[ $cat ]['description'] );
			if ( $names ) {
				$desc .= ' ' . sprintf( PCK_I18n::t( 'Servizi: %s.' ), implode( ', ', array_unique( $names ) ) );
			}
			$c = array(
				'id'          => $cat,
				'label'       => PCK_I18n::t( PCK_Services::CATEGORIES[ $cat ]['label'] ),
				'description' => $desc,
			);
			if ( 'necessary' === $cat ) {
				$c['required'] = true;
			}
			if ( $purge ) {
				$c['cookies'] = array_values( array_unique( $purge ) );
			}
			$cats[] = $c;
		}

		$config = array(
			'policyVersion'    => (string) $s['policy_version'],
			'cookiePolicyUrl'  => PCK_Policies::page_url( 'cookie' ),
			'privacyPolicyUrl' => PCK_Policies::page_url( 'privacy' ),
			'color'            => $s['banner']['color'],
			'categories'       => $cats,
		);
		if ( PCK_Consent_Log::enabled( $s ) ) {
			$config['logEndpoint'] = PCK_Consent_Log::endpoint();
		}
		if ( ! $s['banner']['reopen'] ) {
			$config['reopenButton'] = false;
		}
		// Titolo e testo personalizzati nelle impostazioni, per lingua. In inglese gli altri testi sono quelli
		// predefiniti tradotti, e senza titolo o testo inglese personalizzato valgono quelli predefiniti.
		$en    = PCK_I18n::is_en();
		$texts = array_filter( array(
			'title' => $en ? $s['banner']['title_en'] : $s['banner']['title'],
			'text'  => $en ? $s['banner']['text_en'] : $s['banner']['text'],
		) );
		if ( $en ) {
			$texts = array_merge( array_map( array( 'PCK_I18n', 't' ), self::TEXTS ), $texts );
		}
		if ( $texts ) {
			$config['texts'] = $texts;
		}
		return apply_filters( 'pck_banner_config', $config, $s );
	}

	public static function head() {
		if ( ! self::active() ) {
			return;
		}
		$json = wp_json_encode( self::config(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
		echo "<script data-pck-skip>window.PC_CONFIG = " . $json . ";</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<script data-pck-skip src="' . esc_url( PCK_URL . 'assets/consent-banner.js?ver=' . PCK_VERSION ) . '"></script>' . "\n"; // phpcs:ignore WordPress.WP.EnqueuedResources
		// Mostra il codice del consenso dove c'è [pck_consent_id] (utile se l'utente chiede quale scelta è stata registrata).
		echo "<script data-pck-skip>(function(){function f(){var s=window.PrivacyConsent&&PrivacyConsent.get();document.querySelectorAll('[data-pck-consent-id]').forEach(function(e){e.textContent=s?s.id:'" . esc_js( PCK_I18n::t( 'nessuna scelta ancora' ) ) . "';});}document.addEventListener('DOMContentLoaded',f);window.addEventListener('pc:consent',f);})();</script>\n";
	}

	public static function policy_css() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( ! $post || ( ! has_shortcode( $post->post_content, 'pck_privacy_policy' ) && ! has_shortcode( $post->post_content, 'pck_cookie_policy' ) ) ) {
			return;
		}
		echo '<style id="pck-policy-css">.pck-policy table.pck-table{width:100%;border-collapse:collapse;margin:0 0 1.5em;font-size:.92em}.pck-policy .pck-table th,.pck-policy .pck-table td{border:1px solid rgba(0,0,0,.15);padding:.5em .7em;text-align:left;vertical-align:top}.pck-policy .pck-table th{background:rgba(0,0,0,.04)}.pck-policy mark{background:#ffe066;padding:0 .2em}@media(max-width:700px){.pck-policy .pck-table{display:block;overflow-x:auto}}</style>' . "\n";
	}

	// ------------------------------------------------------------ blocco preventivo

	public static function start_buffer() {
		if ( ! self::active() || ! apply_filters( 'pck_autoblock', true ) ) {
			return;
		}
		ob_start( function ( $html ) {
			return self::filter_html( $html );
		} );
	}

	/** Regole di blocco dei servizi attivi soggetti a consenso: [ [pattern, categoria, id], … ]. */
	public static function rules( $services = null ) {
		$services = $services ? $services : PCK_Services::enabled();
		$rules    = array();
		foreach ( $services as $id => $svc ) {
			if ( 'necessary' === $svc['category'] || empty( $svc['block'] ) ) {
				continue;
			}
			foreach ( $svc['block'] as $pattern ) {
				$rules[] = array( $pattern, $svc['category'], $id );
			}
		}
		return apply_filters( 'pck_block_rules', $rules );
	}

	/** Toglie spazi e uniforma gli apici, così "gtag('config', 'G-" trova anche gtag("config","G-…). */
	private static function normalize( $s ) {
		return str_replace( array( ' ', "\n", "\r", "\t", "'" ), array( '', '', '', '', '"' ), $s );
	}

	private static function match( $haystack, $rules ) {
		$haystack = self::normalize( $haystack );
		foreach ( $rules as $r ) {
			if ( false !== stripos( $haystack, self::normalize( $r[0] ) ) ) {
				return $r;
			}
		}
		return null;
	}

	public static function filter_html( $html, $rules = null ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
			return $html; // non è una pagina HTML completa (JSON, XML, frammenti)
		}
		$rules = $rules ? $rules : self::rules();
		if ( ! $rules ) {
			return $html;
		}

		// <script>
		$html = preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script>#is',
			function ( $m ) use ( $rules ) {
				$attrs = $m[1];
				if ( preg_match( '#\bdata-(category|pck-skip)\b#i', $attrs ) ) {
					return $m[0];
				}
				if ( preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $attrs, $t ) && ! in_array( strtolower( $t[1] ), array( 'text/javascript', 'application/javascript', 'module' ), true ) ) {
					return $m[0]; // JSON-LD, template, ecc.
				}
				$src = preg_match( '#\bsrc\s*=\s*(["\'])(.*?)\1#i', $attrs, $sm ) ? $sm[2] : '';
				$hit = self::match( $src . ' ' . $m[2], $rules );
				if ( ! $hit || apply_filters( 'pck_skip_script', false, $m[0], $hit ) ) {
					return $m[0];
				}
				$attrs = preg_replace( '#\s+type\s*=\s*(["\']).*?\1#i', '', $attrs );
				return '<script type="text/plain" data-category="' . esc_attr( $hit[1] ) . '" data-pck-service="' . esc_attr( $hit[2] ) . '"' . $attrs . '>' . $m[2] . '</script>';
			},
			$html
		);

		// <iframe>
		$html = preg_replace_callback(
			'#<iframe\b([^>]*)>#i',
			function ( $m ) use ( $rules ) {
				$attrs = $m[1];
				if ( preg_match( '#\bdata-category\b#i', $attrs ) || ! preg_match( '#\ssrc\s*=\s*(["\'])(.*?)\1#i', $attrs, $sm ) ) {
					return $m[0];
				}
				$hit = self::match( $sm[2], $rules );
				if ( ! $hit ) {
					return $m[0];
				}
				$src   = str_ireplace( array( 'www.youtube.com/embed', '//youtube.com/embed' ), array( 'www.youtube-nocookie.com/embed', '//www.youtube-nocookie.com/embed' ), $sm[2] );
				$attrs = str_replace( $sm[0], ' data-src=' . $sm[1] . $src . $sm[1], $attrs );
				return '<iframe data-category="' . esc_attr( $hit[1] ) . '" data-pck-service="' . esc_attr( $hit[2] ) . '"' . $attrs . '>';
			},
			$html
		);

		return $html;
	}
}
