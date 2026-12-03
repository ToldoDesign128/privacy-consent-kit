<?php
/**
 * Note legali (sito vetrina) e Condizioni generali di vendita (e-commerce verso consumatori).
 * Shortcode: [pck_terms]. Ogni sezione è filtrabile (pck_terms_sections) per sostituirla con una clausola approvata.
 */

defined( 'ABSPATH' ) || exit;

class PCK_Terms {

	public static function init() {
		add_shortcode( 'pck_terms', array( __CLASS__, 'render' ) );
	}

	private static function date_label( $s ) {
		$ts = strtotime( $s['terms_updated'] );
		return date_i18n( 'j F Y', $ts ? $ts : time() );
	}

	/** Blocco identificativo del titolare/venditore. */
	private static function identity( $s ) {
		$o = $s['owner'];
		$h = '<p><strong>' . PCK_Policies::owner_name( $s ) . '</strong><br>';
		$h .= 'Sede legale: ' . PCK_Policies::v( PCK_Policies::address( $o['address'] ), 'indirizzo della sede' ) . '<br>';
		$h .= 'P.IVA / C.F.: ' . PCK_Policies::v( $o['vat'], 'P.IVA o codice fiscale' );
		if ( $o['registry'] ) {
			$h .= '<br>' . esc_html( $o['registry'] );
		}
		$h .= '<br>Email: ' . ( $o['email'] ? '<a href="mailto:' . esc_attr( $o['email'] ) . '">' . esc_html( $o['email'] ) . '</a>' : PCK_Policies::v( '', 'email' ) );
		if ( $o['pec'] ) {
			$h .= '<br>PEC: ' . esc_html( $o['pec'] );
		}
		if ( $o['phone'] ) {
			$h .= '<br>Telefono: ' . esc_html( $o['phone'] );
		}
		return $h . '</p>';
	}

	private static function policy_links() {
		$p = PCK_Policies::page_url( 'privacy' );
		$c = PCK_Policies::page_url( 'cookie' );
		$l = array();
		if ( $p ) {
			$l[] = '<a href="' . esc_url( $p ) . '">Privacy policy</a>';
		}
		if ( $c ) {
			$l[] = '<a href="' . esc_url( $c ) . '">Cookie policy</a>';
		}
		return $l ? implode( ' e ', $l ) : 'privacy e cookie policy';
	}

	private static function forum( $s ) {
		$city = trim( $s['terms']['law_city'] );
		return 'Per i consumatori è competente il giudice del luogo di residenza o domicilio del consumatore (art. 66-bis del Codice del Consumo). Negli altri casi è competente in via esclusiva il foro di '
			. ( $city ? esc_html( $city ) : PCK_Policies::v( '', 'città del foro competente' ) ) . '.';
	}

	public static function render() {
		$s = PCK_Settings::get();
		if ( 'sales' === $s['terms']['type'] ) {
			$sections = self::sales( $s );
		} elseif ( 'legal' === $s['terms']['type'] ) {
			$sections = self::legal( $s );
		} else {
			return current_user_can( 'manage_options' ) ? '<p><mark>Scegli il tipo di documento in Impostazioni → Privacy e cookie → Termini.</mark></p>' : '';
		}
		$sections = apply_filters( 'pck_terms_sections', $sections, $s );

		$h = array( '<div class="pck-policy pck-terms">', '<p><em>Ultimo aggiornamento: ' . esc_html( self::date_label( $s ) ) . '</em></p>' );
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
			'legal-owner'    => array( 'Titolare del sito', '<p>Il sito <strong>' . $site . '</strong> è gestito da:</p>' . self::identity( $s ) ),
			'legal-ip'       => array( 'Proprietà intellettuale', '<p>Testi, immagini, loghi, marchi e ogni altro contenuto del sito sono di proprietà del titolare o usati con il permesso dei rispettivi titolari. Non possono essere copiati, modificati o diffusi senza autorizzazione scritta, salvo l\'uso personale e la citazione di brevi parti con l\'indicazione della fonte.</p>' ),
			'legal-content'  => array( 'Contenuti del sito', '<p>Le informazioni pubblicate sono curate con attenzione, ma possono contenere imprecisioni o non essere aggiornate. Hanno scopo informativo e non costituiscono un\'offerta vincolante, salvo dove indicato espressamente. Il titolare non risponde dei danni derivanti dall\'uso delle informazioni del sito, nei limiti consentiti dalla legge.</p>' ),
			'legal-links'    => array( 'Link ad altri siti', '<p>Il sito può contenere link a siti di terzi, su cui il titolare non ha alcun controllo e di cui non è responsabile.</p>' ),
			'legal-privacy'  => array( 'Privacy e cookie', '<p>Come trattiamo i dati personali e quali cookie usiamo è spiegato nelle pagine ' . self::policy_links() . '.</p>' ),
			'legal-law'      => array( 'Legge applicabile', '<p>Queste note legali sono regolate dalla legge italiana. ' . self::forum( $s ) . '</p>' ),
		);
	}

	// ------------------------------------------------------------ condizioni di vendita

	public static function sales( $s ) {
		$t        = $s['terms'];
		$o        = $s['owner'];
		$email    = $o['email'] ? '<a href="mailto:' . esc_attr( $o['email'] ) . '">' . esc_html( $o['email'] ) . '</a>' : PCK_Policies::v( '', 'email' );
		$withdraw = $t['withdraw_url']
			? '<a href="' . esc_url( $t['withdraw_url'] ) . '"><strong>recedi dal contratto qui</strong></a>'
			: '<strong>recedi dal contratto qui</strong> ' . PCK_Policies::v( '', 'link alla funzione di recesso online' );
		$return   = $t['return_address'] ? esc_html( $t['return_address'] ) : ( $o['address'] ? esc_html( $o['address'] ) : PCK_Policies::v( '', 'indirizzo per i resi' ) );

		$sec = array();

		$sec['sales-seller'] = array( 'Venditore', '<p>I prodotti in vendita su <strong>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</strong> sono venduti da:</p>' . self::identity( $s ) );

		$sec['sales-scope'] = array( 'Ambito', '<p>Queste condizioni regolano gli acquisti fatti sul sito. Se acquisti come consumatore, cioè per scopi estranei alla tua attività professionale, si applicano in ogni caso le tutele del Codice del Consumo (D.lgs. 206/2005), che prevalgono su qualsiasi clausola contraria. Ti consigliamo di salvare o stampare queste condizioni: le ricevi anche nella conferma d\'ordine.</p>' );

		$sec['sales-products'] = array( 'Prodotti e prezzi', '<p>Le caratteristiche essenziali dei prodotti sono descritte nelle rispettive schede. I prezzi sono in euro e comprendono l\'IVA. Le spese di consegna e gli eventuali altri costi sono indicati prima della conferma dell\'ordine.</p>' );

		$sec['sales-order'] = array( 'Come si conclude il contratto', '<p>Per acquistare aggiungi i prodotti al carrello, inserisci i dati richiesti, scegli consegna e pagamento e conferma con il pulsante di ordine con obbligo di pagamento. Prima di confermare puoi controllare e correggere i dati inseriti. Il contratto è concluso quando ricevi l\'email di conferma dell\'ordine, che contiene il riepilogo dell\'acquisto e queste condizioni.</p>' );

		$pay = trim( $t['payments'] ) ? esc_html( $t['payments'] ) : PCK_Policies::v( '', 'metodi di pagamento accettati' );
		$sec['sales-payment'] = array( 'Pagamento', '<p>Puoi pagare con: ' . $pay . '. I pagamenti sono gestiti dai fornitori del servizio di pagamento su connessioni protette: non riceviamo né conserviamo i dati completi della tua carta.</p>' );

		$ship = trim( $t['shipping'] ) ? '<p>' . nl2br( esc_html( $t['shipping'] ) ) . '</p>' : '<p>' . PCK_Policies::v( '', 'zone servite, corrieri e tempi di consegna' ) . '</p>';
		$sec['sales-delivery'] = array( 'Consegna', $ship . '<p>Se non è indicato un termine diverso, consegniamo entro 30 giorni dalla conclusione del contratto (art. 61 del Codice del Consumo). Il rischio di perdita o danneggiamento dei prodotti passa a te quando li ricevi tu o una persona da te indicata (art. 63). Ti consigliamo di controllare il pacco alla consegna e di segnalare subito eventuali danni.</p>' );

		$sec['sales-withdrawal'] = array( 'Diritto di recesso', '<p>Se sei un consumatore puoi recedere dal contratto, senza indicarne le ragioni, entro <strong>14 giorni</strong> dal giorno in cui tu o una persona da te indicata ricevete i prodotti. Se l\'ordine comprende più prodotti consegnati separatamente, i 14 giorni partono dalla consegna dell\'ultimo.</p>'
			. '<p>Per recedere puoi:</p><ul>'
			. '<li>usare la funzione di recesso online: ' . $withdraw . ' (art. 54-bis del Codice del Consumo). Inserisci i dati richiesti e premi <strong>Conferma recesso</strong>: ricevi per email la conferma con data e ora;</li>'
			. '<li>oppure inviarci una dichiarazione esplicita a ' . $email . ( $o['pec'] ? ' o alla PEC ' . esc_html( $o['pec'] ) : '' ) . ', anche usando il modulo tipo riportato in fondo (non è obbligatorio).</li></ul>'
			. '<p>Per rispettare il termine basta inviare la comunicazione prima della scadenza dei 14 giorni.</p>'
			. '<p><strong>Restituzione dei prodotti.</strong> Devi rispedire i prodotti a ' . $return . ' senza indebito ritardo e comunque entro 14 giorni dalla comunicazione del recesso. '
			. ( 'seller' === $t['return_cost'] ? 'I costi della restituzione sono a nostro carico.' : 'I costi diretti della restituzione sono a tuo carico.' )
			. ' Rispondi solo della diminuzione di valore dei prodotti dovuta a una manipolazione diversa da quella necessaria per verificarne natura, caratteristiche e funzionamento.</p>'
			. '<p><strong>Rimborso.</strong> Ti rimborsiamo tutti i pagamenti ricevuti, comprese le spese di consegna standard, senza indebito ritardo e comunque entro 14 giorni dal giorno in cui riceviamo la comunicazione di recesso, con lo stesso mezzo di pagamento che hai usato, salvo diverso accordo e senza costi per te. Possiamo trattenere il rimborso finché non riceviamo i prodotti o finché non ci dimostri di averli rispediti, se questo avviene prima.</p>'
			. '<p><strong>Esclusioni.</strong> Il recesso non si applica, tra l\'altro, ai prodotti confezionati su misura o personalizzati, ai prodotti che rischiano di deteriorarsi o scadere rapidamente e ai prodotti sigillati che non si prestano a essere restituiti per motivi igienici o di protezione della salute, se sono stati aperti dopo la consegna (art. 59 del Codice del Consumo).</p>' );

		$sec['sales-warranty'] = array( 'Garanzia legale di conformità', '<p>Come consumatore hai diritto alla garanzia legale di conformità prevista dagli artt. 128 e seguenti del Codice del Consumo: rispondiamo dei difetti di conformità che si manifestano entro <strong>2 anni dalla consegna</strong>. In caso di difetto puoi chiedere la riparazione o la sostituzione del prodotto senza spese e, nei casi previsti dalla legge, una riduzione del prezzo o la risoluzione del contratto. Per far valere la garanzia scrivi a ' . $email . ' indicando il numero d\'ordine e il difetto riscontrato. L\'eventuale garanzia commerciale del produttore si aggiunge alla garanzia legale e non la sostituisce.</p>' );

		$adr = trim( $t['adr'] )
			? ' Per risolvere le controversie in via extragiudiziale aderiamo a: ' . PCK_Policies::dot( esc_html( $t['adr'] ) )
			: ' Resta ferma la possibilità di rivolgerti a un organismo di risoluzione alternativa delle controversie (ADR) riconosciuto.';
		$sec['sales-claims'] = array( 'Assistenza e reclami', '<p>Per assistenza o reclami scrivi a ' . $email . '. Ti risponderemo il prima possibile.' . $adr . '</p>' );

		$sec['sales-privacy'] = array( 'Dati personali', '<p>I dati che ci fornisci con l\'ordine sono trattati come spiegato nella ' . self::policy_links() . '.</p>' );

		$sec['sales-law'] = array( 'Legge applicabile e foro', '<p>Il contratto è regolato dalla legge italiana, fatte salve le norme più favorevoli del Paese in cui risiede abitualmente il consumatore. ' . self::forum( $s ) . '</p>' );

		$sec['sales-changes'] = array( 'Modifiche', '<p>Possiamo aggiornare queste condizioni. Al tuo ordine si applicano quelle in vigore al momento dell\'acquisto, che trovi nell\'email di conferma.</p>' );

		$sec['sales-form'] = array( 'Modulo tipo di recesso', '<p><em>(Allegato I, parte B, del Codice del Consumo. Compilalo e invialo solo se vuoi recedere dal contratto.)</em></p>'
			. '<blockquote><p>Destinatario: ' . PCK_Policies::owner_name( $s ) . ', ' . PCK_Policies::v( $o['address'], 'indirizzo' ) . ', ' . esc_html( $o['email'] ) . '</p>'
			. '<p>Con la presente io/noi (*) notifico/notifichiamo (*) il recesso dal mio/nostro (*) contratto di vendita dei seguenti beni/servizi (*):</p>'
			. '<p>Ordinato il (*) / ricevuto il (*):</p><p>Nome del/dei consumatore/i:</p><p>Indirizzo del/dei consumatore/i:</p>'
			. '<p>Firma del/dei consumatore/i (solo se il presente modulo è notificato in versione cartacea):</p><p>Data:</p>'
			. '<p>(*) Cancellare la dicitura inutile.</p></blockquote>' );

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
