# Registro delle modifiche

## 1.5.0
- **Eventi da altri plugin LU3G**: nuova funzione `window.lu3gCT.track( spec )` (Promise). Stesse regole dei form:
  schema `lu3g`, isolamento, `test_mode`, email e telefono normalizzati e cifrati (SHA-256) solo con `ad_user_data`
  concesso e conversioni avanzate attive; mai in chiaro nel dataLayer, mai salvati. Campi ammessi in più:
  `transaction_id`, `item_id`, `item_name`, `quantity`, e nello stesso evento `ecommerce` (GA4) e chiavi `lu3g_*`.
  Evento `lu3g_ct_ready` sul documento quando l'API è pronta. Compare anche nella sessione di verifica.
- **Prenotazioni pagate (LU3G Booking 0.10.14)**: con LU3G Booking attivo il container contiene l'evento `purchase`
  (`source` = `lu3g_booking`): tag GA4 "prenotazione pagata" con `transaction_id`, valore e valuta (senza dati
  personali), conversione Google Ads sulla chiave `booking` (etichetta da inserire nella scheda GTM) con le conversioni
  avanzate, `Purchase` di Meta se c'è il pixel. Le prove e i pagamenti con le chiavi di test di Stripe arrivano con
  `test_mode: true` e gli attivatori di produzione li escludono.
- Dopo l'aggiornamento: inserisci l'etichetta Ads della chiave `booking`, rigenera il container e importalo in GTM.

## 1.4.0
- **Container nuovo** (scheda GTM), per i siti che non hanno ancora GTM: il plugin genera da zero un container
  completo con gli ID inseriti, da importare in un container appena creato. Non si parte più dal container di un altro
  cliente (successo: un container di un altro sito, con il suo banner Iubenda, i suoi ID e un linker verso domini di
  altri clienti, usato come base).
  - Contiene solo ciò per cui c'è l'ID, niente `SOSTITUISCI`: tag Google di GA4 (visite) + eventi moduli e contatti;
    conversioni Google Ads per le chiavi con etichetta; pixel Meta base (solo con il consenso marketing) + Lead e
    Contact; linker conversioni, con i domini collegati se indicati.
  - Iubenda: "già sul sito" (nessun tag nel container, niente doppio banner), "dentro GTM" (modello ufficiale della
    Galleria, tutto negato di serie, eventi in GTM; basta incollare il codice unico di Iubenda) o nessuno.
  - Il download si blocca con un messaggio se manca qualcosa (nessun ID, ID Ads senza etichette, Iubenda in GTM senza
    codice). Riepilogo nel pannello di cosa conterrà il file.
- **Inserisci GTM nel sito** (Impostazioni, spento di serie): il plugin aggiunge il codice di Google Tag Manager con
  l'ID impostato, dopo i banner dei cookie; escluso dal "ritarda JavaScript" di WP Rocket.
- **Consenso dato dopo il caricamento con il CMP sul sito** (es. plugin Iubenda): il tracker mette nel dataLayer
  l'evento `lu3g_consent_update` dopo ogni `gtag('consent', 'update', …)`, incluso nell'attivatore "eventi del CMP".
  Così il pixel Meta parte già nella pagina in cui il visitatore accetta (prima: dalla pagina successiva). Vale anche
  per i file "solo LU3G" e "completo" generati da ora.
- Prove: `tests/fresh.test.php` (34 prove sul container nuovo).

## 1.3.0
- **File completo per GTM** (scheda GTM): carichi l'export del container live e il plugin restituisce tutto il
  container con gli elementi LU3G aggiunti o aggiornati. Si può importare anche con "Sovrascrivi" senza perdere niente.
  Nasce da un caso reale: il file "solo LU3G" importato con "Sovrascrivi" ha cancellato banner Iubenda, Google tag e
  linker del container.
  - Elementi del sito invariati (ID, cartelle, stato di pausa, formattazione); elementi LU3G aggiornati per nome con ID
    e cartella mantenuti; ID nuovi dopo il più alto del container; attivatori e modelli dei tag LU3G riallineati.
  - Elementi LU3G non più generati tolti (attivatori, variabili e modelli solo se nessuno li usa).
  - Niente Linker LU3G se il container ne ha già uno attivo.
  - Facoltativo, attivo di serie: mette in pausa i vecchi tag attivi che partono sugli stessi eventi LU3G e il vecchio
    pixel base Meta quando il file contiene quello LU3G.
  - Controlli: rifiuta il file del plugin al posto dell'export, i container non Web e un container con ID diverso da
    quello impostato nel plugin. Riepilogo nel pannello (aggiunti, aggiornati, già uguali, tolti, messi in pausa).
- **File "solo LU3G"**: avviso in evidenza "importa SEMPRE con Unisci"; nome del file e del container che lo ricordano
  (compare nella schermata di importazione di GTM); istruzioni corrette: "Sovrascrivi in conflitto" invece di
  "Rinomina", che a una nuova importazione duplicava i tag LU3G.
- Correzione delle istruzioni della 1.2.1: "Sovrascrivi" vale solo per i conflitti dentro "Unisci", mai come scelta
  principale con il file solo LU3G.

## 1.2.1
- **File per GTM, pixel Meta**: il tag "LU3G - Meta - Pixel base" era impostato "una volta per pagina". Al caricamento
  il consenso non è ancora confermato (il modello Iubenda lo aggiorna poco dopo), GTM bloccava il tag e lo considerava
  già usato, quindi non lo riprovava all'evento del banner: il pixel non partiva mai e nemmeno Lead / Contact arrivavano
  a Meta. Ora il tag è "una volta per evento", con un controllo nella pagina che lo esegue una sola volta.
  Trovato verificando la Consent Mode su un sito reale. **Dopo l'aggiornamento riscarica il file e reimportalo in GTM**
  (opzione "Sovrascrivi" per i tag LU3G).

## 1.2.0
- **Canali personalizzati** (scheda Canali, prima "Contatti"): oltre a WhatsApp, telefono ed email, regole tue con nome,
  "riconosci dal" (indirizzo del link: domini, domini con percorso o schemi; tipo di file; classe CSS di un pulsante,
  anche senza link), chiave Ads e valore. Pronti da accendere: Indicazioni (Google Maps), Messenger, Telegram, Download
  PDF. Il canale arriva in `contact_type` (es. `maps`, `download`, `prenotazioni`). Mai una ricerca libera nel testo
  dell'indirizzo: dominio e inizio del percorso.
- **Pannello semplificato**: Impostazioni con solo le cose di base (form sì/no, nome evento, conversioni avanzate,
  banner dei cookie); valore, valuta, paese, chiavi, container, test e adapter personalizzato nella sezione "Avanzate".
  La scheda Consenso è unita a Impostazioni. Nella scheda Form e nel widget di Elementor in vista solo "Traccia questo
  form" e il nome evento; il resto dietro "Avanzate" / "Opzioni avanzate" (i valori già salvati restano validi).
- **Valore delle conversioni**: spiegato che per un sito di contatti di solito resta vuoto (si conta il lead; il "una
  per persona" si imposta in Google Ads con Conteggio: Una). Senza valore non partono né valore né valuta.
- **Meta nel file per GTM**: con l'ID del pixel il file contiene "LU3G - Meta - Pixel base" (facoltativo), "Lead" sui form
  e "Contact" sui click, con `eventID` = `event_id`, solo con il consenso `ad_storage`. Il pixel base parte anche
  sull'evento del banner, così se il visitatore accetta dopo il caricamento della pagina il pixel si attiva allora.
- **Linker conversioni** facoltativo nel file ("Il container ha già il Linker conversioni"). Le chiavi dei canali
  personalizzati entrano nella tabella delle etichette Ads.
- Correzione: una riga di canale incompleta non viene più salvata (prima il pannello mostrava l'errore ma la salvava).

## 1.1.0
- **Ponte del consenso** per i CMP che gestiscono Consent Mode dentro GTM (es. Iubenda con `googleConsentMode: "template"`,
  trovato su un sito reale): in questo caso nel dataLayer non c'è nessun comando `gtag('consent', …)` e il plugin
  considerava il consenso sconosciuto, quindi non inviava mai gli identificatori.
  - Nuovo modello GTM "LU3G CT Consent" (`gtm/lu3g-ct-consent.tpl`), incluso nel JSON con il tag "LU3G - Ponte consenso".
    Sugli eventi del CMP (Iubenda: `^iubenda_`, impostabile nella scheda Consenso) legge con `isConsentGranted` i quattro
    segnali e li scrive in `window.lu3gCTConsentGTM`.
  - Si attiva solo dopo un evento del CMP: uno stato "non impostato", che `isConsentGranted` considera concesso, non
    viene mai preso per un consenso.
  - Gli adapter "Consent Mode" e "Iubenda" usano questo stato quando c'è, altrimenti i comandi consent nel dataLayer.
    La diagnostica mostra da dove arriva il consenso.
- Pannello → GTM: download anche del modello del ponte.

## 1.0.0
Prima versione.
- **Form di Elementor Pro** (widget Form classico): evento `lead_submit` (o uno alternativo per form, es.
  `newsletter_signup`) solo dopo l'invio riuscito (`submit_success` di Elementor). Ogni invio è un tentativo con il suo
  `event_id`: un doppio callback dà un solo evento, due invii due eventi, gli invii falliti nessuno.
- **Conversioni avanzate**: email (regole Google, Gmail compreso) e telefono (libphonenumber-js 1.13.15, E.164)
  normalizzati e cifrati SHA-256 nel browser, in `lu3g_user_data`, solo con il consenso `ad_user_data` esplicitamente
  concesso (adapter Consent Mode, Iubenda, personalizzato, nessuno).
- **Click sui contatti**: WhatsApp click-to-chat, `tel:`, `mailto:` in tutto il sito, `contact_click` con tipo, posizione
  e chiave di conversione per canale.
- **Configurazione**: pagina LU3G Tracking (impostazioni globali, form, contatti, consenso) e sezione "Tracciamento LU3G"
  nel widget Form, con precedenza form → globale; validazione dei nomi evento (regole GA4), valori (0, vuoto, virgola),
  valute ISO 4217.
- **GTM**: container da importare generato con gli ID del pannello (GA4, Ads con conversioni avanzate e ID transazione,
  linker, bridge diagnostico) e guida manuale equivalente.
- **Diagnostica**: test locale, sessione di verifica di 30 minuti con riquadro nel sito ed esiti per livello, report JSON
  senza dati personali.
- Atomic Form riconosciuto ma non ancora supportato.
