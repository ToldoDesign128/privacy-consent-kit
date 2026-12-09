# Privacy Consent Kit – istruzioni per Claude

Plugin WordPress che genera privacy policy, cookie policy, note legali / condizioni di vendita e il banner dei cookie a partire dai servizi davvero usati dal sito. Lo uso sui siti dei miei clienti. Rispondi sempre in italiano.

## Struttura
- `privacy-consent-kit.php`: intestazione del plugin (Version, Update URI), costanti, caricamento delle classi e hook di attivazione/disattivazione.
- `includes/class-pck-i18n.php`: lingua dei testi generati (italiano o inglese) da WPML / Polylang / `determine_locale()` o dall'attributo `lang` degli shortcode; `t()`, date e durate in inglese.
- `includes/lang/en.php`: dizionario **testo italiano => testo inglese** di policy, termini e banner.
- `includes/class-pck-services.php`: **catalogo dei servizi** (categoria, fornitore, paese, trasferimento, cookie con durata, finalità, pattern di blocco, varianti inglesi in `en`). È la parte che si aggiorna più spesso.
- `includes/class-pck-settings.php`: opzione `pck_settings`, valori predefiniti, salvataggio, data delle policy (`updated`, `terms_updated`) e `policy_version`. Quando cambiano i servizi soggetti a consenso, `policy_version` cambia e il banner viene ripresentato.
- `includes/class-pck-policies.php`: shortcode `[pck_privacy_policy]`, `[pck_cookie_policy]`, `[pck_cookie_preferences]`, `[pck_consent_id]` e creazione delle pagine.
- `includes/class-pck-terms.php`: `[pck_terms]`, con note legali o condizioni generali di vendita B2C.
- `includes/class-pck-banner.php`: stampa `PC_CONFIG` e il banner in `<head>`; il blocco automatico riscrive script e iframe con un output buffer.
- `includes/class-pck-scanner.php`: scansione di plugin attivi e pagine; controllo settimanale con WP-Cron (avviso ed email).
- `includes/class-pck-consent-log.php`: registro dei consensi (tabella `wp_pck_consents`, endpoint REST `pck/v1/consent`, CSV, pulizia giornaliera).
- `includes/class-pck-updater.php`: aggiornamenti dalle release GitHub tramite il filtro `update_plugins_github.com`.
- `includes/class-pck-admin.php`: pannello in Impostazioni → Privacy e cookie (schede Titolare, Servizi, Banner, Termini, Consensi, Pagine e stato).
- `assets/consent-banner.js`: banner (Consent Mode v2, X = rifiuto, consenso valido 6 mesi).
- `.github/workflows/release.yml`: a ogni tag `v*` crea la release con lo zip.

## Regole
1. **`assets/consent-banner.js` non si riscrive.** È testato e rispetta le Linee guida del Garante del 10/06/2021. Cambialo solo se te lo chiedo, con una modifica minima, e poi rifai i test del banner.
2. **Non inventare dati giuridici o tecnici.** Durate dei cookie, fornitori, sedi e basi giuridiche vanno verificati sul web, nelle informative dei fornitori. Se non sei sicuro, scrivi "variabile, vedi informativa del fornitore" e linka la policy.
3. **Normativa:** prima di toccare testi legali controlla nel Project "Privacy e Cookie Solution" i documenti `normativa/novita.md` e `modelli/clausole-approvate.md`. Se esiste una clausola approvata per una sezione, usala così com'è, anche con il filtro `pck_terms_sections`. Le novità che trovi vanno annotate in `normativa/novita.md`.
4. **Dati mancanti:** non inventare mai i dati del titolare. Usa il segnaposto `[[DA COMPLETARE: …]]` (funzione `PCK_Policies::v()`).
5. **Testi:** italiano chiaro, frasi brevi, niente clausole generiche su servizi che il sito non usa.
6. **Codice WordPress:** prefisso `pck_` / `PCK_`; escape di tutto l'output (`esc_html`, `esc_attr`, `esc_url`); sanitize di tutto l'input; nonce `pck_action` e `current_user_can( 'manage_options' )` su ogni azione del pannello. Compatibilità con PHP 7.4 e WordPress 6.2.
7. **Niente dipendenze esterne** (Composer, npm) nel plugin distribuito.
8. **Due lingue.** Ogni frase generata passa da `PCK_I18n::t()` (o `self::t()`) e ha la sua traduzione in `includes/lang/en.php`, con la frase italiana come chiave, identica carattere per carattere. Se cambi una frase italiana, cambia anche la chiave; se ne aggiungi una, aggiungi la traduzione. Le parti variabili vanno con `sprintf()` e `%s` / `%d`, non concatenate dentro la frase. Il testo italiano generato non deve cambiare per effetto del codice delle lingue.

## Aggiungere un servizio al catalogo
1. Aggiungi la voce in `PCK_Services::all()`, con categoria, fornitore, paese, `transfer` (dpf / scc), `policy_url`, finalità, cookie con durata verificata, `purge` (i nomi da cancellare alla revoca) e `block` (pattern di blocco, solo se non è "necessary"). Aggiungi la chiave `en` con `label`, `purpose` e `privacy` in inglese (e `policy_url` se l'informativa ha una versione inglese diversa). Paese e durate si traducono con il dizionario: se usi un paese o una durata nuova che non segue lo schema "numero + unità", aggiungila a `includes/lang/en.php`.
2. Se il servizio si riconosce in modo diverso dalle regole di blocco, aggiungi un segnale in `PCK_Scanner::signals()`; se è un plugin, aggiungilo alla mappa dei plugin in `PCK_Scanner::run()`.
3. Se attiva una finalità nuova, aggiungi la riga in `PCK_Policies::purposes()`.

## Versioni e rilascio
- La versione va aggiornata in **tre punti**: `Version:` e `PCK_VERSION` in `privacy-consent-kit.php`, `Stable tag:` in `readme.txt`. Aggiungi anche la voce al Changelog del readme.
- Numerazione: correzioni 0.3.x, funzioni nuove 0.x.0.
- Rilascio: commit → push → tag `vX.Y.Z` → push del tag. Il workflow controlla che la versione coincida con il tag e pubblica la release; i siti la vedono entro 6 ore.
- **Chiedimi conferma prima di ogni push, tag o release.** Non riscrivere la storia di git (`push --force`, `reset --hard` su commit già pushati).

## Controlli prima di ogni commit
- Sintassi di tutti i file PHP, con due versioni (Git Bash):
  - PHP 8.2 (`php` nel PATH): `for f in *.php includes/*.php; do php -l "$f"; done`
  - PHP 7.4, la minima supportata: `for f in *.php includes/*.php; do "$LOCALAPPDATA/Programs/php74/php.exe" -l "$f"; done`. Serve perché `php -l` con PHP 8 non segnala la sintassi che esiste solo da PHP 8 (`match`, `?->`, argomenti con nome, union types). La 7.4 non è nel PATH apposta, così `php` resta la 8.2; se manca, estrai `php-7.4.33-nts-Win32-vc15-x64.zip` da https://windows.php.net/downloads/releases/archives/ in quella cartella.
- Se Docker è disponibile, prova il plugin su WordPress con `npx @wordpress/env start` (configurazione in `.wp-env.json`, sito su http://localhost:8888, utente `admin` / `password`). Da verificare a seconda di cosa cambi:
  - **banner:** prima del consenso gli script dei servizi spuntati sono `type="text/plain"`; "Rifiuta" li lascia bloccati; "Accetta" li esegue; il JSON-LD non viene toccato;
  - **scansione:** "Scansiona il sito" trova i servizi di una pagina di prova; "Aggiorna servizi e policy" aggiorna data e versione del consenso;
  - **registro:** una scelta dal banner compare nella scheda Consensi e nel CSV;
  - **policy:** le pagine si generano senza errori PHP (`wp-content/debug.log`);
  - **lingue:** con `lang="en"` nessuna parola italiana nelle policy e nel banner, a parte il nome del Garante e i dati scritti a mano nel pannello; con `lang="it"` l'HTML è identico alla versione precedente.

## Prossimi passi in programma
- Funzione "recedi dal contratto qui" integrata in WooCommerce (art. 54-bis del Codice del Consumo, dal 19/06/2026): modulo guidato, pulsante "Conferma recesso", ricevuta via email con data e ora.
- Altre lingue oltre a italiano e inglese: oggi ricadono sull'italiano.
