<?php
/**
 * Note legali (sito vetrina) e Condizioni generali di vendita (e-commerce verso consumatori), in italiano o in inglese.
 * Shortcode: [pck_terms lang="it|en"]. Ogni sezione è filtrabile (pck_terms_sections) per sostituirla con una clausola approvata.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Terms {

	public static function init() {
		add_shortcode( 'pck_terms', array( __CLASS__, 'render' ) );
	}

	/** Testo nella lingua della pagina (vedi PCK_I18n::t()). */
	private static function t( $s ) {
		return PCK_I18n::t( $s );
	}

	private static function date_label( $s ) {
		return PCK_I18n::date( $s['terms_updated'] );
	}

	/** Blocco identificativo del titolare/venditore. */
	private static function identity( $s ) {
		$o = $s['owner'];
		$h = '<p><strong>' . PCK_Policies::owner_name( $s ) . '</strong><br>';
		$h .= self::t( 'Sede legale:' ) . ' ' . PCK_Policies::v( PCK_Policies::address( $o['address'] ), 'indirizzo della sede' ) . '<br>';
		$h .= self::t( 'P.IVA / C.F.:' ) . ' ' . PCK_Policies::v( $o['vat'], 'P.IVA o codice fiscale' );
		if ( $o['registry'] ) {
			$h .= '<br>' . esc_html( $o['registry'] );
		}
		$h .= '<br>' . self::t( 'Email:' ) . ' ' . ( $o['email'] ? '<a href="mailto:' . esc_attr( $o['email'] ) . '">' . esc_html( $o['email'] ) . '</a>' : PCK_Policies::v( '', 'email' ) );
		if ( $o['pec'] ) {
			$h .= '<br>' . self::t( 'PEC:' ) . ' ' . esc_html( $o['pec'] );
		}
		if ( $o['phone'] ) {
			$h .= '<br>' . self::t( 'Telefono:' ) . ' ' . esc_html( $o['phone'] );
		}
		return $h . '</p>';
	}

	private static function policy_links() {
		$p = PCK_Policies::page_url( 'privacy' );
		$c = PCK_Policies::page_url( 'cookie' );
		$l = array();
		if ( $p ) {
			$l[] = '<a href="' . esc_url( $p ) . '">' . self::t( 'Privacy policy' ) . '</a>';
		}
		if ( $c ) {
			$l[] = '<a href="' . esc_url( $c ) . '">' . self::t( 'Cookie policy' ) . '</a>';
		}
		return $l ? implode( self::t( ' e ' ), $l ) : self::t( 'privacy e cookie policy' );
	}

	private static function forum( $s ) {
		$city = trim( $s['terms']['law_city'] );
		return sprintf(
			self::t( 'Per i consumatori è competente il giudice del luogo di residenza o domicilio del consumatore (art. 66-bis del Codice del Consumo). Negli altri casi è competente in via esclusiva il foro di %s.' ),
			$city ? esc_html( $city ) : PCK_Policies::v( '', 'città del foro competente' )
		);
	}

	/** Shortcode [pck_terms lang="it|en"]. */
	public static function render( $atts = array() ) {
		return PCK_I18n::with( $atts, function () {
			return self::render_html();
		} );
	}

	private static function render_html() {
		$s = PCK_Settings::get();
		if ( 'sales' === $s['terms']['type'] ) {
			$sections = self::sales( $s );
		} elseif ( 'legal' === $s['terms']['type'] ) {
			$sections = self::legal( $s );
		} else {
			return current_user_can( 'manage_options' ) ? '<p><mark>Scegli il tipo di documento in Impostazioni → Privacy e cookie → Termini.</mark></p>' : '';
		}
		$sections = apply_filters( 'pck_terms_sections', $sections, $s );

		$h = array( '<div class="pck-policy pck-terms">', '<p><em>' . self::t( 'Ultimo aggiornamento:' ) . ' ' . esc_html( self::date_label( $s ) ) . '</em></p>' );
		$n = 0;
		foreach ( $sections as $sec ) {
			$h[] = '<h2>' . ( ++$n ) . '. ' . esc_html( $sec[0] ) . '</h2>' . $sec[1];
		}
		$h[] = '</div>';
		return implode( "\n", $h );
	}

	// ------------------------------------------------------------ note legali

	public static function legal( $s ) {
		$site = esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) );
		return array(
			'legal-owner'    => array( self::t( 'Titolare del sito' ), '<p>' . sprintf( self::t( 'Il sito %s è gestito da:' ), '<strong>' . $site . '</strong>' ) . '</p>' . self::identity( $s ) ),
			'legal-ip'       => array( self::t( 'Proprietà intellettuale' ), '<p>' . self::t( 'Testi, immagini, loghi, marchi e ogni altro contenuto del sito sono di proprietà del titolare o usati con il permesso dei rispettivi titolari. Non possono essere copiati, modificati o diffusi senza autorizzazione scritta, salvo l\'uso personale e la citazione di brevi parti con l\'indicazione della fonte.' ) . '</p>' ),
			'legal-content'  => array( self::t( 'Contenuti del sito' ), '<p>' . self::t( 'Le informazioni pubblicate sono curate con attenzione, ma possono contenere imprecisioni o non essere aggiornate. Hanno scopo informativo e non costituiscono un\'offerta vincolante, salvo dove indicato espressamente. Il titolare non risponde dei danni derivanti dall\'uso delle informazioni del sito, nei limiti consentiti dalla legge.' ) . '</p>' ),
			'legal-links'    => array( self::t( 'Link ad altri siti' ), '<p>' . self::t( 'Il sito può contenere link a siti di terzi, su cui il titolare non ha alcun controllo e di cui non è responsabile.' ) . '</p>' ),
			'legal-privacy'  => array( self::t( 'Privacy e cookie' ), '<p>' . sprintf( self::t( 'Come trattiamo i dati personali e quali cookie usiamo è spiegato nelle pagine %s.' ), self::policy_links() ) . '</p>' ),
			'legal-law'      => array( self::t( 'Legge applicabile' ), '<p>' . self::t( 'Queste note legali sono regolate dalla legge italiana.' ) . ' ' . self::forum( $s ) . '</p>' ),
		);
	}

	// ------------------------------------------------------------ condizioni di vendita

	public static function sales( $s ) {
		$t        = $s['terms'];
		$o        = $s['owner'];
		$email    = $o['email'] ? '<a href="mailto:' . esc_attr( $o['email'] ) . '">' . esc_html( $o['email'] ) . '</a>' : PCK_Policies::v( '', 'email' );
		$withdraw = $t['withdraw_url']
			? '<a href="' . esc_url( $t['withdraw_url'] ) . '"><strong>' . self::t( 'recedi dal contratto qui' ) . '</strong></a>'
			: '<strong>' . self::t( 'recedi dal contratto qui' ) . '</strong> ' . PCK_Policies::v( '', 'link alla funzione di recesso online' );
		$return   = $t['return_address'] ? esc_html( $t['return_address'] ) : ( $o['address'] ? esc_html( $o['address'] ) : PCK_Policies::v( '', 'indirizzo per i resi' ) );

		$sec = array();

		$sec['sales-seller'] = array( self::t( 'Venditore' ), '<p>' . sprintf( self::t( 'I prodotti in vendita su %s sono venduti da:' ), '<strong>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</strong>' ) . '</p>' . self::identity( $s ) );

		$sec['sales-scope'] = array( self::t( 'Ambito' ), '<p>' . self::t( 'Queste condizioni regolano gli acquisti fatti sul sito. Se acquisti come consumatore, cioè per scopi estranei alla tua attività professionale, si applicano in ogni caso le tutele del Codice del Consumo (D.lgs. 206/2005), che prevalgono su qualsiasi clausola contraria. Ti consigliamo di salvare o stampare queste condizioni: le ricevi anche nella conferma d\'ordine.' ) . '</p>' );

		$sec['sales-products'] = array( self::t( 'Prodotti e prezzi' ), '<p>' . self::t( 'Le caratteristiche essenziali dei prodotti sono descritte nelle rispettive schede. I prezzi sono in euro e comprendono l\'IVA. Le spese di consegna e gli eventuali altri costi sono indicati prima della conferma dell\'ordine.' ) . '</p>' );

		$sec['sales-order'] = array( self::t( 'Come si conclude il contratto' ), '<p>' . self::t( 'Per acquistare aggiungi i prodotti al carrello, inserisci i dati richiesti, scegli consegna e pagamento e conferma con il pulsante di ordine con obbligo di pagamento. Prima di confermare puoi controllare e correggere i dati inseriti. Il contratto è concluso quando ricevi l\'email di conferma dell\'ordine, che contiene il riepilogo dell\'acquisto e queste condizioni.' ) . '</p>' );

		$pay = trim( $t['payments'] ) ? esc_html( $t['payments'] ) : PCK_Policies::v( '', 'metodi di pagamento accettati' );
		$sec['sales-payment'] = array( self::t( 'Pagamento' ), '<p>' . sprintf( self::t( 'Puoi pagare con: %s.' ), $pay ) . ' ' . self::t( 'I pagamenti sono gestiti dai fornitori del servizio di pagamento su connessioni protette: non riceviamo né conserviamo i dati completi della tua carta.' ) . '</p>' );

		$ship = trim( $t['shipping'] ) ? '<p>' . nl2br( esc_html( $t['shipping'] ) ) . '</p>' : '<p>' . PCK_Policies::v( '', 'zone servite, corrieri e tempi di consegna' ) . '</p>';
		$sec['sales-delivery'] = array( self::t( 'Consegna' ), $ship . '<p>' . self::t( 'Se non è indicato un termine diverso, consegniamo entro 30 giorni dalla conclusione del contratto (art. 61 del Codice del Consumo). Il rischio di perdita o danneggiamento dei prodotti passa a te quando li ricevi tu o una persona da te indicata (art. 63). Ti consigliamo di controllare il pacco alla consegna e di segnalare subito eventuali danni.' ) . '</p>' );

		$sec['sales-withdrawal'] = array( self::t( 'Diritto di recesso' ), '<p>' . self::t( 'Se sei un consumatore puoi recedere dal contratto, senza indicarne le ragioni, entro <strong>14 giorni</strong> dal giorno in cui tu o una persona da te indicata ricevete i prodotti. Se l\'ordine comprende più prodotti consegnati separatamente, i 14 giorni partono dalla consegna dell\'ultimo.' ) . '</p>'
			. '<p>' . self::t( 'Per recedere puoi:' ) . '</p><ul>'
			. '<li>' . sprintf( self::t( 'usare la funzione di recesso online: %s (art. 54-bis del Codice del Consumo). Inserisci i dati richiesti e premi <strong>Conferma recesso</strong>: ricevi per email la conferma con data e ora;' ), $withdraw ) . '</li>'
			. '<li>' . sprintf( self::t( 'oppure inviarci una dichiarazione esplicita a %s, anche usando il modulo tipo riportato in fondo (non è obbligatorio).' ), $email . ( $o['pec'] ? ' ' . sprintf( self::t( 'o alla PEC %s' ), esc_html( $o['pec'] ) ) : '' ) ) . '</li></ul>'
			. '<p>' . self::t( 'Per rispettare il termine basta inviare la comunicazione prima della scadenza dei 14 giorni.' ) . '</p>'
			. '<p>' . sprintf( self::t( '<strong>Restituzione dei prodotti.</strong> Devi rispedire i prodotti a %s senza indebito ritardo e comunque entro 14 giorni dalla comunicazione del recesso.' ), $return ) . ' '
			. ( 'seller' === $t['return_cost'] ? self::t( 'I costi della restituzione sono a nostro carico.' ) : self::t( 'I costi diretti della restituzione sono a tuo carico.' ) )
			. ' ' . self::t( 'Rispondi solo della diminuzione di valore dei prodotti dovuta a una manipolazione diversa da quella necessaria per verificarne natura, caratteristiche e funzionamento.' ) . '</p>'
			. '<p>' . self::t( '<strong>Rimborso.</strong> Ti rimborsiamo tutti i pagamenti ricevuti, comprese le spese di consegna standard, senza indebito ritardo e comunque entro 14 giorni dal giorno in cui riceviamo la comunicazione di recesso, con lo stesso mezzo di pagamento che hai usato, salvo diverso accordo e senza costi per te. Possiamo trattenere il rimborso finché non riceviamo i prodotti o finché non ci dimostri di averli rispediti, se questo avviene prima.' ) . '</p>'
			. '<p>' . self::t( '<strong>Esclusioni.</strong> Il recesso non si applica, tra l\'altro, ai prodotti confezionati su misura o personalizzati, ai prodotti che rischiano di deteriorarsi o scadere rapidamente e ai prodotti sigillati che non si prestano a essere restituiti per motivi igienici o di protezione della salute, se sono stati aperti dopo la consegna (art. 59 del Codice del Consumo).' ) . '</p>' );

		$sec['sales-warranty'] = array( self::t( 'Garanzia legale di conformità' ), '<p>' . sprintf( self::t( 'Come consumatore hai diritto alla garanzia legale di conformità prevista dagli artt. 128 e seguenti del Codice del Consumo: rispondiamo dei difetti di conformità che si manifestano entro <strong>2 anni dalla consegna</strong>. In caso di difetto puoi chiedere la riparazione o la sostituzione del prodotto senza spese e, nei casi previsti dalla legge, una riduzione del prezzo o la risoluzione del contratto. Per far valere la garanzia scrivi a %s indicando il numero d\'ordine e il difetto riscontrato. L\'eventuale garanzia commerciale del produttore si aggiunge alla garanzia legale e non la sostituisce.' ), $email ) . '</p>' );

		$adr = trim( $t['adr'] )
			? ' ' . sprintf( self::t( 'Per risolvere le controversie in via extragiudiziale aderiamo a: %s' ), PCK_Policies::dot( esc_html( $t['adr'] ) ) )
			: ' ' . self::t( 'Resta ferma la possibilità di rivolgerti a un organismo di risoluzione alternativa delle controversie (ADR) riconosciuto.' );
		$sec['sales-claims'] = array( self::t( 'Assistenza e reclami' ), '<p>' . sprintf( self::t( 'Per assistenza o reclami scrivi a %s.' ), $email ) . ' ' . self::t( 'Ti risponderemo il prima possibile.' ) . $adr . '</p>' );

		$sec['sales-privacy'] = array( self::t( 'Dati personali' ), '<p>' . sprintf( self::t( 'I dati che ci fornisci con l\'ordine sono trattati come spiegato nella %s.' ), self::policy_links() ) . '</p>' );

		$sec['sales-law'] = array( self::t( 'Legge applicabile e foro' ), '<p>' . self::t( 'Il contratto è regolato dalla legge italiana, fatte salve le norme più favorevoli del Paese in cui risiede abitualmente il consumatore.' ) . ' ' . self::forum( $s ) . '</p>' );

		$sec['sales-changes'] = array( self::t( 'Modifiche' ), '<p>' . self::t( 'Possiamo aggiornare queste condizioni. Al tuo ordine si applicano quelle in vigore al momento dell\'acquisto, che trovi nell\'email di conferma.' ) . '</p>' );

		$sec['sales-form'] = array( self::t( 'Modulo tipo di recesso' ), '<p><em>' . self::t( '(Allegato I, parte B, del Codice del Consumo. Compilalo e invialo solo se vuoi recedere dal contratto.)' ) . '</em></p>'
			. '<blockquote><p>' . self::t( 'Destinatario:' ) . ' ' . PCK_Policies::owner_name( $s ) . ', ' . PCK_Policies::v( $o['address'], 'indirizzo' ) . ', ' . esc_html( $o['email'] ) . '</p>'
			. '<p>' . self::t( 'Con la presente io/noi (*) notifico/notifichiamo (*) il recesso dal mio/nostro (*) contratto di vendita dei seguenti beni/servizi (*):' ) . '</p>'
			. '<p>' . self::t( 'Ordinato il (*) / ricevuto il (*):' ) . '</p><p>' . self::t( 'Nome del/dei consumatore/i:' ) . '</p><p>' . self::t( 'Indirizzo del/dei consumatore/i:' ) . '</p>'
			. '<p>' . self::t( 'Firma del/dei consumatore/i (solo se il presente modulo è notificato in versione cartacea):' ) . '</p><p>' . self::t( 'Data:' ) . '</p>'
			. '<p>' . self::t( '(*) Cancellare la dicitura inutile.' ) . '</p></blockquote>' );

		return $sec;
	}

	/** Problemi da segnalare nel pannello. */
	public static function warnings( $s ) {
		$w = array();
		if ( 'sales' === $s['terms']['type'] ) {
			if ( ! $s['terms']['withdraw_url'] ) {
				$w[] = 'Manca il link alla funzione di recesso online ("recedi dal contratto qui"): dal 19 giugno 2026 è obbligatoria per chi vende online ai consumatori (art. 54-bis del Codice del Consumo).';
			}
			if ( ! trim( $s['terms']['shipping'] ) ) {
				$w[] = 'Mancano le informazioni sulla consegna (zone, corrieri, tempi).';
			}
			if ( ! trim( $s['terms']['payments'] ) ) {
				$w[] = 'Mancano i metodi di pagamento.';
			}
		}
		if ( 'none' !== $s['terms']['type'] && ! trim( $s['terms']['law_city'] ) ) {
			$w[] = 'Manca la città del foro competente (per i clienti non consumatori).';
		}
		return $w;
	}
}
