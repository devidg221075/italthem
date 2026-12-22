# Back office ITALTHERM — guida

Pannello di gestione dei contenuti del sito (italiano + inglese), basato su database MySQL/MariaDB.
Il sito pubblico resta **statico** (veloce): il pulsante **«Pubblica»** rigenera tutte le pagine dal database.

## Installazione su cPanel (una sola volta)

1. **Carica** nella cartella pubblica (`public_html`) tutto il contenuto dello zip, comprese le cartelle `_app` e `admin` e il file nascosto `.htaccess`.
2. In cPanel → **Database MySQL**: crea un database (es. `utente_italtherm`), crea un utente con password forte e **aggiungi l'utente al database con «Tutti i privilegi»**. Annota nome database, utente, password (cPanel aggiunge il prefisso dell'account ai nomi).
3. In **Seleziona versione PHP** scegli PHP 8.0 o superiore (8.1, 8.2, 8.3, 8.4 vanno bene) e verifica che siano attive le estensioni `pdo_mysql`, `gd`, `zip`, `mbstring`.
4. Apri `https://ital-therm.it/admin/install/`. Il wizard chiede:
   - **codice di installazione**: è scritto nel file `_app/install-code.txt` (cPanel → Gestione file);
   - **credenziali del database** (con prova di connessione);
   - **primo amministratore** (email + password, minimo 10 caratteri con lettere e numeri).
   Il wizard crea le tabelle, importa tutti i contenuti attuali (11 prodotti, 4 servizi, pagine, testi IT/EN) e scrive `_app/config.php` (permessi 0640). Le credenziali del database stanno **solo** in quel file, mai nel codice né su GitHub.
5. Accedi a `https://ital-therm.it/admin/` e premi **Pubblica**.

Dopo l'installazione il wizard si blocca da solo e il file con il codice viene cancellato.

## Un'unica cartella, qualsiasi dominio o sottodominio

Tutto vive nella cartella del sito (sito pubblico + `_app` + `admin`): per spostarlo basta caricare lo zip nella cartella del dominio o sottodominio che vuoi, aprire `/admin/install/` e inserire nome database, utente e password. Nessun dominio è scritto nei file: l'indirizzo viene rilevato dal wizard, che alla fine **pubblica da solo** il sito con l'indirizzo giusto. Per spostare il sito su un altro dominio/sottodominio: copia la cartella (e il database, o rifai il wizard con un database vuoto) e premi **Pubblica**.

In **Impostazioni** (solo amministratori): indirizzo pubblico (vuoto = automatico), «sito di prova» (nascosto ai motori di ricerca, attivo di default sugli indirizzi diversi da ital-therm.it), destinatario, copia nascosta e mittente del modulo contatti. Durante i test metti **il tuo** indirizzo come destinatario, così le prove non arrivano al cliente. La casella «Invia al cliente un’email di conferma» attiva o disattiva la risposta automatica a chi compila un modulo.

## Cosa si può modificare

- **Catalogo**: per ogni prodotto testi IT/EN, foto (carica, riordina, didascalie), PDF, **tabelle dati modificabili** (righe/colonne), prodotti correlati, SEO, stato (Bozza / Da verificare / Pronta).
- **Pagine**: tutte (Home, Azienda, Prodotti, Contatti, Privacy, Cookie), con sezioni e blocchi; **nuove pagine** e **nuovi blocchi** (testo, titolo, elenco, immagine, tabella, pulsante, citazione), riordinabili.
- **Servizi**, **menu/footer/dati azienda**, **stringhe dell'interfaccia**, **testi legali**, **selezioni in evidenza**.
- **Traduzioni**: quadro delle voci IT/EN, con «EN da rivedere».
- **Foto e video**: libreria media (conversione automatica in WebP a più misure).
- **Richieste** dal modulo contatti archiviate nel database (con esportazione CSV), **Statistiche** di visita (totali anonimi per tutti, percorso della singola visita solo con consenso), **Reindirizzamenti**.
- **Cronologia**: ogni modifica registra utente, data e ora; si può ripristinare una versione precedente.
- **Utenti**: ruoli Amministratore (tutto) e Redattore (contenuti, non utenti/strumenti).

Layout e grafica (CSS, struttura delle pagine) si modificano solo tramite Claude/sviluppatore, non dal pannello.

## Modifiche via Claude (sincronizzazione)

Menu **Strumenti**: *Esporta* scarica uno zip con i JSON di `content/` (stesso formato del repository); *Importa* carica uno zip modificato (anche da Claude) e lo applica al database come bozza, registrando l'utente nella cronologia. Dopo l'importazione premere **Pubblica**.

## Backup e ripristino

Backup periodico: cPanel → **Backup** (database) oppure phpMyAdmin → Esporta. I contenuti sono ricostruibili anche da *Strumenti → Esporta*.

## Sicurezza

Sessioni con CSRF, blocco dopo 6 tentativi errati in 15 minuti, password con hash, cartella `_app` non raggiungibile via web, upload filtrati per tipo. Il contatore visite non usa cookie né IP.
