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

B) PRIMA INSTALLAZIONE
1. Se ci sono i file di un vecchio sito, fanne una copia e toglili dalla cartella.
2. Crea in cPanel un database MySQL con il suo utente (tutti i privilegi).
3. Imposta PHP 8.0 o superiore (va bene 8.3).
4. Carica ed estrai lo zip nella cartella.
5. Apri /admin/install/ e segui i passaggi. Il codice richiesto è nel file _app/install-code.txt.
6. Entra in /admin/ e premi PUBBLICA.

EMAIL DEI MODULI
- Il mittente deve essere una casella esistente del dominio, con SPF e DKIM attivi
  (cPanel: Email -> Deliverability / "Consegna posta").
- Destinatario e mittente si impostano nel back office.

PROVE DOPO IL CARICAMENTO
- L'indirizzo principale apre subito il sito in inglese (/en/); il cambio lingua IT | EN funziona.
- Il modulo in /en/contact/ e in /it/contatti/ arriva al destinatario impostato (guarda anche lo spam).
- /contact-lib.php deve dare errore 403 "Forbidden".
- Da una scheda prodotto si scarica il PDF.

SE QUALCOSA NON VA
- Pagine con errore 404 o nessun reindirizzamento: .htaccess non è stato caricato.
- Vedi ancora la versione vecchia: premi PUBBLICA e apri il sito in una finestra privata.
- Guida completa al back office: GUIDA-BACKOFFICE.md.
