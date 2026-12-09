<?php
/**
 * Genera privacy policy e cookie policy dai servizi attivi, in italiano o in inglese (vedi PCK_I18n).
 * Shortcode: [pck_privacy_policy], [pck_cookie_policy], [pck_cookie_preferences testo="…"].
 * Tutti accettano lang="it|en", che ha la precedenza sulla lingua della pagina.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Policies {

	public static function init() {
		add_shortcode( 'pck_privacy_policy', array( __CLASS__, 'privacy' ) );
		add_shortcode( 'pck_cookie_policy', array( __CLASS__, 'cookie' ) );
		add_shortcode( 'pck_cookie_preferences', array( __CLASS__, 'preferences_link' ) );
		add_shortcode( 'pck_consent_id', function () {
			return '<code data-pck-consent-id>…</code>';
		} );
	}

	// ------------------------------------------------------------ helper

	public static function e( $s ) {
		return esc_html( $s );
	}

	/** Testo nella lingua della pagina (vedi PCK_I18n::t()). */
	private static function t( $s ) {
		return PCK_I18n::t( $s );
	}

	/** Valore del titolare o segnaposto ben visibile. L'etichetta è in italiano e viene tradotta qui. */
	public static function v( $value, $label ) {
		$value = trim( (string) $value );
		return '' !== $value ? esc_html( $value ) : '<mark>[[' . PCK_I18n::t( 'DA COMPLETARE' ) . ': ' . esc_html( PCK_I18n::t( $label ) ) . ']]</mark>';
	}

	/** Chiude la frase con un punto, solo se il testo (senza tag HTML) non finisce già con un punto: evita "S.r.l.s..". */
	public static function dot( $html ) {
		$html = (string) $html;
		return '.' === substr( wp_strip_all_tags( $html ), -1 ) ? $html : $html . '.';
	}

	/** Indirizzo senza un "Sede", "Sede legale" o "Sede operativa" iniziale, che chi compila il campo a volte ripete. */
	public static function address( $value ) {
		return preg_replace( '/^\s*sede(?:\s+(?:legale|operativa)(?:\s+e\s+(?:legale|operativa))?)?\b\s*[:\-–—]?\s*/iu', '', (string) $value );
	}

	public static function link( $url, $text ) {
		return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';
	}

	private static function date_label( $s ) {
		return PCK_I18n::date( $s['updated'] );
	}

	public static function owner_name( $s ) {
		$o    = $s['owner'];
		$name = self::v( $o['name'], 'ragione sociale' );
		if ( '' !== trim( $o['brand'] ) && $o['brand'] !== $o['name'] ) {
			$name .= ' (' . esc_html( $o['brand'] ) . ')';
		}
		return $name;
	}

	/**
	 * Pagina della policy nella lingua della pagina (con WPML o Polylang, la traduzione se esiste),
	 * o in quella dell'attributo lang dello shortcode.
	 */
	public static function page_url( $key ) {
		$s  = PCK_Settings::get();
		$id = (int) $s['pages'][ $key ];
		if ( $id ) {
			$id = (int) apply_filters( 'wpml_object_id', $id, 'page', true, PCK_I18n::forced() );
		}
		return $id && get_post_status( $id ) ? get_permalink( $id ) : '';
	}

	private static function has_purpose( $services, $key ) {
		foreach ( $services as $svc ) {
			if ( in_array( $key, (array) ( $svc['purposes'] ?? array() ), true ) ) {
				return true;
			}
		}
		return false;
	}

	// ------------------------------------------------------------ finalità

	/** Righe della tabella delle finalità, in base ai servizi attivi e al tipo di soggetto. */
	public static function purposes( $s, $services ) {
		$school   = 'scuola' === $s['owner']['type'];
		$months   = (int) $s['retention'];
		$contract = $school
			? self::t( 'Per i tempi previsti dalla normativa sulla conservazione degli atti della pubblica amministrazione.' )
			: self::t( 'Se la richiesta diventa un contratto, i dati sono conservati per la durata del rapporto e poi per 10 anni per obblighi civilistici e fiscali.' );
		$public   = self::t( 'Esecuzione di un compito di interesse pubblico (art. 6.1.e)' );
		$cookies  = self::t( 'Per la durata dei cookie indicata nella cookie policy' );
		$banner   = self::t( 'Consenso (art. 6.1.a) espresso con il banner dei cookie' );
		$rows     = array();

		$form       = isset( $services['cf7'] ) || self::has_purpose( $services, 'contatti' );
		$rows[]     = array(
			$form ? self::t( 'Rispondere alle richieste inviate con il modulo contatti, per email o per telefono' ) : self::t( 'Rispondere alle richieste inviate per email o per telefono' ),
			$school ? $public : self::t( 'Misure precontrattuali adottate su richiesta dell\'interessato (art. 6.1.b)' ),
			$form ? self::t( 'Dati inseriti nel modulo (per esempio nome, email, telefono e messaggio) o comunicati per email' ) : self::t( 'Dati comunicati per email o per telefono' ),
			sprintf( self::t( 'Il tempo necessario a gestire la richiesta e fino a %d mesi dall\'ultimo contatto. %s' ), $months, $contract ),
		);

		if ( self::has_purpose( $services, 'ordini' ) ) {
			$rows[] = array(
				self::t( 'Gestire ordini, pagamenti, spedizioni e assistenza post-vendita' ),
				self::t( 'Esecuzione del contratto (art. 6.1.b) e obblighi di legge, per esempio fiscali (art. 6.1.c)' ),
				self::t( 'Dati anagrafici e di contatto, indirizzi di spedizione e fatturazione, dettagli dell\'ordine' ),
				self::t( 'Per la durata del rapporto e poi 10 anni per obblighi civilistici e fiscali' ),
			);
			$rows[] = array(
				self::t( 'Inviare ai clienti email su prodotti o servizi analoghi a quelli acquistati (soft spam)' ),
				self::t( 'Legittimo interesse (art. 6.1.f e art. 130, c. 4, Codice Privacy), con possibilità di opporsi in ogni momento' ),
				self::t( 'Email fornita durante l\'acquisto' ),
				self::t( 'Fino all\'opposizione dell\'interessato' ),
			);
		}
		if ( self::has_purpose( $services, 'newsletter' ) ) {
			$rows[] = array(
				self::t( 'Inviare la newsletter' ),
				self::t( 'Consenso (art. 6.1.a), revocabile in ogni momento' ),
				self::t( 'Email ed eventualmente nome' ),
				self::t( 'Fino alla disiscrizione' ),
			);
		}
		if ( self::has_purpose( $services, 'commenti' ) ) {
			$rows[] = array(
				self::t( 'Pubblicare e moderare i commenti' ),
				self::t( 'Consenso (art. 6.1.a) dato inviando il commento' ),
				self::t( 'Nome, email, testo del commento, indirizzo IP' ),
				self::t( 'Finché il commento resta pubblicato' ),
			);
		}
		if ( self::has_purpose( $services, 'sicurezza' ) ) {
			$rows[] = array(
				self::t( 'Proteggere moduli e sito da spam, bot e abusi' ),
				self::t( 'Legittimo interesse alla sicurezza del sito (art. 6.1.f)' ),
				self::t( 'Dati tecnici del browser, indirizzo IP' ),
				self::t( 'Il tempo strettamente necessario alla verifica, secondo le policy dei fornitori' ),
			);
		}
		if ( self::has_purpose( $services, 'statistiche' ) ) {
			$rows[] = array(
				self::t( 'Statistiche di visita' ),
				$banner,
				self::t( 'Dati di navigazione pseudonimi raccolti tramite cookie' ),
				$cookies,
			);
		}
		if ( self::has_purpose( $services, 'marketing' ) ) {
			$rows[] = array(
				self::t( 'Misurare le campagne pubblicitarie e mostrare annunci pertinenti' ),
				$banner,
				self::t( 'Dati di navigazione e identificativi dei cookie' ),
				$cookies,
			);
		}
		if ( self::has_purpose( $services, 'contenuti' ) ) {
			$rows[] = array(
				self::t( 'Mostrare contenuti incorporati da altri siti (video, mappe)' ),
				$banner,
				self::t( 'Indirizzo IP e identificativi dei cookie del fornitore' ),
				$cookies,
			);
		}
		if ( PCK_Services::needs_consent( $services ) && ! empty( $s['log']['enabled'] ) ) {
			$rows[] = array(
				self::t( 'Registrare le scelte fatte con il banner dei cookie, per poter dimostrare il consenso' ),
				self::t( 'Obbligo di legge (art. 6.1.c e art. 7.1 GDPR)' ),
				self::t( 'Codice anonimo del consenso, scelte, data e ora, indirizzo IP troncato, tipo di browser' ),
				sprintf( self::t( '%d mesi dalla registrazione' ), (int) $s['log']['months'] ),
			);
		}
		$rows[] = array(
			self::t( 'Garantire il funzionamento e la sicurezza del sito' ),
			$school ? $public : self::t( 'Legittimo interesse (art. 6.1.f)' ),
			self::t( 'Dati di navigazione (log del server)' ),
			self::t( 'Secondo i tempi tecnici del fornitore di hosting, salvo che servano ad accertare reati informatici' ),
		);
		if ( ! $school ) {
			$rows[] = array(
				self::t( 'Difendere i diritti del titolare in caso di contestazioni' ),
				self::t( 'Legittimo interesse (art. 6.1.f)' ),
				self::t( 'I dati strettamente necessari' ),
				self::t( 'Per la durata dell\'eventuale controversia e fino alla scadenza dei termini di impugnazione' ),
			);
		}
		return apply_filters( 'pck_purposes', $rows, $s, $services );
	}

	// ------------------------------------------------------------ privacy policy

	/** Shortcode [pck_privacy_policy lang="it|en"]. */
	public static function privacy( $atts = array() ) {
		return PCK_I18n::with( $atts, function () {
			return self::privacy_html();
		} );
	}

	private static function privacy_html() {
		$s        = PCK_Settings::get();
		$o        = $s['owner'];
		$services = PCK_Services::localize( PCK_Services::enabled( $s ) );
		$cookie   = self::page_url( 'cookie' );
		$school   = 'scuola' === $o['type'];
		$email    = $o['email'] ? '<a href="mailto:' . esc_attr( $o['email'] ) . '">' . self::e( $o['email'] ) . '</a>' : self::v( '', 'email' );
		$h        = array();

		$h[] = '<div class="pck-policy pck-privacy">';
		$h[] = '<p><em>' . self::t( 'Ultimo aggiornamento:' ) . ' ' . self::e( self::date_label( $s ) ) . '</em></p>';
		$h[] = '<p>' . sprintf( self::t( 'Questa informativa spiega come trattiamo i dati personali di chi visita %s, ai sensi dell\'art. 13 del Regolamento (UE) 2016/679 ("GDPR").' ), '<strong>' . self::e( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</strong>' ) . '</p>';

		// 1. Titolare
		$h[] = '<h2>' . self::t( '1. Titolare del trattamento' ) . '</h2><p>';
		$h[] = '<strong>' . self::owner_name( $s ) . '</strong><br>';
		$h[] = self::t( 'Sede legale:' ) . ' ' . self::v( self::address( $o['address'] ), 'indirizzo della sede' ) . '<br>';
		$h[] = ( $school ? self::t( 'C.F.:' ) : self::t( 'P.IVA / C.F.:' ) ) . ' ' . self::v( $o['vat'], 'P.IVA o codice fiscale' ) . '<br>';
		$h[] = self::t( 'Email:' ) . ' ' . $email;
		if ( $o['pec'] ) {
			$h[] = '<br>' . self::t( 'PEC:' ) . ' ' . self::e( $o['pec'] );
		}
		if ( $o['phone'] ) {
			$h[] = '<br>' . self::t( 'Telefono:' ) . ' ' . self::e( $o['phone'] );
		}
		$h[] = '</p>';
		if ( $o['dpo'] ) {
			$h[] = '<p>' . self::t( 'Responsabile della protezione dei dati (DPO):' ) . ' ' . self::dot( self::e( $o['dpo'] ) ) . '</p>';
		} elseif ( $school ) {
			$h[] = '<p>' . self::t( 'Responsabile della protezione dei dati (DPO):' ) . ' ' . self::v( '', 'nome e contatti del DPO' ) . '.</p>';
		} else {
			$h[] = '<p>' . self::t( 'Non è stato nominato un Responsabile della protezione dei dati (DPO), perché per la nostra attività non è obbligatorio.' ) . '</p>';
		}

		// 2. Dati trattati
		$h[] = '<h2>' . self::t( '2. Quali dati trattiamo' ) . '</h2>';
		$h[] = '<h3>' . self::t( 'Dati di navigazione' ) . '</h3><p>' . self::t( 'Quando visiti il sito, i server che lo ospitano registrano in automatico alcuni dati tecnici: indirizzo IP, data e ora della richiesta, pagina visitata, browser e sistema operativo. Li usiamo solo per far funzionare il sito e per proteggerlo da abusi.' ) . '</p>';
		if ( isset( $services['cf7'] ) ) {
			$h[] = '<h3>' . self::t( 'Dati inviati con i moduli' ) . '</h3><p>' . self::t( 'Se compili un modulo del sito riceviamo i dati che inserisci. Sono obbligatori solo i campi indicati come tali: senza di questi non possiamo rispondere. Se ci scrivi per email o ci telefoni, trattiamo i dati che ci comunichi per le stesse finalità.' ) . '</p>';
		} else {
			$h[] = '<h3>' . self::t( 'Dati che ci comunichi' ) . '</h3><p>' . self::t( 'Se ci scrivi per email o ci telefoni, trattiamo i dati che ci comunichi per rispondere.' ) . '</p>';
		}
		if ( self::has_purpose( $services, 'ordini' ) ) {
			$h[] = '<h3>' . self::t( 'Acquisti' ) . '</h3><p>' . self::t( 'Per gestire gli ordini trattiamo i dati anagrafici, di contatto e di spedizione. I pagamenti sono gestiti dai fornitori di servizi di pagamento, che agiscono come titolari autonomi: non riceviamo né conserviamo i dati completi della tua carta.' ) . '</p>';
		}
		$h[] = '<h3>' . self::t( 'Cookie' ) . '</h3><p>' . ( PCK_Services::needs_consent( $services )
			? self::t( 'Il sito usa cookie tecnici e, solo con il tuo consenso, cookie di altre categorie.' )
			: self::t( 'Il sito usa solo cookie e strumenti tecnici, che non richiedono il tuo consenso.' ) )
			. ( $cookie ? ' ' . sprintf( self::t( 'I dettagli sono nella %s.' ), '<a href="' . esc_url( $cookie ) . '">' . self::t( 'Cookie policy' ) . '</a>' ) : '' ) . '</p>';

		// 3. Finalità
		$h[] = '<h2>' . self::t( '3. Perché trattiamo i dati e per quanto tempo' ) . '</h2>';
		$h[] = '<table class="pck-table"><thead><tr><th>' . self::t( 'Finalità' ) . '</th><th>' . self::t( 'Base giuridica (art. 6 GDPR)' ) . '</th><th>' . self::t( 'Dati' ) . '</th><th>' . self::t( 'Conservazione' ) . '</th></tr></thead><tbody>';
		foreach ( self::purposes( $s, $services ) as $r ) {
			$h[] = '<tr><td>' . self::e( $r[0] ) . '</td><td>' . self::e( $r[1] ) . '</td><td>' . self::e( $r[2] ) . '</td><td>' . self::e( $r[3] ) . '</td></tr>';
		}
		$h[] = '</tbody></table>';
		if ( ! self::has_purpose( $services, 'newsletter' ) && ! self::has_purpose( $services, 'marketing' ) ) {
			$h[] = '<p>' . self::t( 'Non usiamo i tuoi dati per inviarti comunicazioni commerciali e non li vendiamo a nessuno.' ) . '</p>';
		}

		// 4. Destinatari
		$h[] = '<h2>' . self::t( '4. Chi può vedere i dati' ) . '</h2>';
		$h[] = '<p>' . self::t( 'I dati sono trattati dal personale autorizzato del titolare. Ci avvaliamo inoltre di questi fornitori, nominati responsabili del trattamento (art. 28 GDPR) o che agiscono come titolari autonomi:' ) . '</p><ul>';
		$h[] = '<li><strong>' . self::v( $s['hosting']['provider'], 'fornitore di hosting' ) . '</strong>' . ( $s['hosting']['country'] ? ' (' . self::e( self::t( $s['hosting']['country'] ) ) . ')' : '' ) . ': ' . self::t( 'hosting del sito.' ) . '</li>';
		if ( $s['hosting']['mail'] && $s['hosting']['mail'] !== $s['hosting']['provider'] ) {
			$h[] = '<li><strong>' . self::e( $s['hosting']['mail'] ) . '</strong>: ' . self::t( 'servizio di posta elettronica.' ) . '</li>';
		}
		$seen = array();
		foreach ( $services as $svc ) {
			if ( empty( $svc['provider'] ) || empty( $svc['privacy'] ) ) {
				continue;
			}
			$key = $svc['provider'] . '|' . $svc['privacy'];
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = 1;
			$h[]          = '<li><strong>' . self::e( $svc['provider'] ) . '</strong>' . ( $svc['country'] ? ' (' . self::e( $svc['country'] ) . ')' : '' ) . ': ' . self::dot( self::e( $svc['privacy'] ) )
				. ( $svc['policy_url'] ? ' ' . self::link( $svc['policy_url'], self::t( 'Informativa del fornitore' ) ) : '' ) . '</li>';
		}
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $s['extra'] ) ) ) as $line ) {
			$h[] = '<li>' . self::e( $line ) . '</li>';
		}
		$h[] = '</ul><p>' . self::t( 'I dati possono essere comunicati alle autorità quando lo impone la legge.' ) . '</p>';

		// 5. Trasferimenti
		$transfers = array();
		foreach ( $services as $svc ) {
			if ( ! empty( $svc['transfer'] ) && ! empty( $svc['provider'] ) ) {
				$transfers[ $svc['provider'] ] = $svc['transfer'];
			}
		}
		$h[] = '<h2>' . self::t( '5. Trasferimenti fuori dall\'Unione europea' ) . '</h2>';
		if ( $transfers ) {
			$dpf   = array_keys( array_intersect( $transfers, array( 'dpf' ) ) );
			$other = array_keys( array_diff( $transfers, array( 'dpf' ) ) );
			$p     = array();
			if ( $dpf ) {
				$p[] = sprintf( self::t( 'Alcuni fornitori (%s) hanno sede negli Stati Uniti o vi trasferiscono dati. Il trasferimento si basa sulla decisione di adeguatezza della Commissione europea sull\'<em>EU-U.S. Data Privacy Framework</em>, a cui aderiscono, e sulle Clausole contrattuali tipo approvate dalla Commissione.' ), self::e( implode( ', ', $dpf ) ) );
			}
			if ( $other ) {
				$p[] = sprintf( self::t( 'Per %s il trasferimento può avvenire verso server fuori dall\'UE, con le garanzie previste dagli artt. 44 e seguenti del GDPR (in particolare le Clausole contrattuali tipo).' ), self::e( implode( ', ', $other ) ) );
			}
			$h[] = '<p>' . implode( ' ', $p ) . '</p>';
		} else {
			$h[] = '<p>' . self::t( 'I dati sono trattati all\'interno dell\'Unione europea.' ) . '</p>';
		}

		// 6. Diritti
		$h[] = '<h2>' . self::t( '6. I tuoi diritti' ) . '</h2><p>' . self::t( 'In ogni momento puoi chiedere di accedere ai tuoi dati (art. 15), correggerli (art. 16), cancellarli (art. 17), limitarne il trattamento (art. 18), riceverli in un formato strutturato (art. 20) e opporti al trattamento basato sul legittimo interesse (art. 21). Se il trattamento si basa sul consenso puoi revocarlo quando vuoi, senza conseguenze sui trattamenti già fatti.' ) . '</p>';
		$h[] = '<p>' . sprintf( self::t( 'Per esercitare i tuoi diritti scrivi a %s.' ), $email . ( $o['pec'] ? ' ' . sprintf( self::t( 'o alla PEC %s' ), self::e( $o['pec'] ) ) : '' ) ) . ' ' . self::t( 'Ti risponderemo entro un mese.' ) . '</p>';
		$h[] = '<p>' . sprintf( self::t( 'Puoi anche presentare reclamo al Garante per la protezione dei dati personali (%s) o all\'autorità di controllo del Paese in cui vivi o lavori.' ), self::link( 'https://www.garanteprivacy.it', 'www.garanteprivacy.it' ) ) . '</p>';

		// 7-8
		$h[] = '<h2>' . self::t( '7. Decisioni automatizzate' ) . '</h2><p>' . self::t( 'Non prendiamo decisioni basate unicamente su trattamenti automatizzati, profilazione compresa, che producano effetti giuridici sull\'interessato.' ) . '</p>';
		$h[] = '<h2>' . self::t( '8. Modifiche' ) . '</h2><p>' . self::t( 'Potremmo aggiornare questa informativa, per esempio se aggiungiamo nuovi servizi al sito. La data dell\'ultimo aggiornamento è indicata in alto.' ) . '</p>';
		$h[] = '</div>';

		return apply_filters( 'pck_privacy_html', implode( "\n", $h ), $s );
	}

	// ------------------------------------------------------------ cookie policy

	/** Shortcode [pck_cookie_policy lang="it|en"]. */
	public static function cookie( $atts = array() ) {
		return PCK_I18n::with( $atts, function () {
			return self::cookie_html();
		} );
	}

	private static function cookie_html() {
		$s        = PCK_Settings::get();
		$services = PCK_Services::localize( PCK_Services::enabled( $s ) );
		$consent  = PCK_Services::needs_consent( $services );
		$privacy  = self::page_url( 'privacy' );
		$h        = array();

		$h[] = '<div class="pck-policy pck-cookie">';
		$h[] = '<p><em>' . self::t( 'Ultimo aggiornamento:' ) . ' ' . self::e( self::date_label( $s ) ) . '</em></p>';
		$h[] = '<p>' . self::t( 'Questa pagina spiega quali cookie e strumenti simili usa il sito.' ) . ( $privacy ? ' ' . sprintf( self::t( 'Per tutto il resto vale la %s.' ), '<a href="' . esc_url( $privacy ) . '">' . self::t( 'Privacy policy' ) . '</a>' ) : '' ) . '</p>';
		$h[] = '<h2>' . self::t( '1. Cosa sono i cookie' ) . '</h2><p>' . self::t( 'I cookie sono piccoli file di testo che un sito salva nel browser. Strumenti simili, come il <em>localStorage</em>, funzionano in modo analogo. Alcuni sono indispensabili al funzionamento del sito (cookie tecnici); altri servono a misurare le visite, a mostrare contenuti di altri siti o pubblicità, e per questi la legge richiede il tuo consenso.' ) . '</p>';

		$h[] = '<h2>' . self::t( '2. Quali cookie usa questo sito' ) . '</h2>';
		if ( $consent ) {
			$h[] = '<p>' . self::t( 'Il sito usa cookie tecnici, che non richiedono consenso (art. 122 del Codice Privacy), e, solo se li accetti dal banner, cookie delle categorie indicate qui sotto (consenso, art. 6.1.a GDPR).' ) . '</p>';
		} else {
			$h[] = '<p>' . self::t( '<strong>Il sito usa solo cookie e strumenti tecnici.</strong> Non usa cookie statistici, di profilazione o pubblicitari. Per questo non ti chiediamo il consenso e non trovi un banner dei cookie: secondo l\'art. 122 del Codice Privacy (D.lgs. 196/2003) e le Linee guida del Garante del 10 giugno 2021, gli strumenti tecnici non lo richiedono.' ) . '</p>';
		}

		$first = self::t( '(prima parte)' );
		$third = self::t( '(terza parte)' );
		foreach ( PCK_Services::used_categories( $services ) as $cat ) {
			$rows = array();
			foreach ( $services as $svc ) {
				if ( $svc['category'] !== $cat || empty( $svc['cookies'] ) ) {
					continue;
				}
				foreach ( $svc['cookies'] as $c ) {
					$provider = $svc['provider'] ? $svc['provider'] : self::t( 'Questo sito' );
					$rows[]   = '<tr><td><code>' . self::e( $c[0] ) . '</code></td><td>' . self::e( $provider ) . ' ' . ( '3' === $c[2] ? $third : $first ) . '</td><td>'
						. self::e( $svc['purpose'] ?? '' ) . ( $svc['policy_url'] ? ' ' . self::link( $svc['policy_url'], self::t( 'Informativa' ) ) : '' ) . '</td><td>' . self::e( $c[1] ) . '</td></tr>';
				}
			}
			if ( 'necessary' === $cat && $consent ) {
				array_unshift( $rows, '<tr><td><code>pc_consent</code></td><td>' . self::t( 'Questo sito' ) . ' ' . $first . '</td><td>' . self::t( 'Ricorda le tue scelte sui cookie' ) . ( ! empty( $s['log']['enabled'] ) ? ' ' . self::t( 'e contiene il codice anonimo con cui le registriamo' ) : '' ) . '.</td><td>' . self::t( '6 mesi' ) . '</td></tr>' );
			}
			if ( ! $rows ) {
				continue;
			}
			$h[] = '<h3>' . self::e( self::t( PCK_Services::CATEGORIES[ $cat ]['label'] ) ) . '</h3><p>' . self::e( self::t( PCK_Services::CATEGORIES[ $cat ]['description'] ) ) . '</p>';
			$h[] = '<table class="pck-table"><thead><tr><th>' . self::t( 'Nome' ) . '</th><th>' . self::t( 'Fornitore' ) . '</th><th>' . self::t( 'Finalità' ) . '</th><th>' . self::t( 'Durata' ) . '</th></tr></thead><tbody>' . implode( '', $rows ) . '</tbody></table>';
		}

		$ext = array();
		foreach ( array( 'google_fonts', 'cdn' ) as $id ) {
			if ( isset( $services[ $id ] ) ) {
				$ext[] = $services[ $id ]['provider'];
			}
		}
		if ( $ext ) {
			$h[] = '<h3>' . self::t( 'Risorse caricate da altri siti' ) . '</h3><p>' . sprintf( self::t( 'Il sito carica alcune risorse da %s' ), self::dot( self::e( implode( ', ', $ext ) ) ) ) . ' ' . self::t( 'Non installano cookie, ma ricevono l\'indirizzo IP del tuo dispositivo per consegnare i file.' ) . '</p>';
		}

		if ( $consent ) {
			$h[] = '<h2>' . self::t( '3. Come dai e revochi il consenso' ) . '</h2><p>' . sprintf( self::t( 'Alla prima visita un banner ti chiede se accettare i cookie non tecnici. Puoi accettarli tutti, rifiutarli o scegliere per categoria. Chiudendo il banner con la X continui senza accettare. La scelta vale 6 mesi; te la richiederemo prima solo se cambiano i servizi usati. Puoi cambiare idea in qualsiasi momento: %s.' ), self::preferences_link( array() ) ) . '</p>';
			if ( ! empty( $s['log']['enabled'] ) ) {
				$h[] = '<p>' . self::t( 'Registriamo ogni scelta con un codice anonimo, per poter dimostrare il consenso. Il codice della tua scelta su questo dispositivo è <code data-pck-consent-id>…</code>: indicalo se ci scrivi per avere informazioni sul consenso registrato.' ) . '</p>';
			}
			$transfers = array();
			foreach ( $services as $svc ) {
				if ( 'necessary' !== $svc['category'] && ! empty( $svc['transfer'] ) ) {
					$transfers[] = $svc['provider'];
				}
			}
			if ( $transfers ) {
				$h[] = '<p>' . sprintf( self::t( 'Alcuni fornitori (%s) possono trasferire dati fuori dall\'UE, in particolare negli Stati Uniti, sulla base dell\'<em>EU-U.S. Data Privacy Framework</em> o delle Clausole contrattuali tipo.' ), self::e( implode( ', ', array_unique( $transfers ) ) ) ) . '</p>';
			}
		} else {
			$h[] = '<h2>' . self::t( '3. Se in futuro useremo altri cookie' ) . '</h2><p>' . self::t( 'Se aggiungeremo strumenti che richiedono il consenso, aggiorneremo questa pagina e ti mostreremo un banner per scegliere, prima di attivarli.' ) . '</p>';
		}

		$h[] = '<h2>' . self::t( '4. Gestire i cookie dal browser' ) . '</h2><p>' . self::t( 'Puoi vedere e cancellare cookie e dati dei siti dalle impostazioni del browser:' ) . '</p><ul>'
			. '<li>' . self::link( self::t( 'https://support.google.com/chrome/answer/95647?hl=it' ), 'Google Chrome' ) . '</li>'
			. '<li>' . self::link( self::t( 'https://support.mozilla.org/it/kb/Gestione%20dei%20cookie' ), 'Mozilla Firefox' ) . '</li>'
			. '<li>' . self::link( self::t( 'https://support.apple.com/it-it/guide/safari/sfri11471/mac' ), 'Apple Safari' ) . '</li>'
			. '<li>' . self::link( self::t( 'https://support.microsoft.com/it-it/microsoft-edge/eliminare-i-cookie-in-microsoft-edge-63947406-40ac-c3b8-57b9-2a946a29ae09' ), 'Microsoft Edge' ) . '</li></ul>'
			. '<p>' . self::t( 'Se blocchi tutti i cookie, alcune funzioni del sito potrebbero non funzionare.' ) . '</p>';

		$h[] = '<h2>' . self::t( '5. Titolare e contatti' ) . '</h2><p>' . sprintf( self::t( 'Il titolare del trattamento è %s' ), self::dot( '<strong>' . self::owner_name( $s ) . '</strong>' ) ) . ' ' . sprintf( self::t( 'Per qualsiasi domanda scrivi a %s.' ), ( $s['owner']['email'] ? '<a href="mailto:' . esc_attr( $s['owner']['email'] ) . '">' . self::e( $s['owner']['email'] ) . '</a>' : self::v( '', 'email' ) ) ) . '</p>';
		$h[] = '</div>';

		return apply_filters( 'pck_cookie_html', implode( "\n", $h ), $s );
	}

	/**
	 * Shortcode [pck_cookie_preferences testo="…" lang="it|en"]: link che riapre le preferenze del banner
	 * (se il banner non serve, rimanda alla cookie policy). Senza testo usa "Preferenze cookie" / "Cookie preferences".
	 */
	public static function preferences_link( $atts ) {
		return PCK_I18n::with( $atts, function () use ( $atts ) {
			$atts = shortcode_atts( array( 'testo' => '', 'text' => '', 'lang' => '' ), (array) $atts );
			if ( ! PCK_Services::needs_consent( PCK_Services::enabled() ) ) {
				$url = self::page_url( 'cookie' );
				return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( self::t( 'Cookie policy' ) ) . '</a>' : '';
			}
			$text = '' !== $atts['testo'] ? $atts['testo'] : ( '' !== $atts['text'] ? $atts['text'] : self::t( 'Preferenze cookie' ) );
			return '<a href="#preferenze-cookie" data-pc-open>' . esc_html( $text ) . '</a>';
		} );
	}

	// ------------------------------------------------------------ pagine

	/** Crea le pagine mancanti con gli shortcode e imposta la pagina privacy di WordPress. */
	public static function create_pages() {
		$s   = PCK_Settings::get();
		$ids = array();
		$map = array(
			'privacy' => array( 'Privacy Policy', 'privacy-policy', '[pck_privacy_policy]' ),
			'cookie'  => array( 'Cookie Policy', 'cookie-policy', '[pck_cookie_policy]' ),
		);
		if ( 'legal' === $s['terms']['type'] ) {
			$map['terms'] = array( 'Note legali', 'note-legali', '[pck_terms]' );
		} elseif ( 'sales' === $s['terms']['type'] ) {
			$map['terms'] = array( 'Condizioni generali di vendita', 'condizioni-di-vendita', '[pck_terms]' );
		}
		$created = array();
		foreach ( $map as $key => $p ) {
			$id = (int) $s['pages'][ $key ];
			if ( $id && get_post_status( $id ) && 'trash' !== get_post_status( $id ) ) {
				$ids[ $key ] = $id;
				continue;
			}
			// Riusa la pagina privacy di WordPress se è ancora la bozza o il testo di esempio (resta una revisione).
			if ( 'privacy' === $key ) {
				$wp_id = (int) get_option( 'wp_page_for_privacy_policy' );
				$wp    = $wp_id ? get_post( $wp_id ) : null;
				if ( $wp && 'trash' !== $wp->post_status && ( 'draft' === $wp->post_status || preg_match( '/Suggested text:|Testo suggerito:|wp-policy-help|privacy-policy-tutorial/i', $wp->post_content ) ) ) {
					wp_update_post( array(
						'ID'           => $wp_id,
						'post_status'  => 'publish',
						'post_content' => "<!-- wp:shortcode -->\n" . $p[2] . "\n<!-- /wp:shortcode -->",
					) );
					$ids[ $key ] = $wp_id;
					$created[]   = $p[0] . ' (pagina esistente aggiornata)';
					continue;
				}
			}
			$ids[ $key ] = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $p[0],
				'post_name'    => $p[1],
				'post_content' => "<!-- wp:shortcode -->\n" . $p[2] . "\n<!-- /wp:shortcode -->",
			) );
			$created[] = $p[0];
		}
		PCK_Settings::set_pages( $ids['privacy'], $ids['cookie'], $ids['terms'] ?? null );
		update_option( 'wp_page_for_privacy_policy', (int) $ids['privacy'] );
		return $created;
	}
}
