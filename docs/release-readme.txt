ITALTHERM - SITO E BACK OFFICE, PACCHETTO COMPLETO
==================================================

Questo zip contiene TUTTO: sito in inglese e italiano, foto, PDF, moduli di contatto e back office.
Va caricato nella cartella pubblica del dominio o del sottodominio (es. public_html oppure la cartella
del sottodominio). Carica il CONTENUTO dello zip: index.html deve stare direttamente in quella cartella.

In Gestione file di cPanel: Impostazioni -> spunta "Mostra file nascosti", altrimenti il file .htaccess
non si vede.

A) IL BACK OFFICE È GIÀ INSTALLATO (aggiornamento)
1. Fai una copia di sicurezza della cartella attuale, compreso _app/config.php.
2. Carica lo zip nella cartella ed estrailo SOPRA i file esistenti, sovrascrivendo.
   Non cancellare prima la cartella: _app/config.php contiene l'accesso al database e NON è nello zip.
3. Entra in /admin/ e premi PUBBLICA. È necessario: finché non lo premi, le pagine mostrano i testi
   dello zip e non le modifiche fatte da te nel back office (che restano comunque nel database).
4. Cancella _app/install-code.txt: serve solo alla prima installazione.

B) PRIMA INSTALLAZIONE (sito definitivo su ital-therm.it)
Oggi su ital-therm.it c'è il vecchio sito WordPress: verrà sostituito.
1. Fai una copia completa della cartella del vecchio sito E del suo database (cPanel -> Backup).
   Poi sposta i vecchi file fuori dalla cartella pubblica, compreso il vecchio .htaccess.
   Non toccare le caselle email del dominio.
2. Crea in cPanel un database MySQL NUOVO con il suo utente (tutti i privilegi).
   Non usare il database del vecchio sito né quello del sito di prova.
3. Imposta PHP 8.0 o superiore (va bene 8.3) e verifica che il certificato HTTPS sia attivo.
4. Carica lo zip nella cartella ed estrailo.
5. Apri https://ital-therm.it/admin/install/ e segui i passaggi. Il codice è in _app/install-code.txt.
   - "Sito di prova: nascondi ai motori di ricerca" deve essere SENZA spunta sul sito definitivo
     (su ital-therm.it è già così).
   - Email che riceve le richieste: quella del cliente. Copia nascosta: la tua.
   - Statistiche di visita: già attive, con avviso Accetta / Rifiuta e informativa aggiornata.
   Alla fine il sito viene pubblicato da solo.
6. Cancella la cartella admin/install e lo zip che hai caricato.

EMAIL DEI MODULI
- Il mittente deve essere una casella esistente del dominio, con SPF e DKIM attivi
  (cPanel: Email -> Deliverability / "Consegna posta").
- Destinatario, copia nascosta e mittente si cambiano in Impostazioni; valgono subito, senza Pubblica.
- Se le caselle di ital-therm.it stanno su un altro servizio di posta, in cPanel -> Email Routing
  scegli "Remote Mail Exchanger", altrimenti le richieste restano sul server del sito.

GOOGLE
- Aggiungi ital-therm.it a Google Search Console e invia https://ital-therm.it/sitemap.xml
- Il sito di prova italtherm.keyidea.it deve restare con la spunta "Sito di prova" oppure va eliminato.

PROVE DOPO IL CARICAMENTO
- L'indirizzo principale apre subito il sito in inglese (/en/); il cambio lingua IT | EN funziona.
- Il modulo in /en/contact/ e in /it/contatti/ arriva al destinatario impostato (guarda anche lo spam).
- /contact-lib.php deve dare errore 403 "Forbidden".
- Da una scheda prodotto si scarica il PDF.
- /robots.txt contiene "Allow: /" (non "Disallow: /").
- In fondo alla pagina c'è "Preferenze cookie" e all'apertura compare l'avviso Accetta / Rifiuta.

SE QUALCOSA NON VA
- Pagine con errore 404 o nessun reindirizzamento: .htaccess non è stato caricato.
- Vedi ancora la versione vecchia: premi PUBBLICA e apri il sito in una finestra privata.
- Guida completa al back office: GUIDA-BACKOFFICE.md.
