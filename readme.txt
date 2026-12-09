=== Privacy Consent Kit ===
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 0.4.1
License: GPLv2 or later

Genera privacy policy, cookie policy e banner dei cookie dai servizi realmente usati dal sito.

== Uso ==
1. Impostazioni → Privacy e cookie → Titolare: dati del titolare, hosting, conservazione.
2. Servizi: "Scansiona il sito", poi "Aggiorna servizi e policy" per aggiungere ciò che ha trovato.
3. Pagine e stato: "Crea le pagine mancanti". Riusa la pagina privacy di WordPress se contiene ancora il testo di esempio.
4. Nel footer: link alle due policy e, se il banner è attivo, [pck_cookie_preferences].

== Shortcode ==
[pck_privacy_policy]  [pck_cookie_policy]  [pck_terms]  [pck_cookie_preferences testo="Preferenze cookie"]  [pck_consent_id]
Tutti accettano lang="it" o lang="en", che ha la precedenza sulla lingua della pagina.

== Lingue ==
Policy, termini e banner escono in inglese nelle pagine in inglese e in italiano in tutte le altre.
La lingua viene da WPML o Polylang; senza plugin multilingua, dalla lingua di WordPress.
Nelle traduzioni delle pagine (es. /en/privacy-policy/) basta lo stesso shortcode: i link puntano alle pagine
nella stessa lingua. Titolo e testo del banner in inglese si personalizzano nella scheda Banner.
Restano come sono scritti i dati inseriti a mano nel pannello (indirizzo, destinatari aggiuntivi, consegna, pagamenti…).
Le traduzioni stanno in includes/lang/en.php (testo italiano => testo inglese) e, per i servizi, nella chiave 'en'
del catalogo; i servizi aggiunti con pck_services possono avere la stessa chiave.

== Come funziona il banner ==
Compare solo se almeno un servizio spuntato richiede consenso (statistiche, marketing, contenuti incorporati).
Imposta Google Consent Mode v2 a "negato" e blocca in automatico script e iframe dei servizi spuntati
(type="text/plain" data-category / data-src), sbloccandoli dopo il consenso. YouTube passa a youtube-nocookie.com.
Per uno script personalizzato: <script type="text/plain" data-category="analytics">…</script>.
Per confrontare una pagina senza blocco (solo amministratori): ?pck_off=1

== Filtri ==
pck_services, pck_purposes, pck_privacy_html, pck_cookie_html, pck_banner_config, pck_block_rules, pck_skip_script, pck_autoblock

== Scansione ==
Controlla i plugin attivi e fino a 20 pagine (home, pagine, ultimi articoli e prodotti). Mostra i servizi nuovi con le pagine in cui li ha trovati
e quelli spuntati ma non più trovati. "Aggiorna servizi e policy" li applica, aggiorna la data delle policy, crea le pagine mancanti e,
se cambiano i servizi soggetti a consenso, ripresenta il banner. Una volta a settimana la scansione gira da sola (WP-Cron):
se trova servizi nuovi mostra un avviso in bacheca e manda un'email all'amministratore (filtro pck_scan_email per disattivarla).

== Registro dei consensi ==
Ogni scelta del banner viene salvata (codice anonimo, scelte, versione, data, IP troncato, browser) tramite
/wp-json/pck/v1/consent. Scheda Consensi: statistiche, ricerca per codice, esportazione CSV. Conservazione
configurabile (24 mesi di default), pulizia giornaliera.

== Termini ==
Scheda Termini: Note legali (siti vetrina) o Condizioni generali di vendita (e-commerce B2C) con recesso,
funzione di recesso online (art. 54-bis Codice del Consumo, dal 19/06/2026), garanzia legale e modulo tipo.
Nessun link alla piattaforma ODR (chiusa il 20/07/2025). Ogni sezione si può sostituire con il filtro pck_terms_sections.

== Aggiornamenti ==
Da release GitHub del repository indicato in "Update URI". Ogni tag v* crea la release con lo zip
(.github/workflows/release.yml). Repository privato: define( 'PCK_GITHUB_TOKEN', '…' ) in wp-config.php.

== Changelog ==
= 0.4.1 =
Correzione: "Controlla di nuovo" (Bacheca → Aggiornamenti) svuota la cache della release GitHub prima del controllo
di WordPress, quindi una nuova versione compare al primo clic e non dopo 6 ore o un secondo clic.
= 0.4.0 =
Versione inglese di privacy policy, cookie policy, note legali, condizioni di vendita e banner, scelta dalla lingua
della pagina (WPML, Polylang o lingua di WordPress) o dall'attributo lang degli shortcode. Link alle policy nella lingua
della pagina. Titolo e testo del banner in inglese nelle impostazioni. Il testo italiano non cambia.
= 0.3.3 =
Correzione: il filtro pck_services vale a ogni chiamata e non solo alla prima. I servizi aggiunti da un tema
o da un altro plugin restano nel catalogo, si possono spuntare e compaiono nelle policy.
= 0.3.2 =
Google Analytics: blocca fino al consenso anche il Google tag con ID GT- (gtag/js?id=GT-… e gtag("config", "GT-…")),
come quello caricato da Google Site Kit. La scansione segnala Google Analytics quando Site Kit è attivo con il modulo Analytics.
= 0.3.1 =
Correzioni: niente doppio punto quando un valore finisce già con un punto (es. "S.r.l.s."); i commenti risultano attivi
solo se un tipo di contenuto pubblico li supporta e il tema non li chiude con comments_open; "Sede legale:" nelle policy
e nei termini, senza ripetere un "Sede…" scritto all'inizio del campo.
= 0.3.0 =
Registro dei consensi, Termini e condizioni / Note legali, aggiornamenti automatici da GitHub.
= 0.2.0 =
Scansione di più pagine, pulsante "Aggiorna servizi e policy", controllo settimanale con avviso ed email.
= 0.1.0 =
Prima versione: pannello, catalogo di 25 servizi, policy generate, banner con blocco automatico.
