<?php
defined( 'ABSPATH' ) || exit;

class PCK_Admin {

	const SLUG = 'privacy-consent-kit';

	const TABS = array(
		'titolare' => 'Titolare',
		'servizi'  => 'Servizi',
		'banner'   => 'Banner',
		'termini'  => 'Termini',
		'consensi' => 'Consensi',
		'stato'    => 'Pagine e stato',
	);

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_pck_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_pck_pages', array( __CLASS__, 'handle_pages' ) );
		add_action( 'admin_post_pck_detect', array( __CLASS__, 'handle_detect' ) );
		add_action( 'admin_post_pck_apply', array( __CLASS__, 'handle_apply' ) );
		add_action( 'admin_post_pck_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_notices', array( __CLASS__, 'global_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_options_page( 'Privacy e cookie', 'Privacy e cookie', 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".pck-color").wpColorPicker();});' );
		wp_enqueue_style( 'pck-admin', PCK_URL . 'assets/admin.css', array(), PCK_VERSION );
	}

	private static function url( $tab, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG, 'tab' => $tab ), $args ), admin_url( 'options-general.php' ) );
	}

	private static function check() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Permessi insufficienti.' );
		}
		check_admin_referer( 'pck_action' );
	}

	// ------------------------------------------------------------ azioni

	public static function handle_save() {
		self::check();
		$tab = sanitize_key( $_POST['tab'] ?? 'titolare' );
		PCK_Settings::save_from_request( wp_unslash( $_POST ) );
		wp_safe_redirect( self::url( $tab, array( 'pck_msg' => 'saved' ) ) );
		exit;
	}

	public static function handle_pages() {
		self::check();
		$created = PCK_Policies::create_pages();
		wp_safe_redirect( self::url( 'stato', array( 'pck_msg' => $created ? 'pages' : 'pages_ok' ) ) );
		exit;
	}

	public static function handle_export() {
		self::check();
		PCK_Consent_Log::export_csv();
	}

	/** Scansiona plugin attivi e pagine del sito. */
	public static function handle_detect() {
		self::check();
		PCK_Scanner::run( 'manual' );
		wp_safe_redirect( self::url( 'servizi', array( 'pck_msg' => 'detected' ) ) );
		exit;
	}

	/** Aggiunge i servizi nuovi scelti (e toglie quelli non più usati scelti), aggiorna le policy e crea le pagine mancanti. */
	public static function handle_apply() {
		self::check();
		$valid  = array_keys( PCK_Services::all() );
		$add    = array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['add'] ?? array() ) ), $valid ) );
		$remove = array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['remove'] ?? array() ) ), $valid ) );
		$before = PCK_Settings::get();
		$after  = PCK_Settings::change_services( $add, $remove );
		PCK_Policies::create_pages();
		set_transient( 'pck_applied_' . get_current_user_id(), array(
			'add'     => $add,
			'remove'  => $remove,
			'banner'  => $before['policy_version'] !== $after['policy_version'],
			'consent' => PCK_Services::needs_consent( PCK_Services::enabled( $after ) ),
		), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( 'stato', array( 'pck_msg' => 'applied' ) ) );
		exit;
	}

	/** Avviso in bacheca quando il controllo settimanale trova servizi nuovi. */
	public static function global_notice() {
		if ( ! current_user_can( 'manage_options' ) || ( isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$r = PCK_Scanner::last();
		if ( ! $r || ! $r['new'] ) {
			return;
		}
		$labels = array();
		foreach ( $r['new'] as $id ) {
			$labels[] = PCK_Services::get( $id )['label'];
		}
		echo '<div class="notice notice-warning"><p><strong>Privacy e cookie:</strong> sul sito ci sono servizi non ancora presenti nelle policy (' . esc_html( implode( ', ', $labels ) ) . '). <a href="' . esc_url( self::url( 'servizi' ) ) . '">Controlla e aggiorna le policy</a></p></div>';
	}

	/** Riquadro con l'esito dell'ultima scansione e il pulsante di aggiornamento. */
	private static function scan_panel() {
		$r = PCK_Scanner::last();
		echo '<div class="pck-scan">';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pck-detect">';
		wp_nonce_field( 'pck_action' );
		echo '<input type="hidden" name="action" value="pck_detect">';
		submit_button( $r ? 'Scansiona di nuovo' : 'Scansiona il sito', 'secondary', 'submit', false );
		if ( $r ) {
			echo ' <span class="description">Ultima scansione: ' . esc_html( date_i18n( 'j F Y, H:i', $r['time'] + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) )
				. ( 'cron' === $r['source'] ? ' (controllo settimanale automatico)' : '' ) . ' · ' . (int) $r['scanned'] . ' pagine lette su ' . (int) $r['total'] . '</span>';
		}
		echo '</form>';
		if ( ! $r ) {
			echo '<p class="description">La scansione controlla i plugin attivi e fino a ' . (int) PCK_Scanner::MAX_URLS . ' pagine del sito (home, pagine, ultimi articoli e prodotti). Gira anche da sola una volta a settimana.</p></div>';
			return;
		}
		if ( $r['errors'] && ! $r['scanned'] ) {
			echo '<div class="notice notice-error inline"><p>Non sono riuscito a leggere le pagine del sito (' . esc_html( reset( $r['errors'] ) ) . '). Ho controllato solo i plugin attivi. Alcuni hosting bloccano le richieste del sito verso sé stesso: in quel caso spunta i servizi a mano.</p></div>';
		} elseif ( $r['errors'] ) {
			echo '<p class="description">' . ( 1 === count( $r['errors'] ) ? '1 pagina non letta: ' : count( $r['errors'] ) . ' pagine non lette: ' ) . esc_html( implode( ', ', array_map( 'wp_make_link_relative', array_keys( $r['errors'] ) ) ) ) . '</p>';
		}

		if ( ! $r['new'] && ! $r['missing'] ) {
			echo '<div class="notice notice-success inline"><p>Le policy sono allineate: non ho trovato servizi nuovi rispetto a quelli spuntati.</p></div></div>';
			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="pck-apply">';
		wp_nonce_field( 'pck_action' );
		echo '<input type="hidden" name="action" value="pck_apply">';
		if ( $r['new'] ) {
			echo '<h3>Servizi nuovi trovati sul sito</h3><ul>';
			foreach ( $r['new'] as $id ) {
				$svc = PCK_Services::get( $id );
				echo '<li><label><input type="checkbox" name="add[]" value="' . esc_attr( $id ) . '" checked> <strong>' . esc_html( $svc['label'] ) . '</strong> <span class="pck-badge pck-' . esc_attr( $svc['category'] ) . '">' . esc_html( PCK_Services::CATEGORIES[ $svc['category'] ]['label'] ) . '</span>'
					. ' <span class="description">trovato in: ' . esc_html( implode( ', ', array_slice( $r['found'][ $id ], 0, 5 ) ) ) . ( count( $r['found'][ $id ] ) > 5 ? '…' : '' ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		if ( $r['missing'] ) {
			echo '<h3>Spuntati ma non trovati</h3><p class="description">Potrebbero essere stati rimossi, o stare in pagine non controllate. Spunta solo quelli che sei sicuro di non usare più.</p><ul>';
			foreach ( $r['missing'] as $id ) {
				echo '<li><label><input type="checkbox" name="remove[]" value="' . esc_attr( $id ) . '"> Togli <strong>' . esc_html( PCK_Services::get( $id )['label'] ) . '</strong></label></li>';
			}
			echo '</ul>';
		}
		submit_button( 'Aggiorna servizi e policy', 'primary', 'submit', false );
		echo '<p class="description">Aggiorna privacy e cookie policy con la data di oggi, crea le pagine se mancano e, se cambiano i servizi soggetti a consenso, ripresenta il banner ai visitatori.</p>';
		echo '</form></div>';
	}

	// ------------------------------------------------------------ pagina

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s   = PCK_Settings::get();
		$tab = sanitize_key( $_GET['tab'] ?? 'titolare' ); // phpcs:ignore WordPress.Security.NonceVerification
		$tab = isset( self::TABS[ $tab ] ) ? $tab : 'titolare';
		$msg = sanitize_key( $_GET['pck_msg'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification

		echo '<div class="wrap pck-wrap"><h1>Privacy e cookie</h1>';

		$messages = array(
			'saved'    => 'Impostazioni salvate.',
			'pages'    => 'Pagine create e collegate.',
			'pages_ok' => 'Le pagine esistono già e sono collegate.',
			'detected' => 'Scansione completata.',
		);
		if ( isset( $messages[ $msg ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $messages[ $msg ] ) . '</p></div>';
		}
		$missing = PCK_Settings::missing( $s );
		if ( $missing ) {
			echo '<div class="notice notice-warning"><p><strong>Da completare:</strong> ' . esc_html( implode( ', ', $missing ) ) . '. Finché mancano, nelle policy compare un segnaposto evidenziato.</p></div>';
		}

		echo '<nav class="nav-tab-wrapper">';
		foreach ( self::TABS as $k => $label ) {
			echo '<a href="' . esc_url( self::url( $k ) ) . '" class="nav-tab' . ( $k === $tab ? ' nav-tab-active' : '' ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';

		call_user_func( array( __CLASS__, 'tab_' . $tab ), $s, $msg );
		echo '</div>';
	}

	private static function form_open( $tab ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pck_action' );
		echo '<input type="hidden" name="action" value="pck_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
	}

	private static function field( $name, $value, $label, $help = '', $type = 'text' ) {
		echo '<tr><th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function tab_titolare( $s ) {
		$o = $s['owner'];
		self::form_open( 'titolare' );
		echo '<h2>Titolare del trattamento</h2><table class="form-table" role="presentation">';
		echo '<tr><th scope="row">Tipo di soggetto</th><td><select name="owner[type]">';
		foreach ( PCK_Settings::TYPES as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $o['type'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><p class="description">Per scuole ed enti la base giuridica diventa il compito di interesse pubblico e il DPO è obbligatorio.</p></td></tr>';
		self::field( 'owner[name]', $o['name'], 'Ragione sociale o nome', 'Es. Rossi Mario S.r.l.' );
		self::field( 'owner[brand]', $o['brand'], 'Nome commerciale', 'Facoltativo, se diverso dalla ragione sociale.' );
		self::field( 'owner[address]', $o['address'], 'Sede legale', 'Via, numero civico, CAP, città, provincia.' );
		self::field( 'owner[vat]', $o['vat'], 'P.IVA / C.F.' );
		self::field( 'owner[email]', $o['email'], 'Email per la privacy', 'L\'indirizzo a cui gli utenti scrivono per esercitare i diritti.', 'email' );
		self::field( 'owner[pec]', $o['pec'], 'PEC', '', 'email' );
		self::field( 'owner[phone]', $o['phone'], 'Telefono' );
		self::field( 'owner[registry]', $o['registry'], 'Dati di registro', 'Facoltativo, per note legali e condizioni di vendita. Es. "REA TN-123456 · Capitale sociale € 10.000 i.v."' );
		self::field( 'owner[dpo]', $o['dpo'], 'DPO', 'Nome e contatti del Responsabile della protezione dei dati. Lascia vuoto se non è nominato.' );
		echo '</table><h2>Fornitori e conservazione</h2><table class="form-table" role="presentation">';
		self::field( 'hosting[provider]', $s['hosting']['provider'], 'Hosting del sito', 'Es. Aruba S.p.A., SiteGround Spain S.L., Hostinger International Ltd.' );
		self::field( 'hosting[country]', $s['hosting']['country'], 'Paese dei server' );
		self::field( 'hosting[mail]', $s['hosting']['mail'], 'Posta elettronica', 'Fornitore della casella email, se diverso dall\'hosting (es. Google Workspace, Microsoft 365).' );
		self::field( 'retention', $s['retention'], 'Conservazione delle richieste (mesi)', 'Per quanto tieni le richieste di contatto che non diventano clienti.', 'number' );
		echo '<tr><th scope="row"><label for="pck-extra">Altri destinatari</label></th><td><textarea id="pck-extra" name="extra" rows="4" class="large-text">' . esc_textarea( $s['extra'] ) . '</textarea><p class="description">Uno per riga, compaiono nell\'elenco dei destinatari. Es. "Studio commercialista, per la contabilità".</p></td></tr>';
		echo '</table>';
		submit_button( 'Salva' );
		echo '</form>';
	}

	private static function tab_servizi( $s, $msg ) {
		$r       = PCK_Scanner::last();
		$suggest = $r ? $r['new'] : array();
		echo '<h2>Scansione</h2>';
		self::scan_panel();
		echo '<h2 class="pck-all">Tutti i servizi</h2><p class="description">Qui puoi spuntare o togliere i servizi a mano. Quelli trovati dalla scansione e non ancora spuntati sono evidenziati.</p>';
		self::form_open( 'servizi' );
		echo '<input type="hidden" name="services_submitted" value="1">';
		$all = PCK_Services::all();
		foreach ( PCK_Services::GROUPS as $g => $glabel ) {
			echo '<h2>' . esc_html( $glabel ) . '</h2><div class="pck-services">';
			foreach ( $all as $id => $svc ) {
				if ( $svc['group'] !== $g ) {
					continue;
				}
				$on        = in_array( $id, $s['services'], true ) || ! empty( $svc['locked'] );
				$suggested = ! $on && in_array( $id, $suggest, true );
				$cat       = $svc['category'];
				echo '<label class="pck-service' . ( $suggested ? ' is-suggested' : '' ) . '">';
				echo '<input type="checkbox" name="services[]" value="' . esc_attr( $id ) . '"' . checked( $on, true, false ) . disabled( ! empty( $svc['locked'] ), true, false ) . '> ';
				echo '<span class="pck-name">' . esc_html( $svc['label'] ) . '</span>';
				echo '<span class="pck-badge pck-' . esc_attr( $cat ) . '">' . esc_html( PCK_Services::CATEGORIES[ $cat ]['label'] ) . '</span>';
				if ( $suggested ) {
					echo '<span class="pck-badge pck-found">rilevato</span>';
				}
				if ( ! empty( $svc['note'] ) ) {
					echo '<small>' . esc_html( $svc['note'] ) . '</small>';
				}
				echo '</label>';
			}
			echo '</div>';
		}
		echo '<p class="description">I servizi "Necessari" vanno solo nelle policy. Gli altri attivano il banner e vengono bloccati finché l\'utente non dà il consenso.</p>';
		submit_button( 'Salva servizi' );
		echo '</form>';
	}

	private static function tab_banner( $s ) {
		$b       = $s['banner'];
		$consent = PCK_Services::needs_consent( PCK_Services::enabled( $s ) );
		if ( ! $consent ) {
			echo '<div class="notice notice-info inline"><p>Con i servizi attuali il sito usa solo cookie tecnici: <strong>il banner non viene mostrato</strong>. Comparirà da solo quando attivi un servizio statistico, di marketing o un contenuto incorporato.</p></div>';
		}
		self::form_open( 'banner' );
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row"><label for="pck-color">Colore dei pulsanti</label></th><td><input type="text" id="pck-color" class="pck-color" name="banner[color]" value="' . esc_attr( $b['color'] ) . '"></td></tr>';
		echo '<tr><th scope="row">Pulsante flottante</th><td><label><input type="checkbox" name="banner[reopen]" value="1"' . checked( $b['reopen'], 1, false ) . '> Mostra il pulsante "Preferenze cookie" in basso a sinistra dopo la scelta</label><p class="description">Se lo togli, metti nel footer lo shortcode <code>[pck_cookie_preferences]</code>: l\'utente deve sempre poter cambiare idea.</p></td></tr>';
		self::field( 'banner[title]', $b['title'], 'Titolo', 'Vuoto = "Questo sito usa i cookie".' );
		echo '<tr><th scope="row"><label for="pck-text">Testo</label></th><td><textarea id="pck-text" name="banner[text]" rows="3" class="large-text">' . esc_textarea( $b['text'] ) . '</textarea><p class="description">Vuoto = testo standard. Se lo cambi, ricorda di dire che con la X si continua senza accettare.</p></td></tr>';
		self::field( 'banner[title_en]', $b['title_en'], 'Titolo in inglese', 'Per le pagine in inglese (WPML o Polylang). Vuoto = "This website uses cookies".' );
		echo '<tr><th scope="row"><label for="pck-text-en">Testo in inglese</label></th><td><textarea id="pck-text-en" name="banner[text_en]" rows="3" class="large-text">' . esc_textarea( $b['text_en'] ) . '</textarea><p class="description">Vuoto = testo inglese standard. Se lo cambi, ricorda di dire che con la X si continua senza accettare.</p></td></tr>';
		echo '</table>';
		submit_button( 'Salva banner' );
		echo '</form>';
		echo '<h2>Come funziona</h2><ul class="ul-disc"><li>Accetta, Rifiuta e Personalizza hanno la stessa evidenza; la X equivale a rifiutare.</li><li>Google Consent Mode v2 parte con tutto negato.</li><li>Script e iframe dei servizi spuntati vengono bloccati in automatico e sbloccati dopo il consenso; i video YouTube passano a youtube-nocookie.com.</li><li>La scelta vale 6 mesi. Se aggiungi o togli un servizio soggetto a consenso, il banner viene ripresentato.</li></ul>';
	}

	private static function tab_termini( $s ) {
		$t = $s['terms'];
		foreach ( PCK_Terms::warnings( $s ) as $w ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html( $w ) . '</p></div>';
		}
		self::form_open( 'termini' );
		echo '<table class="form-table" role="presentation">';
		echo '<tr><th scope="row">Documento</th><td><fieldset>';
		$types = array(
			'none'  => 'Nessuno',
			'legal' => 'Note legali (sito vetrina: titolare, proprietà dei contenuti, responsabilità, foro)',
			'sales' => 'Condizioni generali di vendita (e-commerce verso consumatori)',
		);
		foreach ( $types as $k => $l ) {
			echo '<label><input type="radio" name="terms[type]" value="' . esc_attr( $k ) . '"' . checked( $t['type'], $k, false ) . '> ' . esc_html( $l ) . '</label><br>';
		}
		echo '<p class="description">Il testo esce dallo shortcode <code>[pck_terms]</code>. Dopo aver scelto, crea la pagina da "Pagine e stato".</p></fieldset></td></tr>';
		self::field( 'terms[law_city]', $t['law_city'], 'Foro competente', 'Città del foro per i clienti non consumatori (per i consumatori vale per legge il loro foro di residenza).' );
		echo '</table>';
		echo '<h2>Solo per le condizioni di vendita</h2><table class="form-table" role="presentation">';
		self::field( 'terms[withdraw_url]', $t['withdraw_url'], 'Funzione di recesso online', 'Link alla pagina "recedi dal contratto qui" (art. 54-bis del Codice del Consumo, obbligatoria dal 19 giugno 2026).', 'url' );
		echo '<tr><th scope="row"><label for="pck-ship">Consegna</label></th><td><textarea id="pck-ship" name="terms[shipping]" rows="4" class="large-text">' . esc_textarea( $t['shipping'] ) . '</textarea><p class="description">Zone servite, corrieri, tempi e costi di consegna.</p></td></tr>';
		self::field( 'terms[payments]', $t['payments'], 'Metodi di pagamento', 'Es. carta di credito e debito (Stripe), PayPal, bonifico bancario.' );
		self::field( 'terms[return_address]', $t['return_address'], 'Indirizzo per i resi', 'Vuoto = sede del titolare.' );
		echo '<tr><th scope="row">Costi di restituzione</th><td><label><input type="radio" name="terms[return_cost]" value="consumer"' . checked( $t['return_cost'], 'consumer', false ) . '> A carico del cliente</label><br><label><input type="radio" name="terms[return_cost]" value="seller"' . checked( $t['return_cost'], 'seller', false ) . '> A carico del venditore</label></td></tr>';
		self::field( 'terms[adr]', $t['adr'], 'Organismo ADR', 'Facoltativo: l\'organismo di risoluzione alternativa delle controversie a cui aderisci. Il link alla piattaforma ODR europea non va più messo: è stata chiusa il 20 luglio 2025.' );
		echo '</table>';
		submit_button( 'Salva termini' );
		echo '</form><p class="description">Anche questi testi sono una bozza tecnica: per un e-commerce falli rivedere da un professionista prima di pubblicarli.</p>';
	}

	private static function tab_consensi( $s ) {
		$consent = PCK_Services::needs_consent( PCK_Services::enabled( $s ) );
		if ( ! $consent ) {
			echo '<div class="notice notice-info inline"><p>Il banner non è attivo (il sito usa solo cookie tecnici), quindi non ci sono consensi da registrare.</p></div>';
		}
		self::form_open( 'consensi' );
		echo '<input type="hidden" name="log_submitted" value="1"><table class="form-table" role="presentation">';
		echo '<tr><th scope="row">Registro</th><td><label><input type="checkbox" name="log[enabled]" value="1"' . checked( $s['log']['enabled'], 1, false ) . '> Registra ogni scelta fatta con il banner</label><p class="description">Serve a dimostrare il consenso (art. 7.1 GDPR). Vengono salvati un codice anonimo, le scelte, la data, l\'IP troncato e il browser. La privacy policy si aggiorna da sola.</p></td></tr>';
		self::field( 'log[months]', $s['log']['months'], 'Conservazione (mesi)', 'Le registrazioni più vecchie vengono cancellate ogni giorno.', 'number' );
		echo '</table>';
		submit_button( 'Salva' );
		echo '</form>';

		$stats = PCK_Consent_Log::stats( 30 );
		$total = array_sum( $stats );
		echo '<h2>Ultimi 30 giorni</h2>';
		if ( ! $total ) {
			echo '<p>Nessuna scelta registrata.</p>';
		} else {
			echo '<table class="widefat striped pck-status"><tbody>';
			foreach ( PCK_Consent_Log::METHODS as $k => $l ) {
				if ( ! empty( $stats[ $k ] ) ) {
					echo '<tr><td>' . esc_html( $l ) . '</td><td>' . (int) $stats[ $k ] . ' (' . esc_html( number_format_i18n( 100 * $stats[ $k ] / $total, 0 ) ) . '%)</td></tr>';
				}
			}
			echo '<tr><td>Totale</td><td>' . (int) $total . '</td></tr></tbody></table>';
		}

		$q = isset( $_GET['pck_q'] ) ? sanitize_text_field( wp_unslash( $_GET['pck_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<h2>Registro</h2><form method="get" class="pck-search"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '"><input type="hidden" name="tab" value="consensi">';
		echo '<input type="search" name="pck_q" value="' . esc_attr( $q ) . '" placeholder="Codice del consenso"> ';
		submit_button( 'Cerca', 'secondary', '', false );
		echo '</form>';
		$rows = PCK_Consent_Log::rows( $q, 50 );
		echo '<table class="widefat striped"><thead><tr><th>Data e ora</th><th>Codice</th><th>Scelta</th><th>Categorie accettate</th><th>Versione</th><th>IP troncato</th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . ( $q ? 'Nessuna registrazione con questo codice.' : 'Ancora nessuna registrazione.' ) . '</td></tr>';
		}
		foreach ( $rows as $r ) {
			echo '<tr><td>' . esc_html( get_date_from_gmt( $r['created_at'], 'd/m/Y H:i:s' ) ) . '</td><td><code>' . esc_html( $r['consent_id'] ) . '</code></td><td>' . esc_html( PCK_Consent_Log::METHODS[ $r['method'] ] ?? $r['method'] ) . '</td><td>' . esc_html( PCK_Consent_Log::accepted( $r['choices'] ) ) . '</td><td>' . esc_html( $r['policy_version'] ) . '</td><td>' . esc_html( $r['ip'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pck_action' );
		echo '<input type="hidden" name="action" value="pck_export"><p>';
		submit_button( 'Esporta tutto in CSV (' . PCK_Consent_Log::count() . ' righe)', 'secondary', 'submit', false );
		echo '</p></form>';
	}

	private static function tab_stato( $s, $msg = '' ) {
		$services = PCK_Services::enabled( $s );
		$consent  = PCK_Services::needs_consent( $services );
		$applied  = 'applied' === $msg ? get_transient( 'pck_applied_' . get_current_user_id() ) : false;
		if ( $applied ) {
			$names = function ( $ids ) {
				return implode( ', ', array_map( function ( $id ) { return PCK_Services::get( $id )['label']; }, $ids ) );
			};
			$lines = array();
			if ( $applied['add'] ) {
				$lines[] = 'Aggiunti: ' . $names( $applied['add'] ) . '.';
			}
			if ( $applied['remove'] ) {
				$lines[] = 'Tolti: ' . $names( $applied['remove'] ) . '.';
			}
			$lines[] = 'Privacy e cookie policy aggiornate con la data di oggi.';
			if ( $applied['banner'] ) {
				$lines[] = $applied['consent'] ? 'I servizi soggetti a consenso sono cambiati: il banner verrà ripresentato ai visitatori.' : 'Non ci sono più servizi soggetti a consenso: il banner non viene più mostrato.';
			}
			echo '<div class="notice notice-success"><p>' . esc_html( implode( ' ', $lines ) ) . '</p></div>';
		}
		echo '<h2>Pagine</h2><table class="widefat striped pck-status"><tbody>';
		$pages = array( 'privacy' => 'Privacy policy', 'cookie' => 'Cookie policy' );
		if ( 'none' !== $s['terms']['type'] ) {
			$pages['terms'] = 'sales' === $s['terms']['type'] ? 'Condizioni di vendita' : 'Note legali';
		}
		foreach ( $pages as $k => $l ) {
			$url = PCK_Policies::page_url( $k );
			echo '<tr><td>' . esc_html( $l ) . '</td><td>' . ( $url
				? '<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html( $url ) . '</a> · <a href="' . esc_url( get_edit_post_link( $s['pages'][ $k ] ) ) . '">modifica</a>'
				: '<em>non ancora creata</em>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'pck_action' );
		echo '<input type="hidden" name="action" value="pck_pages">';
		submit_button( 'Crea le pagine mancanti', 'primary', 'submit', false );
		echo '</form><p class="description">Crea "Privacy Policy" (/privacy-policy/) e "Cookie Policy" (/cookie-policy/) con gli shortcode e imposta la prima come pagina privacy di WordPress. Se le pagine esistono già con altro contenuto, mettici dentro <code>[pck_privacy_policy]</code> e <code>[pck_cookie_policy]</code> e collegale qui.</p>';

		echo '<h2>Stato</h2><table class="widefat striped pck-status"><tbody>';
		echo '<tr><td>Banner</td><td>' . ( $consent ? '<strong>attivo</strong>' : 'non necessario (solo cookie tecnici)' ) . '</td></tr>';
		echo '<tr><td>Servizi attivi</td><td>' . esc_html( implode( ', ', wp_list_pluck( $services, 'label' ) ) ) . '</td></tr>';
		echo '<tr><td>Regole di blocco preventivo</td><td>' . count( PCK_Banner::rules( $services ) ) . '</td></tr>';
		echo '<tr><td>Ultimo aggiornamento delle policy</td><td>' . esc_html( date_i18n( 'j F Y', strtotime( $s['updated'] ) ) ) . '</td></tr>';
		echo '<tr><td>Versione del consenso</td><td><code>' . esc_html( $s['policy_version'] ) . '</code></td></tr>';
		echo '</tbody></table>';

		echo '<h2>Scansione</h2>';
		self::scan_panel();
		echo '<h2>Da fare sul sito</h2><ul class="ul-disc">';
		echo '<li>Nel footer metti i link a Privacy policy e Cookie policy' . ( $consent ? ' e <code>[pck_cookie_preferences]</code> (oppure un link a <code>#preferenze-cookie</code>)' : '' ) . '.</li>';
		if ( isset( $services['cf7'] ) ) {
			echo '<li>Nei moduli CF7 usa una presa visione, non un consenso: <code>[acceptance privacy] Ho letto l\'&lt;a href="/privacy-policy/"&gt;informativa privacy&lt;/a&gt; [/acceptance]</code></li>';
		}
		if ( isset( $services['google_fonts'] ) ) {
			echo '<li>Valuta di ospitare i Google Fonts in locale.</li>';
		}
		echo '<li>Se un contenuto bloccato si rompe, apri la pagina con <code>?pck_off=1</code> da amministratore per confrontarla senza blocco.</li>';
		echo '</ul>';
		echo '<p class="description">I testi generati sono una bozza tecnica accurata, non una consulenza legale.</p>';
	}
}
