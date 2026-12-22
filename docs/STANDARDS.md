# Regole per tutti i siti (design, SEO, navigabilità, privacy/GDPR)

Valgono per ital-therm.it e per ogni sito creato in seguito. Vanno controllate prima di ogni consegna.
Non sono consulenza legale: le informative vanno validate dal titolare / da un consulente privacy.

## 1. Privacy, cookie e GDPR (Regolamento UE 2016/679, D.Lgs. 196/2003, Linee guida cookie del Garante, 10/06/2021)
1. **Per default solo cookie tecnici** (funzionamento, scelte dell'utente): non richiedono consenso, bastano informativa e avviso. Niente analytics, pixel, font o script di terze parti caricati all'apertura della pagina.
2. **Se serve qualcosa di non tecnico** (analytics con identificatori, marketing, social, video/mappe che impostano cookie): banner con pulsanti **«Accetta» e «Rifiuta» di pari evidenza**, scelta per categoria, nulla caricato prima del consenso, «X» = rifiuto, pulsante per **riaprire le preferenze** (link nel footer), consenso registrato e **riproposto dopo 6 mesi** (rifiuto: non prima di 6 mesi), revoca facile quanto il consenso. Vietati scroll/navigazione come consenso e caselle pre-spuntate.
3. **Contenuti di terze parti (mappe, video, social)**: caricati solo dopo un clic (click-to-load), con avviso di cosa succede.
4. **Statistiche**: preferire contatori senza cookie e senza dati personali (niente IP salvato, niente identificatori). Se si usa Google Analytics o simili: consenso obbligatorio, IP anonimizzato, trasferimento extra-UE dichiarato. Attivare un contatore ⇒ aggiornare prima informativa e cookie policy. Modello usato: totali anonimi per tutti (contatori giornalieri, niente IP né codici) e percorso della singola visita solo dopo «Accetta»; «Preferenze cookie» nel footer, la revoca cancella i dati, conservazione dichiarata. Testi legali e contatore si accendono insieme.
5. **Informativa privacy (art. 13)**: titolare e contatti, finalità, **base giuridica** per ogni finalità, tempi di conservazione, destinatari/responsabili (hosting, posta), eventuali trasferimenti extra-UE, **diritti** (accesso, rettifica, cancellazione, limitazione, portabilità, opposizione), **reclamo al Garante** (garanteprivacy.it), se il conferimento è obbligatorio. In italiano e nelle altre lingue del sito, raggiungibile da ogni pagina (footer) e dal punto di raccolta dati.
6. **Cookie policy**: elenco completo (nome, finalità, durata, prima/terza parte), cosa non si usa, come cancellarli. Linkata dal banner e dal footer.
7. **Moduli**: solo i dati necessari (minimizzazione), link all'informativa accanto al pulsante, nessun dato salvato oltre il necessario; casella di consenso solo se la base giuridica è il consenso (per rispondere a una richiesta basta l'art. 6.1.b/f); anti-spam senza servizi esterni (honeypot, limite per IP) o con informativa. Marketing/newsletter: consenso separato, non pre-spuntato. Per i siti dei clienti: casella obbligatoria non preselezionata con richiesta esplicita, controllo anche lato server, accettazione con data nell’email e nell’archivio. Chi riceve copie nascoste va citato nell’informativa e nominato responsabile.
8. **Dati nel back office**: password hashate, accessi limitati per ruolo, richieste archiviate con scadenza (cancellazione dopo il periodo dichiarato in informativa), backup protetti, nessuna credenziale nel codice.
9. **Sicurezza**: HTTPS ovunque, HSTS dove possibile, intestazioni di sicurezza, nessun file di configurazione raggiungibile dal web.
10. **Obblighi di legge Italia** in pagina: ragione sociale, sede, P.IVA, REA/CCIAA, contatti (D.Lgs. 70/2003 art. 7); cookie/privacy nel footer; dichiarazione di accessibilità se soggetti a obbligo.

## 2. SEO
- Un solo `<h1>` per pagina, titoli gerarchici; `<title>` 50-60 caratteri e meta description 120-160, unici.
- `canonical`, `hreflang` reciproci per le lingue, sitemap per lingua + `sitemap.xml`, `robots.txt`; siti di prova con `noindex` e `Disallow: /`.
- URL leggibili, redirect 301 per ogni URL cambiato, pagina 404 utile, nessuna catena di redirect.
- Dati strutturati JSON-LD (Organization, BreadcrumbList, Product dove serve), Open Graph/Twitter card.
- Immagini: `alt`, dimensioni dichiarate, WebP responsive, lazy-loading sotto la piega; Core Web Vitals (LCP < 2,5 s, CLS < 0,1, INP < 200 ms), CSS/JS minimi, font locali.

## 3. Design e navigabilità
- Solo il logo ufficiale; palette e tipografia coerenti; layout mobile-first, nessuno scroll orizzontale.
- **Favicon su ogni pagina, anche nel back office**: `/favicon.ico` (16/32/48) + `favicon.svg` + `apple-touch-icon`.
- Schede del browser: «Nome pagina · Sito»; nel back office «Back office · Pagina · Sito».
- Menu chiaro con voce attiva, breadcrumb, ricerca, link a privacy e cookie sempre nel footer, selettore lingua, pagina predefinita nella lingua principale.

## 4. Accessibilità (WCAG 2.1 AA)
- Contrasto ≥ 4,5:1, focus visibile, uso completo da tastiera, link «salta al contenuto», etichette dei campi, `aria-*` corretti, `prefers-reduced-motion` rispettato, testi alternativi.

## 5. Responsabilità e consegna
- Nessun numero o affermazione inventati; le affermazioni di legge/brevetti/certificazioni vanno confermate dal titolare.
- Errori e anomalie trovati: corretti, comunicati con elenco e registrati in `docs/CHANGES.md`.
- Moduli: ogni modulo o pulsante di richiesta in una pagina prodotto o servizio deve riportare quel prodotto o servizio, anche nell'email; la conferma automatica non ripete il testo inserito. Email con la grafica del sito, versione in solo testo, logo incorporato (nessuna risorsa esterna) e collegamenti mai presi dall'indirizzo della richiesta.
- Prima della consegna: test automatici, controllo link, controllo cookie/richieste esterne all'apertura pagina, verifica mobile, pacchetto zip provato da installazione pulita.
- Sito definitivo indicizzabile, copie di prova sempre nascoste ai motori di ricerca.
