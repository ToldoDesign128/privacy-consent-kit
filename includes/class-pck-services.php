<?php
/**
 * Catalogo dei servizi: per ciascuno finalità, fornitore, cookie e regole di blocco preventivo.
 *
 * category: necessary | functional | analytics | marketing
 * purposes: chiavi delle finalità della privacy policy che il servizio attiva (vedi PCK_Policies::purposes()).
 * cookies:  [ nome, durata, '1' prima parte / '3' terza parte ]
 * block:    sottostringhe cercate in src/testo degli <script> e nel src degli <iframe> per il blocco preventivo.
 *           Usate solo per categorie diverse da "necessary".
 * en:       testi per le pagine in inglese (label, purpose, privacy, eventualmente policy_url e cookies),
 *           che sostituiscono quelli italiani. Paese e durate dei cookie si traducono da soli con il
 *           dizionario (includes/lang/en.php); in 'en' servono solo se il dizionario non li conosce.
 *           Vale anche per i servizi aggiunti con il filtro pck_services.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Services {

	const CATEGORIES = array(
		'necessary'  => array( 'label' => 'Necessari', 'description' => 'Indispensabili al funzionamento e alla sicurezza del sito. Non richiedono consenso.' ),
		'functional' => array( 'label' => 'Funzionali', 'description' => 'Contenuti incorporati da altri siti, come mappe e video.' ),
		'analytics'  => array( 'label' => 'Statistici', 'description' => 'Ci aiutano a capire come viene usato il sito, con dati aggregati.' ),
		'marketing'  => array( 'label' => 'Marketing', 'description' => 'Misurano le campagne pubblicitarie e permettono di mostrarti annunci pertinenti.' ),
	);

	const GROUPS = array(
		'base'      => 'Sito e sicurezza',
		'forms'     => 'Moduli e newsletter',
		'shop'      => 'E-commerce e lingue',
		'analytics' => 'Statistiche',
		'marketing' => 'Marketing e pubblicità',
		'embed'     => 'Contenuti incorporati',
		'external'  => 'Risorse esterne',
	);

	/**
	 * Catalogo dei servizi, filtrabile con pck_services.
	 * La cache contiene solo il catalogo di base: il filtro si applica a ogni chiamata,
	 * così valgono anche i servizi aggiunti da un tema o da un plugin che registra il
	 * filtro dopo la prima chiamata (prima della 0.3.3 il filtro valeva solo la prima volta).
	 */
	public static function all() {
		static $services = null;
		if ( null !== $services ) {
			return apply_filters( 'pck_services', $services );
		}
		$services = array(

			// ---- Sito e sicurezza
			'wordpress'    => array(
				'label'      => 'WordPress (sempre attivo)',
				'group'      => 'base',
				'category'   => 'necessary',
				'provider'   => '',
				'country'    => '',
				'policy_url' => '',
				'purpose'    => 'Accesso all\'area di amministrazione. Installati solo a chi accede al pannello, non ai visitatori.',
				'cookies'    => array(
					array( 'wordpress_logged_in_*, wordpress_sec_*', 'sessione o 14 giorni', '1' ),
					array( 'wordpress_test_cookie', 'sessione', '1' ),
					array( 'wp-settings-*, wp-settings-time-*', '1 anno', '1' ),
				),
				'purposes'   => array(),
				'locked'     => true,
				'en'         => array(
					'label'   => 'WordPress (always active)',
					'purpose' => 'Access to the administration area. Set only for people who log in to the dashboard, not for visitors.',
				),
			),
			'comments'     => array(
				'label'      => 'Commenti di WordPress',
				'group'      => 'base',
				'category'   => 'necessary',
				'provider'   => '',
				'country'    => '',
				'policy_url' => '',
				'purpose'    => 'Ricordano nome ed email di chi commenta, solo se l\'utente lo sceglie.',
				'cookies'    => array( array( 'comment_author_*', '1 anno', '1' ) ),
				'purposes'   => array( 'commenti' ),
				'privacy'    => '',
				'en'         => array(
					'label'   => 'WordPress comments',
					'purpose' => 'Remember the name and email of people who comment, only if they choose so.',
				),
			),
			'akismet'      => array(
				'label'      => 'Akismet (antispam commenti)',
				'group'      => 'base',
				'category'   => 'necessary',
				'provider'   => 'Automattic Inc.',
				'country'    => 'USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://automattic.com/privacy/',
				'privacy'    => 'filtro antispam dei commenti e dei moduli',
				'purposes'   => array( 'sicurezza' ),
				'cookies'    => array(),
				'en'         => array(
					'label'   => 'Akismet (comment anti-spam)',
					'privacy' => 'anti-spam filtering of comments and forms',
				),
			),
			'cloudflare'   => array(
				'label'      => 'Cloudflare (CDN / protezione del sito)',
				'group'      => 'base',
				'category'   => 'necessary',
				'provider'   => 'Cloudflare, Inc.',
				'country'    => 'USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://www.cloudflare.com/privacypolicy/',
				'privacy'    => 'distribuzione del sito e protezione da attacchi',
				'purpose'    => 'Distinguono il traffico legittimo dai bot.',
				'cookies'    => array( array( '__cf_bm', '30 minuti', '3' ), array( 'cf_clearance', '1 anno', '3' ) ),
				'purposes'   => array( 'sicurezza' ),
				'en'         => array(
					'label'   => 'Cloudflare (CDN / site protection)',
					'privacy' => 'delivery of the website and protection against attacks',
					'purpose' => 'Tell legitimate traffic apart from bots.',
				),
			),

			// ---- Moduli e newsletter
			'cf7'          => array(
				'label'      => 'Contact Form 7 (modulo contatti)',
				'group'      => 'forms',
				'category'   => 'necessary',
				'provider'   => '',
				'country'    => '',
				'policy_url' => '',
				'purposes'   => array( 'contatti' ),
				'cookies'    => array(),
				'en'         => array(
					'label' => 'Contact Form 7 (contact form)',
				),
			),
			'turnstile'    => array(
				'label'      => 'Cloudflare Turnstile (antispam moduli)',
				'group'      => 'forms',
				'category'   => 'necessary',
				'provider'   => 'Cloudflare, Inc.',
				'country'    => 'USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://www.cloudflare.com/privacypolicy/',
				'privacy'    => 'verifica antispam dei moduli (distingue le persone dai bot analizzando dati tecnici del browser e l\'indirizzo IP)',
				'purpose'    => 'Protegge i moduli da spam e bot. Non installa cookie di profilazione.',
				'cookies'    => array( array( 'Turnstile (nessun cookie di profilazione)', 'il tempo della verifica', '3' ) ),
				'purposes'   => array( 'sicurezza' ),
				'en'         => array(
					'label'   => 'Cloudflare Turnstile (form anti-spam)',
					'privacy' => 'anti-spam check of forms (tells people apart from bots by analysing technical browser data and the IP address)',
					'purpose' => 'Protects forms from spam and bots. Does not set profiling cookies.',
					'cookies' => array( array( 'Turnstile (no profiling cookies)', 'the duration of the check', '3' ) ),
				),
			),
			'recaptcha'    => array(
				'label'      => 'Google reCAPTCHA',
				'group'      => 'forms',
				'category'   => 'necessary',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'verifica antispam dei moduli',
				'purpose'    => 'Protegge i moduli da spam e bot.',
				'cookies'    => array( array( '_GRECAPTCHA', '6 mesi', '3' ) ),
				'purposes'   => array( 'sicurezza' ),
				'en'         => array(
					'label'   => 'Google reCAPTCHA',
					'privacy' => 'anti-spam check of forms',
					'purpose' => 'Protects forms from spam and bots.',
				),
			),
			'brevo'        => array(
				'label'      => 'Brevo (newsletter)',
				'group'      => 'forms',
				'category'   => 'necessary',
				'provider'   => 'Sendinblue SAS (Brevo)',
				'country'    => 'Francia (UE)',
				'policy_url' => 'https://www.brevo.com/it/legal/privacypolicy/',
				'privacy'    => 'invio della newsletter',
				'purposes'   => array( 'newsletter' ),
				'cookies'    => array(),
				'en'         => array(
					'label'      => 'Brevo (newsletter)',
					'privacy'    => 'sending the newsletter',
					'policy_url' => 'https://www.brevo.com/legal/privacypolicy/',
				),
			),
			'mailchimp'    => array(
				'label'      => 'Mailchimp (newsletter)',
				'group'      => 'forms',
				'category'   => 'necessary',
				'provider'   => 'Intuit Inc. (Mailchimp)',
				'country'    => 'USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://www.intuit.com/privacy/statement/',
				'privacy'    => 'invio della newsletter',
				'purposes'   => array( 'newsletter' ),
				'cookies'    => array(),
				'en'         => array(
					'label'   => 'Mailchimp (newsletter)',
					'privacy' => 'sending the newsletter',
				),
			),

			// ---- E-commerce e lingue
			'woocommerce'  => array(
				'label'      => 'WooCommerce (negozio online)',
				'group'      => 'shop',
				'category'   => 'necessary',
				'provider'   => '',
				'country'    => '',
				'policy_url' => '',
				'purpose'    => 'Gestiscono il carrello e la sessione d\'acquisto.',
				'cookies'    => array(
					array( 'woocommerce_cart_hash, woocommerce_items_in_cart', 'sessione', '1' ),
					array( 'wp_woocommerce_session_*', '2 giorni', '1' ),
				),
				'purposes'   => array( 'ordini' ),
				'en'         => array(
					'label'   => 'WooCommerce (online shop)',
					'purpose' => 'Manage the cart and the checkout session.',
				),
			),
			'wpml'         => array(
				'label'      => 'WPML (sito multilingua)',
				'group'      => 'shop',
				'category'   => 'necessary',
				'provider'   => '',
				'country'    => '',
				'policy_url' => '',
				'purpose'    => 'Ricorda la lingua scelta.',
				'cookies'    => array( array( 'wp-wpml_current_language', '1 giorno', '1' ) ),
				'purposes'   => array(),
				'en'         => array(
					'label'   => 'WPML (multilingual site)',
					'purpose' => 'Remembers the chosen language.',
				),
			),
			'polylang'     => array(
				'label'      => 'Polylang (sito multilingua)',
				'group'      => 'shop',
				'category'   => 'necessary',
				'provider'   => '',
				'country'    => '',
				'policy_url' => '',
				'purpose'    => 'Ricorda la lingua scelta.',
				'cookies'    => array( array( 'pll_language', '1 anno', '1' ) ),
				'purposes'   => array(),
				'en'         => array(
					'label'   => 'Polylang (multilingual site)',
					'purpose' => 'Remembers the chosen language.',
				),
			),

			// ---- Statistiche
			'gtm'          => array(
				'label'      => 'Google Tag Manager',
				'group'      => 'analytics',
				'category'   => 'necessary',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'gestione dei tag del sito (non installa cookie; i tag che carica rispettano le scelte del banner tramite Google Consent Mode)',
				'purposes'   => array(),
				'cookies'    => array(),
				'en'         => array(
					'label'   => 'Google Tag Manager',
					'privacy' => 'management of the website tags (does not set cookies; the tags it loads respect the choices made in the banner through Google Consent Mode)',
				),
			),
			'ga4'          => array(
				'label'      => 'Google Analytics 4',
				'group'      => 'analytics',
				'category'   => 'analytics',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'statistiche di visita',
				'purpose'    => 'Statistiche di visita (pagine viste, provenienza, dispositivo).',
				'cookies'    => array( array( '_ga', '2 anni', '1' ), array( '_ga_*', '2 anni', '1' ) ),
				'purge'      => array( '_ga', '_ga_*', '_gid' ),
				'purposes'   => array( 'statistiche' ),
				// GT- = Google tag ID, usato spesso da Google Site Kit (script id="google_gtagjs-js").
				'block'      => array( 'gtag/js?id=G-', "gtag('config', 'G-", 'gtag/js?id=GT-', "gtag('config', 'GT-", 'google-analytics.com/analytics.js' ),
				'en'         => array(
					'label'   => 'Google Analytics 4',
					'privacy' => 'visit statistics',
					'purpose' => 'Visit statistics (pages viewed, source, device).',
				),
			),
			'hotjar'       => array(
				'label'      => 'Hotjar',
				'group'      => 'analytics',
				'category'   => 'analytics',
				'provider'   => 'Hotjar Ltd',
				'country'    => 'Malta (UE)',
				'policy_url' => 'https://www.hotjar.com/legal/policies/privacy/',
				'privacy'    => 'analisi del comportamento di navigazione (mappe di calore e registrazioni anonime)',
				'purpose'    => 'Mappe di calore e analisi della navigazione.',
				'cookies'    => array( array( '_hjSessionUser_*', '1 anno', '1' ), array( '_hjSession_*', '30 minuti', '1' ) ),
				'purge'      => array( '_hj*' ),
				'purposes'   => array( 'statistiche' ),
				'block'      => array( 'static.hotjar.com', '_hjSettings' ),
				'en'         => array(
					'label'   => 'Hotjar',
					'privacy' => 'analysis of browsing behaviour (heatmaps and anonymous recordings)',
					'purpose' => 'Heatmaps and browsing analysis.',
				),
			),
			'clarity'      => array(
				'label'      => 'Microsoft Clarity',
				'group'      => 'analytics',
				'category'   => 'analytics',
				'provider'   => 'Microsoft Ireland Operations Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://privacy.microsoft.com/it-it/privacystatement',
				'privacy'    => 'analisi del comportamento di navigazione',
				'purpose'    => 'Mappe di calore e analisi della navigazione.',
				'cookies'    => array( array( '_clck', '1 anno', '1' ), array( '_clsk', '1 giorno', '1' ) ),
				'purge'      => array( '_clck', '_clsk' ),
				'purposes'   => array( 'statistiche' ),
				'block'      => array( 'clarity.ms/tag' ),
				'en'         => array(
					'label'      => 'Microsoft Clarity',
					'privacy'    => 'analysis of browsing behaviour',
					'purpose'    => 'Heatmaps and browsing analysis.',
					'policy_url' => 'https://www.microsoft.com/en-gb/privacy/privacystatement',
				),
			),

			// ---- Marketing
			'google_ads'   => array(
				'label'      => 'Google Ads (conversioni e remarketing)',
				'group'      => 'marketing',
				'category'   => 'marketing',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'misurazione delle campagne pubblicitarie e remarketing',
				'purpose'    => 'Misurano le conversioni delle campagne e permettono il remarketing.',
				'cookies'    => array( array( '_gcl_au', '90 giorni', '1' ), array( 'IDE (doubleclick.net)', '13 mesi', '3' ) ),
				'purge'      => array( '_gcl_*' ),
				'purposes'   => array( 'marketing' ),
				'block'      => array( 'gtag/js?id=AW-', "gtag('config', 'AW-", 'googleadservices.com' ),
				'en'         => array(
					'label'   => 'Google Ads (conversions and remarketing)',
					'privacy' => 'measurement of advertising campaigns and remarketing',
					'purpose' => 'Measure campaign conversions and enable remarketing.',
				),
			),
			'meta_pixel'   => array(
				'label'      => 'Meta Pixel (Facebook / Instagram)',
				'group'      => 'marketing',
				'category'   => 'marketing',
				'provider'   => 'Meta Platforms Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://www.facebook.com/privacy/policy/',
				'privacy'    => 'misurazione delle campagne pubblicitarie e remarketing su Facebook e Instagram',
				'purpose'    => 'Misurano le campagne e mostrano annunci su Facebook e Instagram.',
				'cookies'    => array( array( '_fbp', '90 giorni', '1' ), array( 'fr (facebook.com)', '90 giorni', '3' ) ),
				'purge'      => array( '_fbp', '_fbc' ),
				'purposes'   => array( 'marketing' ),
				'block'      => array( 'connect.facebook.net', 'fbq(' ),
				'en'         => array(
					'label'   => 'Meta Pixel (Facebook / Instagram)',
					'privacy' => 'measurement of advertising campaigns and remarketing on Facebook and Instagram',
					'purpose' => 'Measure campaigns and show ads on Facebook and Instagram.',
				),
			),
			'linkedin'     => array(
				'label'      => 'LinkedIn Insight Tag',
				'group'      => 'marketing',
				'category'   => 'marketing',
				'provider'   => 'LinkedIn Ireland Unlimited Company',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://www.linkedin.com/legal/privacy-policy',
				'privacy'    => 'misurazione delle campagne pubblicitarie su LinkedIn',
				'purpose'    => 'Misurano le campagne pubblicitarie su LinkedIn.',
				'cookies'    => array( array( 'li_*, bcookie, lidc (linkedin.com)', 'variabile, vedi informativa del fornitore', '3' ) ),
				'purposes'   => array( 'marketing' ),
				'block'      => array( 'snap.licdn.com', '_linkedin_partner_id' ),
				'en'         => array(
					'label'   => 'LinkedIn Insight Tag',
					'privacy' => 'measurement of advertising campaigns on LinkedIn',
					'purpose' => 'Measure advertising campaigns on LinkedIn.',
				),
			),
			'tiktok'       => array(
				'label'      => 'TikTok Pixel',
				'group'      => 'marketing',
				'category'   => 'marketing',
				'provider'   => 'TikTok Technology Ltd',
				'country'    => 'Irlanda (UE) / extra-UE',
				'transfer'   => 'scc',
				'policy_url' => 'https://www.tiktok.com/legal/page/eea/privacy-policy/it',
				'privacy'    => 'misurazione delle campagne pubblicitarie su TikTok',
				'purpose'    => 'Misurano le campagne pubblicitarie su TikTok.',
				'cookies'    => array( array( '_ttp', 'variabile, vedi informativa del fornitore', '1' ) ),
				'purge'      => array( '_ttp' ),
				'purposes'   => array( 'marketing' ),
				'block'      => array( 'analytics.tiktok.com', 'ttq.load' ),
				'en'         => array(
					'label'      => 'TikTok Pixel',
					'privacy'    => 'measurement of advertising campaigns on TikTok',
					'purpose'    => 'Measure advertising campaigns on TikTok.',
					'policy_url' => 'https://www.tiktok.com/legal/page/eea/privacy-policy/en',
				),
			),

			// ---- Contenuti incorporati
			'youtube'      => array(
				'label'      => 'Video YouTube incorporati',
				'group'      => 'embed',
				'category'   => 'functional',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'riproduzione dei video incorporati',
				'purpose'    => 'Riproducono i video incorporati.',
				'cookies'    => array( array( 'VISITOR_INFO1_LIVE', '6 mesi', '3' ), array( 'YSC', 'sessione', '3' ) ),
				'purposes'   => array( 'contenuti' ),
				'block'      => array( 'youtube.com/embed', 'youtube-nocookie.com/embed', 'youtube.com/iframe_api' ),
				'en'         => array(
					'label'   => 'Embedded YouTube videos',
					'privacy' => 'playback of embedded videos',
					'purpose' => 'Play embedded videos.',
				),
			),
			'vimeo'        => array(
				'label'      => 'Video Vimeo incorporati',
				'group'      => 'embed',
				'category'   => 'functional',
				'provider'   => 'Vimeo.com, Inc.',
				'country'    => 'USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://vimeo.com/privacy',
				'privacy'    => 'riproduzione dei video incorporati',
				'purpose'    => 'Riproducono i video incorporati.',
				'cookies'    => array( array( 'vuid', '2 anni', '3' ) ),
				'purposes'   => array( 'contenuti' ),
				'block'      => array( 'player.vimeo.com' ),
				'en'         => array(
					'label'   => 'Embedded Vimeo videos',
					'privacy' => 'playback of embedded videos',
					'purpose' => 'Play embedded videos.',
				),
			),
			'google_maps'  => array(
				'label'      => 'Google Maps incorporate',
				'group'      => 'embed',
				'category'   => 'functional',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'visualizzazione delle mappe incorporate',
				'purpose'    => 'Mostrano le mappe incorporate.',
				'cookies'    => array( array( 'NID', '6 mesi', '3' ) ),
				'purposes'   => array( 'contenuti' ),
				'block'      => array( 'google.com/maps/embed', 'maps.google.', 'maps.googleapis.com/maps/api/js' ),
				'en'         => array(
					'label'   => 'Embedded Google Maps',
					'privacy' => 'display of embedded maps',
					'purpose' => 'Show embedded maps.',
				),
			),

			// ---- Risorse esterne
			'google_fonts' => array(
				'label'      => 'Google Fonts caricati da Google',
				'group'      => 'external',
				'category'   => 'necessary',
				'provider'   => 'Google Ireland Ltd',
				'country'    => 'UE / USA',
				'transfer'   => 'dpf',
				'policy_url' => 'https://policies.google.com/privacy',
				'privacy'    => 'caratteri tipografici del sito (non installa cookie, ma riceve l\'indirizzo IP)',
				'purposes'   => array(),
				'cookies'    => array(),
				'note'       => 'Meglio ospitare i font in locale: Google riceve l\'IP di ogni visitatore.',
				'en'         => array(
					'label'   => 'Google Fonts loaded from Google',
					'privacy' => 'website fonts (no cookies, but Google receives the IP address)',
				),
			),
			'cdn'          => array(
				'label'      => 'Librerie da CDN pubbliche (jsDelivr, unpkg, cdnjs)',
				'group'      => 'external',
				'category'   => 'necessary',
				'provider'   => 'jsDelivr / unpkg / cdnjs',
				'country'    => 'reti globali',
				'transfer'   => 'cdn',
				'policy_url' => 'https://www.jsdelivr.com/terms/privacy-policy-jsdelivr-net',
				'privacy'    => 'distribuzione di librerie grafiche del sito (non installano cookie, ma ricevono l\'indirizzo IP)',
				'purposes'   => array(),
				'cookies'    => array(),
				'en'         => array(
					'label'   => 'Libraries from public CDNs (jsDelivr, unpkg, cdnjs)',
					'privacy' => 'delivery of graphic libraries used by the website (no cookies, but they receive the IP address)',
				),
			),
		);
		return apply_filters( 'pck_services', $services );
	}

	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/** Servizi attivi (wordpress sempre incluso). */
	public static function enabled( $settings = null ) {
		$settings = $settings ? $settings : PCK_Settings::get();
		$ids      = array_unique( array_merge( array( 'wordpress' ), (array) $settings['services'] ) );
		$out      = array();
		foreach ( self::all() as $id => $svc ) {
			if ( in_array( $id, $ids, true ) ) {
				$out[ $id ] = $svc;
			}
		}
		return $out;
	}

	/**
	 * Servizi con i testi nella lingua della pagina: in inglese applica le varianti 'en' e traduce
	 * paese e durate dei cookie. In italiano li restituisce invariati.
	 */
	public static function localize( $services ) {
		if ( ! PCK_I18n::is_en() ) {
			return $services;
		}
		foreach ( $services as $id => $svc ) {
			$en = isset( $svc['en'] ) && is_array( $svc['en'] ) ? $svc['en'] : array();
			if ( ! isset( $en['country'] ) && ! empty( $svc['country'] ) ) {
				$svc['country'] = PCK_I18n::t( $svc['country'] );
			}
			if ( ! isset( $en['cookies'] ) && ! empty( $svc['cookies'] ) ) {
				foreach ( $svc['cookies'] as $i => $cookie ) {
					$svc['cookies'][ $i ][1] = PCK_I18n::duration( $cookie[1] );
				}
			}
			$services[ $id ] = array_merge( $svc, $en );
		}
		return $services;
	}

	/** Categorie effettivamente usate, nell'ordine standard. */
	public static function used_categories( $services ) {
		$used = array( 'necessary' );
		foreach ( $services as $svc ) {
			$used[] = $svc['category'];
		}
		return array_values( array_intersect( array_keys( self::CATEGORIES ), array_unique( $used ) ) );
	}

	/** True se almeno un servizio richiede il consenso. */
	public static function needs_consent( $services ) {
		foreach ( $services as $svc ) {
			if ( 'necessary' !== $svc['category'] ) {
				return true;
			}
		}
		return false;
	}
}
