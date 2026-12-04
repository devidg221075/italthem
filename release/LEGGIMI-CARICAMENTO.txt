ITALTHERM - SITO PRONTO DA PUBBLICARE
=====================================

COSA FARE (cPanel, Aruba e hosting simili)
1. Decomprimi questo zip sul tuo computer.
2. Accedi al pannello dell'hosting -> "Gestione file" (oppure FTP, es. FileZilla).
3. Apri la cartella pubblica del dominio ital-therm.it: di solito si chiama
   public_html (su Aruba/altri può chiamarsi "www" o "htdocs").
4. Se ci sono i file del vecchio sito, fai prima una copia di sicurezza (scarica tutto o rinomina la cartella).
5. Carica DENTRO quella cartella tutto il contenuto decompresso:
   le cartelle en, it, assets e i file index.html, 404.html, contact.php, contact-lib.php,
   robots.txt, sitemap*.xml e il file nascosto .htaccess.
   ATTENZIONE: carica il CONTENUTO, non la cartella che lo contiene. Il file index.html
   deve trovarsi direttamente in public_html.
   In Gestione file di cPanel: Impostazioni -> spunta "Mostra file nascosti", altrimenti
   .htaccess non si vede e non viene copiato.
6. Nel pannello imposta PHP 8.1 o superiore per il dominio (cPanel: "Seleziona versione PHP").
7. Crea la casella info@ital-therm.it se non esiste e attiva SPF e DKIM
   (cPanel: Email -> Deliverability / "Consegna posta").

PROVE DOPO IL CARICAMENTO
- Aprendo ital-therm.it si deve vedere subito il sito in inglese (indirizzo /en/).
- Il cambio lingua IT | EN in alto a destra deve funzionare.
- Compila il modulo in /en/contact/ e in /it/contatti/: il messaggio deve arrivare a info@ital-therm.it
  (controlla anche la posta indesiderata).
- Apri ital-therm.it/contact-lib.php: deve dare errore 403 "Forbidden".
- Apri una scheda prodotto e scarica il PDF.

SE QUALCOSA NON VA
- Pagine che danno errore 404 o nessun reindirizzamento: .htaccess non è stato caricato.
- Email che non arrivano: controlla spam, SPF/DKIM e che l'hosting permetta la funzione mail();
  in alternativa si può configurare l'invio via SMTP.
- Istruzioni tecniche complete: docs/DEPLOY.md nel repository.

COSA CONTIENE
en/  pagine in inglese (lingua predefinita)      it/  pagine in italiano
assets/  immagini, stili, script e PDF delle schede      contact.php + contact-lib.php  modulo contatti
.htaccess  reindirizzamenti, sicurezza e cache      sitemap*.xml, robots.txt  per i motori di ricerca
