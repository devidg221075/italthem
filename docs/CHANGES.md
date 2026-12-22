# Correzioni e anomalie trovate

Stato: **bozza**. Elenco aggiornato durante l'estrazione dei contenuti; la scansione completa di tutte le pagine (incluse quelle italiane) si chiude nel Task 2 del piano. Ogni voce dice cosa ho fatto e cosa serve da te.

## Corretti (errore ovvio)

| Pagina | Originale | Corretto |
|---|---|---|
| Prodotti IT.AF, IT.CWA | ANEALING / Anealing | ANNEALING / Annealing |
| Prodotto IT.MT (menu e catalogo) | MODET IT.MT | MODEL IT.MT |
| Prodotto IT.GT | Metal Melting Tilting Melting Furnace | Tilting Metal Melting Furnace |
| IT.CWA, descrizione | "ltalTherm" (L minuscola) | "ItalTherm" |
| IT.CWA, descrizione | "system tor continuous", "atmosphere tor bright" | "for" |
| IT.CWA, tabella | "CONTROLLED ATMOSPHERE WIRE ANNEAUNG FURNACE" | "ANNEALING" |
| IT.CC, tabella | "TEM PO DI FUSIONE", "MELTING TIM E", "TEM PERATURA" | "TEMPO", "TIME", "TEMPERATURA" |
| IT.CC, tabella | "KG240KG" | "240KG" |
| IT.CC e IT.CWA, dimensioni | "900*700'1750MM", "1000'800'1850MM", "2100'850'1830MM" | "900×700×1750 MM", ecc. |
| IT.CC20, tabella | Potenza "305KW" | "35KW" (verificato sul PDF delle specifiche) |
| IT.KB08, tabella | Durata ciclo "1000°c" | "ABOUT 7-10 MINS" (verificato sul PDF) |
| Chi siamo (EN) | Frase duplicata sotto "Why Choose ITALTHERM" | "These technologies ensure thermal uniformity, repeatability and consistent results in processing." (traduzione del testo italiano, deciso da te) |
| Contatti (EN) | "to require information or estimate of costs" | "to request information or an estimate of costs" |
| Home e Chi siamo | "high‑technology" con trattino non divisibile (U+2011) | trattino normale |
| Pagina Chi siamo | slug di circa 140 caratteri | `/en/about-us/`, con redirect 301 |

## Da confermare con te (non posso indovinare)

| Dove | Problema | Domanda |
|---|---|---|
| IT.KB04, tabella | Potenza 35KW sul sito, 45KW nel PDF | Quale è corretto? |
| IT.KB08, tabella | Potenza e alimentazione sono segnaposto ("POWER", "POWER SOURCE") nel PDF; sul sito la potenza è vuota | Valori corretti |
| IT.KB04 e IT.KB08, tabella | "CAPACITÀ DELLO STAMPO" mostra "MOLD CAPACITY" (segnaposto) sia sul sito sia nel PDF | Capacità corretta (IT.KB02 è "2 PCS 1 KG BAR") |
| IT.CC05, tabella | Velocità di colata "0-20 CM/M" sul sito, "10-20CM/M" nel PDF | Quale è corretto? |
| IT.KB | Il PDF si chiama "Mod IT.BK", il sito "IT.KB" | Quale sigla è quella ufficiale? |
| Chi siamo EN/IT | La versione italiana è molto più ricca di quella inglese | Allineo l'inglese all'italiano? |
| Home | Testo segnaposto "Lorem ipsum" e "The wise man therefore…" | Sostituito con un estratto di "Chi siamo" (deciso) |
| Telefoni | Fisso 0575 810487 nella sezione contatti | Scartato (deciso) |
| Indirizzo | "Loc. Le Vertighe, 50" | Scartato, uso "Viale S. Maria delle Vertighe, 50/B" (deciso) |
| Privacy | Il link è "#" | `/en/privacy/` e `/it/privacy/` sono una BOZZA scritta da me (testo in `src/lib/privacy.mjs`): va validata da te o dal tuo consulente prima della pubblicazione. Da verificare in particolare: basi giuridiche, conservazione delle email, fornitori di hosting/posta indicati come responsabili del trattamento |
| Barra avviso in basso | Testo scritto da me ("Questo sito non usa cookie di tracciamento o pubblicitari…"), cookie tecnico `it_notice` per 6 mesi | Conferma il testo; in `src/lib/render.mjs` |
| Modulo contatti | Non invio i campi "Azienda" e "CAPTCHA" (antispam: campo trappola nascosto, limite di 3 richieste/ora per IP) | Va bene? |
| Social | Icona X/Twitter con link "#" | Rimossa, a meno che tu abbia un profilo |
| Footer | "© Copyright 2026 by Keyidea.it" | Sostituito da copyright Italtherm con anno automatico; credito Keyidea da tenere? |
| Tema | Link "Explore now" al demo del tema | Rimosso |
| Tabelle | Etichette bilingui "VOLTAGGIO / VOLTAGE" in pagine inglesi | Le tengo bilingui come sull'originale |

## Pagine demo del tema da eliminare (410 o redirect)

`blog-grid`, `faqs`, `projects-gird`, `pricing`, `cart`, `cart-2`, `checkout`, `checkout-2`, `my-account`, `testimonials`, `team-grid`, `services-gird`, `home`, `content-from-mizox`, `italtherm-continuous-casting-machine` (verificata: bozza duplicata di "Chi siamo" con contatori del tema, nessun contenuto proprio; va reindirizzata a Chi siamo).

## Scelte di presentazione (non modificano i testi)

- I nomi prodotto, scritti in maiuscolo sul sito, sono mostrati in Title Case.
- I codici modello (IT.CC, IT.AF…) sono evidenziati come etichetta.
- Le foto sono quelle del sito (©FOTO SCHINCO): hai confermato di averne la licenza.

## Correzioni aggiuntive applicate nell'estrazione (Task 2)

Tutte registrate in `content/corrections.json` (file, campo, originale, corretto). Il testo originale resta in `content/original/text/`.

| Dove | Originale | Corretto |
|---|---|---|
| Tutte le tabelle prodotto (EN e IT) | Separatori di dimensioni `*`, `'`, `•` e unità attaccata ("900*700'1750MM", "850'1800*1500MM(L*W'H)") | "900×700×1750 MM", "850×1800×1500 MM(L×W×H)" |
| IT.KB, IT.GT | Caratteri illeggibili (OCR) negli intervalli: "12˙20 MINS", "7˙10", "10˝20 MIN", "K˝TYPE" | "12-20 MINS", "7-10", "10-20 MIN", "K-TYPE" |
| IT.GT, tabella | "30KW ˙ADJUSTABLEˆ" | "30KW (ADJUSTABLE)" |
| Tabelle con cella vuota o segnaposto | cella vuota (IT.AF zona di riscaldamento, IT.KB08 potenza), "MOLD CAPACITY" (IT.KB04, IT.KB08) | "—" (restano nelle domande aperte) |
| Prodotti, servizi, Chi siamo | trattino non divisibile (U+2011) in "inert‑gas", "mesh‑belt", "high‑quality"… | trattino normale (estensione della correzione già decisa per Home e Chi siamo) |
| Servizio Gear-Driven (Home EN/IT e pagina servizio) | "Gear-Driven Metal Melting Tilting Melting Furnace" | "Gear-Driven Tilting Metal Melting Furnace" |
| Servizio Gear-Driven | Paragrafo segnaposto "Lorem Ipsum is simply free text…" | Rimosso dal corpo (resta nello snapshot) |
| Home EN e IT | Sezione segnaposto del tema ("About our company… We made things easier for your business…", "Lorem ipsum", Businesses Growth…), telefono 0575 810487, "Loc. Le Vertighe" | Non importati (decisioni già prese) |
| Home IT | Testi inglesi rimasti dal tema nel carosello ("High-technology systems", "About Us", "Precision Meets Affordability", "Services", "Exceptional value", "Products") | Non importati nella versione italiana |
| Prodotti, tag e SKU | "ANEALING" e "ANNEAUNG" anche nel campo SKU/Tag di IT.CWA e IT.AF | "ANNEALING" |

## Anomalie trovate nell'estrazione e NON corrette (da confermare)

Il testo resta com'è sul sito; propongo la correzione tra parentesi.

| Dove | Anomalia | Proposta |
|---|---|---|
| IT.AF, tabella | Intestazione "ITAF600" (manca il punto) | "IT.AF600" |
| IT.CWA, tabella | Intestazione "IT-CWA2" | "IT.CWA2" |
| IT.BF, tabella | Dimensioni "1000(L)×6o(w)×3o(H) MM", "3970(L)×sso(w)×1448(H) MM": lettere al posto di cifre (OCR) | Valori reali, verificare sul PDF |
| IT.BF, tabella | "GAS PROTETTIVO / PROTECTIVE GAS" contiene "880 ° C/80 MIN" (è un ciclo termico, non un gas) | Gas corretto |
| IT.BF, IT.MT, tabella | "M M" al posto di "MM" ("…(H)M M", "1050 M M") | "MM" |
| IT.GMB, tabella | "(VARIABILE /ADJUSTABLE" senza parentesi chiusa, "ARGENTO/ SILVER:15 K" troncato | Completare |
| IT.FM, tabella | "FORNITO/ EQUIPPE" | "EQUIPPED" |
| IT.MT, IT.SM, IT.FM, tabella | "MAX TEMPERATUR" | "MAX TEMPERATURE" |
| IT.MT, titolo tabella | "MANUAL TILT/NG METAL MELT/NG FURNACE" (la I letta come /) | "MANUAL TILTING METAL MELTING FURNACE" |
| IT.CWA, descrizione | "ItalTherm ItalTherm Continuous Wire Annealing Furnace A high-precision…": nome ripetuto, punto mancante dopo "Furnace", a capo spurio prima di "oxide-free" | Rimuovere un "ItalTherm", aggiungere punto, unire la riga |
| IT.CC, descrizione | La scheda ha due versioni del titolo: "ItalTherm Continuous Casting Machine:" (breve) e "ItalTherm CONTINUOUS CASTING METAL MELTING FURNACE :" (scheda). Importate entrambe, la seconda è una riga a sé | Tenere una sola riga |
| IT.AF, descrizione | Voce di elenco spezzata male: "Rapid Cooling and Protective AtmosphereRobust / Design and Smart Safety Features" (anche in italiano: "atmosfera protettivaRobusto") | "…Protective Atmosphere" e "Robust Design and Smart Safety Features" (come nella pagina del servizio) |
| IT.SM, IT.FM, descrizione | Punti mancanti ("homogeneous alloys", "chemical reagents Sealed operation"), "thin flaks" | Punteggiatura, "flakes" |
| Servizio Gear-Driven | "small to medium-scale" nel servizio, "small to large-scale" nell'estratto della Home; asterischi di markdown rimasti ("*Key Features & Advantages:", "*aluminum-housed gear reduction motor*") | Scegliere la frase, togliere gli asterischi |
| Servizi in italiano | Le 4 pagine `/it/services/…` sono identiche a quelle inglesi (non tradotte) | Tradurre (serve il tuo testo italiano) oppure lasciare l'inglese |
| Home (EN/IT) | Gli estratti dei 4 servizi sono troncati a metà frase ("designed for continuous", "engineered for the continuous annealing of precious‑metal wires,") | Nel nuovo sito uso la prima frase del servizio |
| Modulo contatti | La versione italiana ha il campo "Azienda" e "CAPTCHA", quella inglese no; il link alla privacy è `#` | Allineo l'inglese all'italiano |
| Titolo pagina Home | Il sito non ha un titolo visibile (il tag `<title>` è "Home Italtherm") | Uso "Home" nel menu, tagline come H1 |
| Meta description IT di Chi siamo e Prodotti | Testo generato automaticamente, unione di titoli senza spazi | Riscrivo le meta description (Task SEO) |
| Titoli IT dei prodotti | Non contengono la sigla modello (es. "FORNO STATICO FUSIONE METALLI"): la sigla è nelle intestazioni della tabella | La sigla è mostrata come etichetta |
| IT.GMS / IT.GMB | Associazione fatta dalle sigle in tabella: "GRANULI" = IT.GMS, "GRANIGLIA" = IT.GMB | Confermare |
| Nomi dei PDF | "…MODET IT.MT.pdf", "…Mod-IT.BK_.pdf", "…ANEALING…pdf": gli URL non si cambiano (file esistenti), restano i refusi nel nome file | Rinominare i PDF se vuoi |

## Estrazione dei contenuti: come rigenerare

- `node scripts/crawl.mjs <url[=file.html]> …` scarica le pagine con `curl` (6 tentativi, il proxy resetta connessioni a caso) in `content/original/html/`; le pagine non scaricabili finiscono in `content/MISSING.txt` e lo script si ferma chiedendo l'esportazione WordPress (Strumenti > Esporta). Esporta anche `crawl(urls)`.
- `python3 -I scripts/extract-content.py` rigenera da quell'HTML: `content/{en,it}/{site.json,pages.json,products/*.json,services/*.json}`, gli snapshot di testo originale `content/original/text/<lingua>-<tipo>-<nome>.txt` e `content/corrections.json`. Il testo è copiato dall'HTML; le uniche modifiche sono le regole nello script (tutte elencate qui sopra).
- `content/original/sitemap-urls.txt`: URL dei sitemap live (`page`, `product`, `services`). `tests/crawl.test.mjs` verifica che ognuno abbia una voce (campo `old_path`) o sia una pagina demo elencata sopra.
- Formato: `short` = descrizione completa, una riga per paragrafo o voce di elenco (separatore `\n`); `specs.columns` = sigle dei modelli, `specs.rows[].values` allineati alle colonne; `table_title` = titolo della tabella; `pages[].sections[]` = `{kicker?, heading, blocks:[{type:'p'|'list'|'h', …}]}` con `lead` tolto dal primo paragrafo; `services[].blocks` ripete `body` con la struttura (titoli e liste); `old_path` = vecchio URL (per i redirect 301).

## Design system (Task 4)

- Font: Inter (variabile 400–800, unico carattere del sito: etichette, sigle modello, breadcrumb, badge, contatori e intestazioni di tabella usano Inter con peso 600/700, maiuscolo spaziato e cifre tabulari; JetBrains Mono è stato rimosso su richiesta del titolare, `docs/design/prototype.tpl.html` resta come riferimento storico) scaricato da Google Fonts (gstatic) e ospitati in `assets/fonts/` come WOFF2, solo sottoinsiemi latin e latin-ext (accenti italiani); `font-display: swap`, nessuna richiesta a terzi.
- Header: altezza costante 76px (68px sotto i 600px); la classe di stato `is-scrolled` cambia solo ombra/bordo (test statico in `tests/css.test.mjs`, misura reale con `scripts/check-layout.mjs`). Il bordo è un box-shadow (non un `border`) così l'altezza è esattamente 76/68px. Il prototipo aveva un conflitto di nome con `.sc` (sezione) che faceva crescere l'header allo scroll: lo stato ora usa un nome dedicato.
- Senza JavaScript: contenuto visibile, i link del menu appaiono come elenco statico sotto l'header (sotto i 1000px), prima slide dell'hero e prima immagine della galleria visibili, slider/miniature/frecce nascosti (si attivano con la classe `js`).
- Banner del consenso: la brief originale di Task 4 lo citava in `site.js`; non è stato implementato (nessun cookie/tracker nel sito statico). Da decidere se serve.

## SEO, sitemap e redirect (Task 8)

- Titoli: `<titolo pagina> | ITALTHERM`, accorciati con "…" solo oltre 70 caratteri (solo 6 titoli italiani di prodotto superano 60 caratteri, il più lungo è tagliato a 69; in inglese la parola "Model"/"Mod" è tolta dal titolo). La Home usa un titolo breve ricavato dal suo testo ("ITALTHERM – Industrial Furnaces for Precious Metals" / "ITALTHERM – Forni industriali per metalli preziosi") invece del titolo WordPress "Home Italtherm"; "About" diventa "About us".
- Meta description: sempre un estratto di testo esistente (120–160 caratteri, tagliato a fine frase o a fine parola), mai testo nuovo. Il campo `meta_description` dell'originale è usato quando è utilizzabile; non lo era in questi casi, quindi uso il testo introduttivo: Home (identico al primo paragrafo di Chi siamo), Prodotti EN (frammento in minuscolo), Prodotti IT (nomi dei prodotti incollati in maiuscolo), Chi siamo IT (parole attaccate "ITALTHERMTecnologie"). Per Prodotti, che non ha testo, la descrizione è un estratto del primo paragrafo di Chi siamo. GMB e GMS iniziano con lo stesso paragrafo: GMS usa i paragrafi successivi, per avere descrizioni diverse.
- Le 4 pagine servizio in italiano hanno ancora il testo inglese (anomalia già elencata sopra), quindi titolo e descrizione coincidono con quelli inglesi; l'unicità è garantita per lingua.
- Immagine social (og:image): foto principale della pagina; Home = prima foto dell'hero; Contatti e Privacy usano la stessa foto della Home (non esiste un'immagine social dedicata 1200×630). Da decidere se ne vuoi una.
- Favicon: `assets/img/favicon.svg` (solo il simbolo del logo su sfondo bianco arrotondato) più `icon-192.png` e `apple-touch-icon.png` generate dallo stesso SVG con Chromium (il JPG originale del logo non è nel repository, e Pillow non legge l'SVG). Nessun `favicon.ico`: i browser moderni usano l'SVG.
- Dati strutturati: Un solo nodo Organization+LocalBusiness e WebSite (Home), collegati con `@id` da WebSite e Product, BreadcrumbList (pagine interne), Product (22 schede, senza prezzo, offerta o valutazioni). Nessun orario, coordinate o recensioni inventati. Il `vatID` è scritto come nel sito (02487940518, senza "IT").
- `robots.txt`: consente tutto e indica `sitemap.xml`. Le vecchie regole WordPress (`Disallow: /wp-admin/`…) sono state tolte perché non esiste più un'area admin e CSS/JS devono restare leggibili.
- Redirect (`dist/.htaccess`, generato da `server/.htaccess.tpl`): 301 per ogni vecchio URL del contenuto (con o senza slash finale, query string eliminata), `/shop/` → `/en/products/`, `/it/shop/` → `/it/prodotti/`, `/home/` → `/en/`, `/product-category/ital-therm/` → catalogo. 410 per le 13 pagine demo del tema. Due pagine demo non danno 410 ma 301, come indicato sopra: `home` (→ Home) e `italtherm-continuous-casting-machine` (→ Chi siamo). Le varianti `/it/<slug>/` delle pagine demo sono incluse per prudenza.
- NON reindirizzati: i vecchi file `/wp-content/uploads/...` (immagini e PDF). I link esterni che puntano a quei file daranno 404; le immagini dei prodotti ora sono in `/assets/img/src/` e i PDF in `/assets/docs/`.
- Redirect: tutti i target sono assoluti (`https://ital-therm.it/...`) e il blocco 301/410 viene prima delle regole su `www`/`http`, quindi ogni vecchio URL richiesto da qualsiasi schema o host arriva alla pagina finale con un solo salto. Una regola dedicata aggiunge lo slash finale alle cartelle già costruite (`/en/products` → `/en/products/`), con `DirectorySlash Off`.
- Cache: CSS e JS hanno nel link `?v=<hash del file>` (calcolato dalla build) e restano in cache 1 anno `immutable`; font 1 anno; immagini e favicon 1 settimana (i nomi non hanno l'hash); HTML `no-cache`. Non sono impostati HSTS né Content-Security-Policy (da valutare dopo il passaggio in produzione, soprattutto per la mappa su clic).
- Sicurezza contact form: gli indirizzi IPv4 mappati in IPv6 (`::ffff:a.b.c.d`) usano ora lo stesso limite di frequenza dell'IPv4 corrispondente (prima finivano nel raggruppamento `/64` di `::`, condiviso da tutti i visitatori IPv4 mappati).
- `/404.html`: pagina bilingue con `noindex`, usata anche per i 410; non è nella sitemap.

## Immagini, tipografia e prestazioni (Task 9)

- **Rigenerare le immagini ottimizzate:** `npm install` (sharp è solo devDependency) poi `npm run images` (`scripts/optimize-images.mjs`). Legge `assets/img/src/*.jpg` (originali, restano nel repo e NON vanno in `dist/`) e scrive in `assets/img/opt/` WebP a 480/960/1600 px (mai ingrandite; una sorgente più stretta di 480 px ha una sola variante alla sua larghezza), qualità 80, nome `<base>-<w>.<hash8>.webp` (hash del contenuto) più `manifest.json`. Gli output sono committati: `node build.mjs` funziona offline senza strumenti di immagine. Dopo aver aggiunto/cambiato un originale (`node scripts/fetch-images.mjs`) rilanciare `npm run images` e committare `assets/img/opt/`.
- AVIF non generato: il bianco di studio con `mix-blend-mode: multiply` richiede bianco pulito e WebP è universale; l'HTML è già pronto per `<picture>` se servisse.
- Ogni `<img>` ha `srcset`/`sizes`, `width`/`height` intrinseci, `decoding="async"` e `loading="lazy"`; l'unica eccezione per pagina è l'immagine LCP (`fetchpriority="high"`: prima slide dell'hero, prima immagine della galleria prodotto, prima card del catalogo, primo blocco di Chi siamo). Home e schede prodotto hanno anche `<link rel="preload" as="image" imagesrcset…>` per l'immagine LCP.
- Cache: i file ottimizzati con hash sono `immutable` per un anno (`.htaccess`); favicon, icone PNG e logo SVG restano a 7 giorni.
- `<head>`: preload del solo `inter-latin-var.woff2`, `<meta name="color-scheme" content="light">`, classe `js` impostata da uno script inline prima del primo rendering (senza, i controlli del carosello comparivano a JS caricato e spostavano la pagina: CLS 0,07-0,10; ora 0), font di riserva "Inter Fallback" con metriche allineate.
- Tipografia: solo Inter (vedi sopra); `tests/css.test.mjs` fallisce se compaiono `monospace`/JetBrains.
- Misure: `node scripts/perf-report.mjs [--desktop] [--lighthouse]` (non fa parte di `npm test`).
- Nota: `dist/assets/docs` contiene due PDF da 21 e 33 MB (it-af, it-sm), invariati; non sono immagini ma pesano quasi tutto `dist/`.

## Nuovo design dai mockup approvati (restyle, fase 1: fondamenta e homepage)

Riferimento: tavola master e mockup approvati (Light Premium / Minimal Titanium). Si riparte da zero sulla parte visiva (template, CSS, layout) e si riusano contenuti, build, SEO, redirect, form PHP e pipeline immagini. Una pagina per volta.

### Fatto in questa fase
- **Design system:** palette della master (`#0754BC`, `#1E3A66`, `#D9DEE7`, `#F4F6FA`, `#2E3445`, `#C9D1DE`), Manrope (titoli) + Inter (testi) in locale (WOFF2 latin e latin-ext), griglia 1280 px, pulsanti primario/secondario.
- **Header** fisso (80 px desktop, 68 px mobile, costante allo scroll) con mega menu Prodotti (4 famiglie e 4 macchine), **drawer mobile** con pannello Prodotti a scorrimento, **footer** a 4 colonne (accordion su telefono) e **striscia CTA** "Hai un progetto da realizzare?" (non su home e contatti, che hanno già una sezione contatto).
- **Homepage:** hero con titolo, sottotitolo, pulsante e carosello delle macchine; riga IT.CC / IT.GT / IT.AF / IT.GMS con icone; sotto, le sezioni esistenti con i contenuti reali nel nuovo stile.
- **Logo:** `assets/img/italtherm.svg` è il file ufficiale fornito; modificato solo il `viewBox` (ritaglio sul disegno, 724×183), nessun tracciato toccato.

### Deviazioni dai mockup, decise o da confermare
| Dove | Mockup | Cosa ho fatto | Stato |
|---|---|---|---|
| Mega menu | 3 famiglie (fusione, colata continua, trattamenti termici) | Aggiunta "Produzione grani" (IT.GMS), coerente con home, catalogo e footer | Deciso |
| Foto del hero | Rendering illustrativo con colata | Foto reali dei macchinari (IT.GT, IT.CC, IT.AF, IT.GMS); IT.GT per prima perché è la più leggera (36 KB contro 129 KB di IT.CC) | Da confermare |
| Puntini del carosello | 3 | 4, uno per macchina | Da confermare |
| Ricerca nell'header | Icona lente | Inserita: pannello di ricerca nel browser su prodotti, servizi e pagine (codice, nome, testo; frecce, Invio, Esc). Indice JSON per lingua, caricato solo al primo clic; nessun servizio esterno | Fatto (richiesto) |
| Pulsante "Guarda il video" | Presente | Non inserito: la pagina Video non esiste ancora; lo aggiungo insieme alla pagina | In attesa dei materiali |
| Voci di menu Video e Assistenza | Presenti | Non inserite: pagine senza contenuti originali | In attesa dei materiali |
| Cookie Policy nel footer | Link presente | Nuova pagina `/it/cookie-policy/` e `/en/cookie-policy/`, con link nel footer. **BOZZA scritta da me**: descrive solo il cookie tecnico `it_notice` (180 giorni, solo alla pressione di OK) e che non ci sono cookie di analisi o pubblicità; va validata da te o dal tuo consulente | Fatto, da validare |
| Etichetta "Azienda" | Menu "Azienda" | Menu "Azienda" (IT) e "Company" (EN); il titolo SEO della pagina resta "Chi siamo" / "About us" | Deciso |
| Kicker del hero | "INDUSTRIAL FURNACES FOR PRECIOUS METALS" anche in italiano | Mantenuto in italiano con `lang="en"`; in inglese "Italian technology" | Da confermare |
| Testi del hero | Testi del mockup | Titolo e sottotitolo come nel mockup (sintesi del testo originale); EN tradotti dal testo inglese originale | Da confermare |
| Mega menu, voci a sinistra | Famiglie | Ogni voce porta alla scheda della macchina rappresentativa (IT.GT, IT.CC, IT.AF, IT.GMS) | Da confermare |

### Dati dei mockup scartati (non usati)
| Dove | Nel mockup | Uso |
|---|---|---|
| Indirizzo | "Loc. Le Vertighe, 50" (e "Sonico (BS)" nel footer della master) | "Viale S. Maria delle Vertighe, 50/B, 52048 Monte San Savino (AR)" |
| Telefono | 0575 810487 | +39 0575 802485 e +39 366 871 9427 |
| Conteggi dei filtri del catalogo | Somma 10, scritti "11 prodotti" | Calcolati dai prodotti reali (11) |
| Statistiche mobile "40+ anni, 500+ impianti, 30+ paesi", durata video "3:24" | Bozze | Non usate (nessun numero inventato) |
| Nome di IT.AF | "Forni di affinazione" (master), "Sistemi di trattamento termico" (menu) | "Ricottura" / titolo reale "Forno di ricottura in atmosfera controllata" |

### Tecnico
- Test aggiornati al nuovo design (token, font, struttura home); nuovo `tests/layout.test.mjs` per header, mega menu, drawer, footer e striscia CTA.
- Il logo SVG è escluso dal controllo "un solo `<img>` non lazy" e dal controllo WebP delle foto, ma ha i suoi controlli (alt, dimensioni, `decoding`, file presente).
- Le foto del mega menu sono `loading="lazy"` e nascoste: non pesano sul primo caricamento.
- `site.css` + `site.js` restano sotto 40 KB (limite del test).
- Le pagine non ancora rifatte (catalogo, scheda prodotto, Chi siamo, Contatti, privacy) usano il nuovo header e footer e i nuovi colori; il layout interno sarà rifatto una pagina per volta.

### Ricerca e Cookie Policy (aggiunte dopo la prima tranche)
- Ricerca: `src/lib/search-index.mjs` genera `dist/assets/search-<lingua>.json` (11 prodotti con codice, titolo, sigle modello e testo; 4 servizi; 5 pagine). `assets/js/search.js` e `assets/css/search.css` si caricano al primo clic sul pulsante (non contano nei 40 KB di `site.css` + `site.js`). L'overlay è costruito solo con l'API DOM (nessun `innerHTML`).
- Cookie Policy: testo in `src/lib/privacy.mjs` (`COOKIES`), pagina in sitemap e linkata dal footer; l'informativa privacy e la cookie policy dicono la stessa cosa sul cookie `it_notice`.
- Tre test nuovi per lingua in `tests/search.test.mjs`.

## Catalogo (pagina Prodotti nel nuovo stile)

Fatto: banner con titolo, barra laterale dei filtri, conteggio, ordinamento, griglia di card; su telefono elenco con miniature e pannello filtri richiudibile. CSS e JS del catalogo sono in `assets/css/catalogue.css` e `assets/js/catalogue.js`, caricati solo in questa pagina.

| Dove | Mockup | Cosa ho fatto | Stato |
|---|---|---|---|
| Titolo | "La nostra gamma di macchinari" / "Our range of machines" | H1 e sottotitolo come nel mockup (testo nuovo, non presente nel sito originale); "Prodotti" è il kicker sopra il titolo. Il tag `<title>` e la meta description non cambiano | Da confermare |
| Filtro "Lavorazione" | Colata continua (2), Fusione (3), Ricottura (2), Produzione grani (3) | Le tre famiglie reali dei prodotti: Forni di fusione (4), Trattamento termico (3), Sistemi di produzione (4). I conteggi sono calcolati dai dati | Deciso |
| Filtro "Capacità" | Fino a 10 / 10–50 / oltre 50 kg (3, 4, 3) | Fino a 10 kg (4), 10–50 kg (7), oltre 50 kg (2), calcolati sulla capacità **in oro** letta dalla tabella tecnica. Un prodotto compare in ogni fascia in cui cade uno dei suoi modelli | Da confermare |
| Prodotti senza capacità | — | IT.AF, IT.BF, IT.CWA e IT.KB non hanno una capacità nella tabella (IT.KB ha solo la capacità dello stampo): compaiono solo senza filtro capacità, e la pagina lo dice | Da confermare |
| Foto del banner | Rendering con colata | Sfondo chiaro con diagonale, senza foto | Da confermare |
| Ordina per | Rilevanza | Rilevanza (IT.CC, IT.GT, IT.AF, IT.GMS e poi gli altri) e Codice A–Z | Fatto |
| "Catalogo completo, Scarica il PDF" (mobile) | Card con PDF | Non inserita: non esiste un PDF del catalogo completo (solo le schede tecniche dei singoli prodotti) | In attesa del file |
| Applica filtri | Pulsante | I filtri si applicano subito; il pulsante chiude il pannello su telefono e porta ai risultati | Fatto |
| Senza JavaScript | — | Tutte le 11 card visibili, senza filtri | Fatto |
| `?g=melt|heat|prod` | — | Preseleziona una famiglia (per i link dal menu) | Fatto |

## Scheda prodotto (modello IT.CC, valida per tutti gli 11 prodotti)

Fatto: breadcrumb, galleria con miniature, kicker con la famiglia, codice grande + titolo nell'unico `h1`, introduzione, pulsanti "Richiedi un preventivo" e "Scarica scheda PDF", tab (Descrizione, Modelli e dati tecnici, Documentazione) con tabella dei modelli, poi "Altri forni". CSS e JS della scheda sono in `assets/css/product.css` e `assets/js/product.js`, caricati solo nelle schede; le regole vecchie sono state tolte da `site.css` e `site.js`.

| Dove | Mockup | Cosa ho fatto | Stato |
|---|---|---|---|
| Elenco "Elevata produttività / Qualità costante / Affidabilità e lunga durata / Personalizzazione su richiesta" | Presente | Non inserito: testo non presente nel sito originale, uguale per tutti i prodotti | Da confermare |
| Tab "Video" e "Accessori" | Presenti | Non inserite: nessun contenuto | In attesa dei materiali |
| Tab "Documentazione" | Presente | Contiene il PDF delle specifiche e la riga SKU / Category / Tag dell'originale (nota: "Category: Ital-therm" viene dal vecchio WordPress) | Da confermare |
| Introduzione accanto alla galleria | Frase di presentazione | Primo paragrafo reale della descrizione (se la prima riga è un titolo breve che finisce con ":", si usa il paragrafo dopo). La descrizione completa è nella tab Descrizione | Fatto |
| Tab aperta | "Modelli e dati tecnici" | Aperta all'avvio; se il prodotto non ha tabella, si apre "Descrizione". Senza JavaScript sono visibili tutti i pannelli | Fatto |
| Breadcrumb | Home › Prodotti › Colata continua › IT.CC | Home › Prodotti › IT.CC, uguale ai dati strutturati (BreadcrumbList) | Deciso |
| Kicker | "Colata continua" | La famiglia reale (Forni di fusione, Trattamento termico, Sistemi di produzione) | Deciso |
| Pulsante PDF | "Scarica scheda PDF" | Testo del mockup (EN: "Download PDF datasheet") invece di "SCARICA SPECIFICHE TECNICHE" dell'originale; il file è lo stesso | Da confermare |
| Pulsante "Contattaci" | Non c'è | Tolto (c'è solo "Richiedi un preventivo" con il prodotto già indicato nel modulo) | Fatto |
| Immagine principale | Rendering con video e oro | Foto reali del sito; le miniature sono quelle disponibili (1–5 per prodotto) | Fatto |
| Tabella | Intestazione con i modelli | Intestazione con i modelli, colonne centrate, celle con "—" accessibili come prima | Fatto |
| Tab nella versione mobile approvata | Modelli, Dati tecnici, Vantaggi, Accessori | Le stesse tre tab (scorrono in orizzontale su telefono); "Vantaggi" e "Accessori" non hanno contenuto | Da confermare |

I dati da confermare nelle tabelle (potenza IT.KB04, velocità di colata IT.CC05, sigle con il punto mancante, ecc.) restano nella sezione "Da confermare con te" sopra: non li ho toccati.

## Tipografia (fedeltà alla master)

Manrope Bold/SemiBold per titoli e gerarchie, Inter Regular/Medium per testi, interfaccia e navigazione, Inter SemiBold per i pulsanti e le etichette maiuscole (kicker). Tolti Manrope 800 e Inter 700, tolta la spaziatura negativa dei titoli. Gli `@font-face` coprono solo i pesi usati (Manrope 600–700, Inter 400–600). `tests/typography.test.mjs` controlla pesi, famiglie e scala principale (corpo 16/1.6, navigazione 16 Medium, pulsanti 16 SemiBold, H1 fino a 56, H2 fino a 40).

## Azienda (Chi siamo nel nuovo stile)

CSS in `assets/css/about.css` (solo questa pagina). Struttura del mockup variante B: hero, striscia di 4 punti con icone, "Chi siamo" con foto, tre schede delle soluzioni.

| Dove | Mockup | Cosa ho fatto | Stato |
|---|---|---|---|
| Titolo e sottotitolo | "Tecnologia italiana per i metalli preziosi" / "Progettiamo e realizziamo impianti…" | Testi del mockup (nuovi); in inglese "Italian technology for precious metals" e frase equivalente | Confermato dall'utente |
| Striscia delle 4 icone | Progettazione e produzione interna / Soluzioni su misura / Tecnologia e affidabilità / Supporto tecnico dedicato | I 4 punti reali di "Perché scegliere ITALTHERM" (testi originali, più lunghi), con icone | Deciso |
| Blocco "Chi siamo" | Testo + pulsante "La nostra storia" | Titolo del mockup, testi reali (frase di apertura e paragrafo); **pulsante non inserito**: non esiste una pagina "storia" | Da confermare |
| Tre schede | Fusione / Colata continua / Trattamenti termici, ciascuna con una riga | Le tre soluzioni reali con tutti i loro elenchi; il titolo di ogni scheda è quello originale | Deciso |
| Foto | Edificio, colata, monete | Foto reali dei macchinari (vassoio di rame IT.AF, IT.MT in uso, IT.CC, IT.AF); la foto dell'edificio non c'è | In attesa delle foto |
| Frase "Queste tecnologie assicurano…" | — | Resta come frase di chiusura sotto le schede (è testo originale) | Fatto |
| "Sostenibilità e responsabilità" (bozza mobile) | Bozza | Non usato: non c'è nel sito | Scartato |

`tests/about.test.mjs` verifica che ogni paragrafo, voce di elenco e titolo originale sia ancora nella pagina, in italiano e in inglese.

## Contatti (nuovo stile)

CSS in `assets/css/contact.css` e JS in `assets/js/contact.js` (solo questa pagina). Il gestore `contact.php`, i controlli antispam e il consenso GDPR non sono cambiati.

| Dove | Mockup | Cosa ho fatto | Stato |
|---|---|---|---|
| Titolo e sottotitolo | "Parliamo del tuo progetto" | Testi del mockup (nuovi); il titolo reale "Contatti" è il kicker; il testo reale "Compila questo modulo…" è sotto il titolo del modulo | Confermato dall'utente |
| Campo "Prodotto di interesse" | Menu a tendina | Menu con gli 11 prodotti (prima era un campo nascosto); si precompila dal link "Richiedi un preventivo" | Fatto |
| Campo "Azienda" | Presente, facoltativo | Presente anche in inglese, facoltativo; in italiano resta **obbligatorio**, come sul modulo originale | Da confermare |
| Campo "Telefono" | Presente | Aggiunto, **facoltativo**: se compilato deve essere un numero (anche con + davanti, spazi, trattini, punti, parentesi e barre; da 6 a 15 cifre), altrimenti il modulo risponde con un errore sul campo; va nell'email di notifica come "Phone". Aggiornati `contact.php`, l'informativa privacy (italiano e inglese) e i test | Fatto (richiesto) |
| Campo "Nome e cognome" | Un solo campo | Due campi (Nome, Cognome) e conferma e-mail, come prima (il gestore li richiede) | Deciso |
| Mappa | Mappa illustrata con segnaposto | Riquadro con il segnaposto e il pulsante "Apri la mappa" verso una ricerca su OpenStreetMap con l'indirizzo: non carica nulla da terzi (nessun iframe) e non servono coordinate | Da confermare |
| Chiama / WhatsApp | — (dal piano) | "Chiamaci" (numero fisso) e "Scrivici su WhatsApp" (numero mobile +39 366 871 9427); il secondo numero è collegato | **Verifica che il mobile usi WhatsApp** |
| Riga finale | "Soluzioni per fusione • Colata continua • Trattamenti termici" | Inserita (testo del mockup) | Fatto |
| Striscia CTA sopra il footer | — | Non presente in questa pagina (c'è già il modulo) | Fatto |

## Privacy, cookie policy, servizi e 404 nel nuovo stile

Banner come le altre pagine (briciole, kicker, titolo, testo) e testo in colonna leggibile (`.pgh` e `.prose` in `site.css`). Contenuti invariati. I kicker sono "Privacy", "Cookie policy", "Servizi" e "404" (testi di interfaccia). Le quattro pagine servizio in italiano sono ancora in inglese (anomalia già elencata sopra: serve il testo italiano).

Nella scheda prodotto non compare più la riga "Category: Ital-therm" (veniva dal vecchio WordPress); restano SKU e Tag, come richiesto.

## Controllo qualità (prestazioni, pagine mobile)

`node scripts/perf-report.mjs` (mobile 390 px, senza limitazioni di rete, server locale): LCP tra 60 e 92 ms, CLS 0 su tutte le pagine provate, nessun blocco da JavaScript, nessuna richiesta fallita. Peso della prima visita: home 566 KB, catalogo 715 KB, scheda IT.CC 578 KB, contatti 147 KB (di cui font 71 KB). Lighthouse non è disponibile in questo ambiente, quindi i punteggi Lighthouse vanno ancora misurati.

Pagine mobile controllate a occhio a 390 px: home, catalogo, scheda prodotto, Azienda, Contatti, menu a scorrimento. Sul telefono il modulo di Contatti compare prima delle schede dei recapiti (nelle bozze mobile non c'era un modulo); se preferisci i recapiti per primi, basta togliere una riga di CSS.

### Campo Telefono (aggiunto al modulo)
- `server/contact-lib.php`: campo `phone` facoltativo, una sola riga, 6–15 cifre, messaggio di errore in italiano e inglese; un numero non valido non consuma il limite di invii.
- L'informativa privacy elenca ora il numero di telefono tra i dati raccolti ("se scegli di inserirlo"): il testo resta una bozza da validare.
- `tests/contact-phone.test.mjs`: assente o vuoto ammesso, numeri validi ammessi e scritti nell'email, lettere / troppo corto / troppo lungo / doppio "+" / a capo rifiutati con il campo `phone`, campo presente e facoltativo nella pagina.

## Revisione delle deviazioni (decisioni dell'utente)

Queste voci sostituiscono quelle corrispondenti nelle tabelle sopra.

| Dove | Decisione | Cosa ho fatto |
|---|---|---|
| Kicker del hero | In italiano | Pagina italiana: "Tecnologia italiana"; inglese: "Italian technology" |
| Mega menu e menu mobile | Verso il catalogo filtrato | Ogni voce porta a `…/prodotti/?g=<famiglia>` (fusione, colata continua, trattamenti termici, produzione); il catalogo preseleziona la famiglia |
| Filtro "Lavorazione" del catalogo | Allineato alle 4 voci del menu | Quattro famiglie: Colata continua (IT.CC, 1), Forni di fusione (3), Trattamento termico (3), Sistemi di produzione (4). La colata continua è una famiglia a sé come nel mockup; le altre seguono i gruppi reali dei prodotti. Il kicker della scheda usa la stessa famiglia |
| Filtro "Capacità" | Tolto | Rimosso filtro, dati e stringhe; restano ordinamento e conteggio |
| Lista dei vantaggi nella scheda | Aggiunta | Componente con icone a spunta, pilotato da `content/benefits.json` (scritto a mano, non rigenerato dallo script di estrazione). Per **IT.CC** ci sono i 4 punti del mockup (in inglese: traduzione mia); **per gli altri 10 prodotti non c'è nessuna lista finché non mi dai i testi** |
| Pulsante PDF | Testo originale | "Scarica specifiche tecniche" / "Download technical specifications" (dall'originale, scritto con la sola iniziale maiuscola invece del maiuscolo), su entrambi i pulsanti |
| Campo "Azienda" | Facoltativo anche in italiano | Il gestore la accetta vuota in entrambe le lingue; se compilata: una riga, al massimo 120 caratteri |
| Mappa | Incorporata | Pulsante "Carica la mappa": solo dopo il clic si carica l'incorporamento di Google Maps (indirizzo come ricerca, senza referrer); senza JavaScript resta il link "Apri in Google Maps". Informativa privacy e cookie policy nominano Google Maps. **Verifica che il segnaposto cada sul tuo capannone**: non ho coordinate affidabili (OpenStreetMap restituisce per la via due punti a più di 1 km di distanza e non trova il civico 50/B), quindi la posizione dipende da Google |

## Audit sulla tavola master e kit vettoriale

Confronto punto per punto con la master (sezioni Tipografia, Griglie, Pulsanti e stati, Componenti, Regole visive, Iconografia) e con il kit `ITALTHERM_Kit_Vettoriale` ricevuto.

### Allineato
| Area | Master / kit | Cosa ho fatto |
|---|---|---|
| Griglia | Desktop 1440, contenitore 1280, margini 80, gutter 24; tablet gutter 20; telefono gutter 16 | Token `--mx` (80 px a 1440, 32 su tablet, 16 su telefono) e `--gut` (24 / 20 / 16) usati da tutte le griglie di card. `scripts/check-grid.mjs` misura nel browser a 1440, 768 e 390: contenitore 1280 / 704 / 358, margini 80 / 32 / 16, gutter 24 / 20 / 16, nessuno scorrimento orizzontale |
| Scala di spaziatura | 8, 16, 24, 32, 48, 64 | Token `--sp1`…`--sp6` |
| Tipografia | H1 56/1,1 Bold; H2 40/1,2 Bold; H3 28/1,3 SemiBold; corpo 16/1,6; didascalia 14/1,5; pulsante 16 SemiBold; navigazione 16 Medium | H3 portato a 28/1,3 SemiBold; corpo dei testi a 16/1,6; didascalie e note a 14/1,5. Test dedicato |
| Pulsanti | Primario, secondario, outline, testuale; stati normale, hover, focus | Quattro varianti con gli stati del kit: primario con gradiente `#0760DF`→`#0754BC` e hover navy `#254873`→`#1E3A66`; secondario bianco con bordo `#A8C4ED`, hover `#D6E6FF`; outline bianco con bordo `#C9D1DE`, hover `#F4F6FA`; testuale blu sottolineato. "Scarica specifiche tecniche" è ora l'outline neutro |
| Briciole | Icona casa, chevron, pagina corrente in blu | Componente unico per scheda, servizi, privacy e cookie policy |
| Moduli | Asterisco rosso per i campi obbligatori, checkbox blu quadrata con spunta | Asterisco rosso (il testo "(Obbligatorio)" resta per i lettori di schermo); checkbox personalizzata anche nel consenso privacy |
| Spunte | Quadrato azzurro arrotondato con spunta blu | Elenchi di Azienda e vantaggi della scheda con riquadro `#E8EEF9` |
| Iconografia | Set di icone lineari, tratto pulito | Icone del kit in un unico file `assets/img/icons.svg` (ricerca, download, documento, lingua, contatti, tecnologia, supporto tecnico, soluzioni su misura, home, spunta, più assistenza, video, carica file, prodotto e forno per le pagine future), con il colore preso dal testo. Rigenerabile con `npm run icons` da `scripts/icons-src/` |

### Differenze consapevoli
- **Anello di focus**: il kit usa un azzurro chiaro (`#8CB6F4`), che su bianco ha un contrasto di circa 2:1, sotto la soglia di accessibilità (3:1). Uso un doppio anello bianco + blu pieno `#0754BC`.
- **Icone non presenti nel kit** (restano le mie, dello stesso stile): nastro, crogiolo, onde di calore e grani (famiglie), fabbrica, segnaposto, telefono, menu, chiudi, frecce e chevron.
- **Icone del kit ricalcate dal raster**: il LEGGIMI del kit avverte che possono avere piccole irregolarità; la stretta di mano e la spunta sono le più "a mano libera".
- **Header della master**: la master mostra l'header come scheda con ombra; i mockup delle pagine lo mostrano a tutta larghezza. Seguo i mockup.
- **Card prodotto**: la master mostra una variante orizzontale (immagine a sinistra); i mockup del catalogo usano la card verticale. Seguo i mockup.
- **Footer del kit**: riporta l'indirizzo "Loc. Le Vignole, 59 – Sonico (BS)" letto dalla master; non è un dato verificato e non è usato.
- **Componenti del kit non usati perché non ci sono le pagine**: upload (Assistenza), paginazione (11 prodotti stanno in una pagina), badge "Novità" (nessun prodotto nuovo), indicatori desktop/tablet/mobile (solo documentazione).


## Lighthouse 12 (10 pagine, mobile + desktop, throttling simulato) — misura finale

Punteggi dopo le correzioni: Accessibilità 100, Best practices 100, SEO 100 su tutte le pagine; CLS 0 ovunque; Prestazioni desktop 100, mobile 89–100 (home 97–99, Azienda 98, Contatti/Privacy 100, catalogo 90, scheda IT.CC 89 in IT / 99 in EN).

Anomalie trovate dalla misura e corrette:
- **Catalogo, mobile: CLS 0,17.** Il pannello filtri era aperto nel markup e veniva chiuso da JS su telefono, spostando tutta la griglia. Ora il corpo resta nascosto via CSS (`.cf:not([data-t])`) finché `catalogue.js` non ha chiuso il pannello. CLS 0.
- **Catalogo: ordine dei titoli (h1 → h3).** Aggiunto un h2 visivamente nascosto prima dell'elenco; accessibilità 100.
- **Font dei titoli:** aggiunta la preload di `manrope-latin-var.woff2` (24 KB) accanto a quella di Inter; test aggiornato.

Residuo: l'LCP mobile di catalogo e scheda IT.CC (3,7–3,8 s) è nella simulazione "4G lenta + CPU 4×"; in locale l'LCP misurato è ~100 ms. Sulla scheda IT.CC pesa la foto della galleria (la più pesante, 129 KB nel formato 960 px): migliorerà con le foto ad alta risoluzione ricompresse.

## Confronto affiancato finale (sito vs mockup approvati, desktop e mobile)

Differenze residue, tutte note e non risolvibili senza materiali nuovi:
- **Foto:** i mockup usano rendering fotografici (forno con colata, stabilimento, laboratorio) che non esistono nel sito; il sito usa le foto reali dei prodotti, più piccole e su fondo chiaro (hero, banner di catalogo/azienda/contatti, galleria scheda).
- **Hero home:** manca il pulsante "Guarda il video" (pagina Video non ancora disponibile); la foto del prodotto occupa meno spazio del rendering del mockup.
- **Banner di sezione (catalogo, azienda, contatti):** nel mockup hanno un'immagine a destra; nel sito hanno fondo chiaro con la diagonale decorativa, finché non arrivano foto adatte.
- **Scheda IT.CC:** mockup con 4 miniature (video incluso) e tab Video/Accessori; il sito ha le sole immagini e i tab esistenti (Descrizione, Modelli e dati tecnici, Documentazione). Sottotitolo: testo originale del sito, non quello del mockup.
- **Azienda:** le tre card (Fusione, Colata continua, Trattamenti termici) hanno foto diverse da quelle del mockup; testi della striscia dei 4 motivi dal contenuto originale.
- **Contatti:** il modulo ha nome/cognome separati e conferma email (contratto PHP invariato); la mappa è un segnaposto con caricamento al clic.
- **Mobile:** home, catalogo e scheda seguono l'impaginazione dei telefoni approvati; differisce l'elenco categorie in home (4 voci in riga singola nel sito) e la barra di sezioni in fondo alla scheda.

## Banner con foto e vantaggi per tutti i prodotti

- **Banner di catalogo e Contatti:** foto decorativa a destra con sfumatura (solo desktop ≥1001 px, `aria-hidden`, lazy, mai LCP), come nei mockup. Foto reali dei prodotti: IT.CC (dettaglio) per il catalogo, IT.MT (operatore al forno) per Contatti. Da sostituire con foto ad alta risoluzione quando arrivano. Il banner Azienda aveva già la sua foto.
- **Vantaggi nella scheda prodotto:** `content/benefits.json` ora ha le liste (4 punti, IT/EN) per tutti gli 11 prodotti. Solo IT.CC viene dal mockup; **le altre 10 sono BOZZE mie**, ciascun punto riformula qualcosa che la descrizione del prodotto già dice (nessun numero nuovo). **Da validare**: per nasconderne una basta togliere la voce dal file.

## Revisione automatica (Codex) sulla PR

- **Ricerca, tastiera:** Invio veniva gestito a livello dell'intero pannello, quindi su un link dei risultati o sul pulsante di chiusura apriva il primo risultato invece di attivare il controllo. Ora il collegamento Invio → risultato attivo vale solo con il focus nel campo di ricerca; link e pulsanti mantengono il comportamento nativo.

## Anteprima con segnaposto (opzionale, spenta di default)

Per vedere il layout con le foto definitive ancora mancanti: `PLACEHOLDERS=1 node build.mjs` sostituisce le foto di hero (4 slide) e dei banner di catalogo/Contatti con blocchi grafici neutri "Foto in arrivo". Il sito normale e i test non cambiano (nessun effetto senza la variabile). Da rimuovere/ignorare quando arrivano le foto vere (da riprendere lunedì/martedì).

## Menu: tutti i prodotti

Controllati header, mega menu, menu mobile e footer (IT/EN): le voci principali (Home, Azienda, Prodotti, Contatti), la voce attiva, i link alle famiglie del catalogo filtrato e le lingue sono corretti. Mancava però l'elenco completo dei prodotti: i menu ne mostravano solo 4 (uno per famiglia).
- **Mega menu desktop:** a sinistra restano "Tutti i prodotti" e le 4 famiglie (link al catalogo filtrato); a destra ora ci sono tutti gli 11 prodotti, in ordine di catalogo, come schede compatte (miniatura 64 px, codice, nome). Le schede grandi con 4 prodotti del mockup diventano compatte per farne stare 11 senza un menu altissimo: **deviazione dal mockup, da confermare**.
- **Menu mobile (pannello Prodotti):** sotto le 4 famiglie c'è la sezione "Tutti i macchinari" con i 11 prodotti (codice + nome).
- **Footer:** colonna Prodotti con tutti gli 11 prodotti (prima 4 etichette di famiglia).
- Prestazioni invariate (home: mobile 99, desktop 100). Test aggiornati (mega menu e cassetto: 11 prodotti nell'ordine di catalogo).

## Tipografia dei titoli riallineata alla tavola master

Misura sui font reali (Playwright, 1440 e 390 px) di tutti i titoli del sito contro la scala della master (H1 56/1,1 Bold, H2 40/1,2 Bold, H3 28/1,3 SemiBold, Manrope). Trovati scostamenti:
- **H2 a 32 px** nelle pagine di testo (privacy, cookie policy) e nel titolo del modulo contatti; **H2 a 28 px** nella striscia "Hai un progetto da realizzare?".
- **H3 a 24, 22 e 19 px** in Azienda (blocco "Chi siamo", tre card soluzioni) e nelle pagine di testo/servizi.
- **Scheda prodotto:** codice a 72 px (H1 è 56) e titolo a 34 px Bold (H3 è 28 SemiBold); titoli dei pannelli dei tab a 28 px Bold.
- **H1 delle pagine di testo** a 30 px su telefono invece di 32.
Correzione: tre token (`--h1`, `--h2`, `--h3`) in `site.css`, 56/40/28 da 1001 px, 44/32/24 sui tablet, 32/28/22 sui telefoni; ogni titolo li usa, senza `clamp()` propri. Titoli di card ora H3 28/1,3 SemiBold (CTA, modulo, Azienda, servizi); codice prodotto H1 56, titolo prodotto H3 28.
- **Eccezioni dichiarate (etichette, non titoli):** nome nelle card prodotto (Inter 16 Regular, con il codice in Manrope Bold 26 sopra, come nel mockup) e il titolo piccolo delle card laterali dei Contatti (Manrope 17 SemiBold).
- **Da confermare:** nel mockup della scheda prodotto codice e titolo sono più grandi (circa 72/34); ho seguito la regola della tavola (56/28). H2 a 40 px nelle pagine legali è la regola, ma in testi lunghi risulta grande.
- Test nuovo: i token sono 56/40/28 e nessuna regola di titolo imposta una misura propria (tranne le due etichette).

## Confronto home vs mockup approvato e tavola master (tipografia e foto)

Misure sul mockup della home (1671×941) e sulla tavola, confrontate con il sito:
- **Forma dei titoli:** il titolo "per metalli preziosi" è nel mockup più stretto e più compatto del mio (rapporto larghezza/altezza 9,05 contro 9,54 con Manrope Bold senza spaziatura; densità d'inchiostro 0,316 contro 0,281). Corrisponde a Manrope tra Bold e ExtraBold con spaziatura di circa −0,03 em. Nella tavola il campione H1 è altrettanto serrato. **Corretto:** spaziatura −0,03 em sull'H1 e −0,02 em su H2/H3 (prima l'avevo tolta); il peso resta Bold come dice la tavola.
- **Dimensione dell'H1 della home:** nel mockup misura circa 70 px (equivalenti a 1440) con interlinea circa 0,95; la tavola dice 56/1,1. Mockup e tavola non coincidono: **da decidere**.
- **Categorie sotto il hero:** nel mockup icone circa 52 px, etichetta circa 21 px, codice circa 33 px (equivalenti a 1440). Nel sito etichetta e codice (22 e 34 px) erano già allineati; le icone erano a 44 px. *(Correzione: una prima versione di questa nota dava per il sito 28/16/26 px, misure sbagliate.)*
- **Pulsanti e testo del hero:** nel mockup pulsante circa 59 px di altezza con etichetta circa 21 px; il testo introduttivo (circa 20 px) è uguale al sito. Nel sito il pulsante era 52 px con etichetta 16 px (la tavola dice 16 per i pulsanti).
- **Foto:** il mockup ha un rendering a tutto schermo dietro titolo e menu (header trasparente); il sito ha il prodotto ritagliato su fondo chiaro e un header bianco. Il sito mostra 4 punti del carosello, il mockup 3. Mancano "Guarda il video" e le voci Video/Assistenza (pagine rimandate). Il kicker del mockup è in inglese; il sito lo ha in italiano (scelta approvata). Il marchio nel mockup non è quello ufficiale (regola: si usa solo `ItalTherm.svg`).

### Hero della home allineato al mockup (scelta dell'utente)

Decisione: ingrandire il hero come il mockup, titolo ExtraBold, hero a tutto schermo con foto dietro; le altre pagine restano sulla scala della tavola (56/40/28).
- **Fatto (sempre attivo):** H1 del hero 70 px da 1001 px (50 tablet, 34 telefono), Manrope ExtraBold 800, interlinea 1,0, spaziatura −0,03 em; colonna del testo più larga per tenere "per metalli preziosi" su una riga; pulsanti del hero alti 58 px con etichetta 20 px (da 1001 px); icone delle categorie a 52 px. Il peso 800 vale solo per questo titolo (test aggiornati: Manrope 600/700 ovunque, 800 solo per `.hero h1`).
- **Predisposto (attivo solo con `PLACEHOLDERS=1`, poi con le foto vere):** hero a tutto schermo con foto dietro il testo e header trasparente sul hero (diventa bianco allo scorrimento). Senza le foto in alta risoluzione resta il layout con il prodotto a destra.

## Prima foto hero in alta risoluzione: IT.KB

Fornita dal titolare: foto di studio di IT.KB (Sistema automatico per la produzione di lingotti), 2000×1382 su fondo bianco. È la stessa fotografia che il sito già usava per IT.KB, ma quella aveva 1000×1600 con molto bianco attorno.
- **Prima slide della hero** (scelta dell'utente): le slide sono ora IT.KB, IT.GT, IT.CC, IT.AF, IT.GMS (5 slide e 5 puntini). IT.KB non entra nella riga delle quattro categorie sotto la hero (resta IT.CC, IT.GT, IT.AF, IT.GMS come nel mockup).
- File: `assets/img/src/AUTOMATIC-BULLION-BARS-PRODUCTION-SYSTEM-Mod-IT-hero.jpg`, ottimizzato in tre WebP (480/960/1600 px; 12, 30 e 66 KB). È anche l'`og:image` della home. La foto non sostituisce ancora quella nella scheda IT.KB (non richiesto).
- Lighthouse home dopo la modifica: mobile 99, desktop 99–100, CLS 0.
- Test aggiornati (5 slide, IT.KB prima e immagine principale, og:image).

## Foto di dettaglio IT.AF a 2000 px

Il titolare ha inviato due foto di dettaglio di IT.AF (vaschetta di rame nel forno; sportello e vassoio estraibile) a 2000×1333. Sono le stesse due immagini che il sito già usava a 1600×1067: le ho sostituite (stessi nomi file) e rigenerate le versioni WebP; cambia solo la risoluzione, non le immagini. Valgono per la galleria di IT.AF e per il banner Azienda (vaschetta di rame). Non adatte alla hero: primi piani senza la macchina intera e senza una zona libera per il titolo.

## Altre foto in alta risoluzione (IT.MT, IT.AF, IT.CWA)

Cinque foto ricevute dal titolare, tutte versioni ad alta risoluzione di immagini già presenti: IT.MT (due foto, con e senza operatore), IT.AF (foto principale: era 1000×1600 con molto bianco, ora 2000×1552) e IT.CWA (foto principale, inviata in due versioni quasi identiche: ho usato `10.jpg`, la seconda è un duplicato leggermente più largo). Le ho sostituite mantenendo i nomi dei file; cambia la risoluzione (le versioni da 1600 px pesano 66–93 KB), non il contenuto. Sono foto di prodotto su fondo bianco: vanno bene per schede, catalogo e menu, non per la hero a tutto schermo (nessuna zona libera per il titolo).
- **Difetto trovato e corretto:** con la spaziatura stretta ereditata dall'H1, il sottotitolo della scheda prodotto ("Forno di Ricottura in Atmosfera Controllata") aveva le parole troppo vicine. Ora la spaziatura di H2/H3 è −0,01 em (l'H1 resta −0,03 em, misurato sul mockup) e il sottotitolo ha −0,01 em. Test aggiornati.

## Foto più grandi nei riquadri (card, catalogo, menu, schede)

Richiesta: le foto nei box sembravano troppo piccole. Cause: i vecchi file avevano molto bianco attorno alla macchina e i riquadri erano larghi.
- **Ritaglio automatico del bianco in eccesso** (`scripts/optimize-images.mjs`, funzione `trimStudioWhite`): le foto di prodotto su fondo bianco (i quattro angoli bianchi) vengono ritagliate sulla macchina con un margine del 3 %; i dettagli e le foto con sfondo colorato non vengono toccati. Le sorgenti originali restano intatte in `assets/img/src`; il ritaglio avviene solo nella generazione dei WebP.
- **Versione alla larghezza nativa** (fino a 1600 px) quando la foto ritagliata resta sotto i 960 px, così nei riquadri grandi non si ricade sul file da 480 px.
- **Riquadri più alti:** immagine delle card da 1,25:1 a 1,1:1 (margine interno delle card da 16 a 12 px), immagine principale della scheda da 1,18:1 a 1,05:1.
- **Foto ricevute (tutte versioni ad alta risoluzione di immagini già presenti):** IT.MT (foto principale, ritagliata più stretta della precedente, sostituisce quella inviata prima), IT.GMS (foto principale) e i tre dettagli di IT.KB (sportello, piano superiore, pannello comandi). Nessuna è per la hero.
- Ancora a bassa risoluzione e quindi piccole nei riquadri: IT.CC, IT.GT (foto con il carrello e i lingotti), IT.SM, IT.BF, IT.GMB, IT.FM. Servono foto più grandi (almeno 1600 px sul lato lungo).
- Test aggiornati (la miniatura IT.KB da 285 px diventa 250 px dopo il ritaglio).

## Foto IT.KB, IT.BF e IT.CC in alta risoluzione; ottimizzazione immagini

Altre cinque foto del titolare, tutte versioni ad alta risoluzione di immagini già presenti: IT.KB (foto principale, identica a quella messa come prima slide della hero), IT.BF (macchina e pannello comandi) e IT.CC (macchina e dettaglio dei rulli con il filo d'argento). Sostituite mantenendo i nomi dei file. Poiché la foto di IT.KB è la stessa, la prima slide della hero ora usa direttamente la foto del prodotto e ho tolto il file duplicato (`…-hero.jpg`).
- **Peso delle immagini:** la foto di IT.CC è molto dettagliata e a 960 px pesava 157 KB (tetto: 150 KB per la prima card). Lo script abbassa ora la qualità a gradini (mai sotto 62) solo per le versioni fino a 960 px che superano 140 KB. Il test del peso considera le versioni fino a 960 px (le più larghe le scelgono solo i riquadri grandi su schermi molto densi).
- **Nuova versione intermedia da 720 px** (480/720/960/1600): sulle card della home su telefono il browser sceglieva la versione da 960 px (circa 500 KB scaricati subito, in concorrenza con la foto principale); con 720 px la home mobile torna a 98–99 su Lighthouse.
- **Miniature del menu:** `sizes` corretto a 64 px (prima "0px" su telefono, valore non valido, che il browser trattava come larghezza piena).
- Ancora a bassa risoluzione: IT.GT (foto con carrello e lingotti), IT.SM, IT.GMB, IT.FM.

## Foto IT.SM, IT.GMS e IT.MT in alta risoluzione

Cinque foto ricevute, tutte versioni ad alta risoluzione di immagini già presenti:
- **IT.SM:** foto principale (1333×2000) e dettaglio con crogiolo e pinze (2000×1388), sostituite.
- **IT.GMS:** il gruppo con refrigeratore (2000×1440) sostituisce la foto piccola (551×362) nella galleria.
- **IT.MT:** la foto principale (2000×2000) è marginalmente più grande di quella inserita prima (macchina 1037×1801 px contro 1010×1755): sostituita. La foto con l'operatore (2000×1333) è più piccola di quella già in uso (macchina 1630×1333 contro 1926×1575): **non sostituita**.
- Lighthouse: home mobile 99 (tre misure), scheda IT.SM mobile 97, catalogo mobile 95.
- Ancora a bassa risoluzione: IT.GT (foto con carrello e lingotti), IT.GMB, IT.FM, e due miniature di IT.GMS (131×361 e 370×556 px).

## Dettagli IT.MT e IT.CWA

Cinque foto ricevute:
- **IT.MT:** dettaglio della parte superiore con il crogiolo (1600×2000) sostituisce quello a 1280×1600.
- **IT.CWA:** dettaglio della testa di trascinamento con pulegge, due motori, etichette "Line A / Line B" e la bobina di filo di rame (1600×2000): **foto nuova**, aggiunta come terza immagine della galleria. Per aggiungerla ho esteso l'elenco `images` di `content/it/products/it-cwa.json` e `content/en/products/it-cwa.json` (file di contenuto). Attenzione: rieseguendo `scripts/extract-content.py` dal sito originale questa riga va rimessa.
- **Non usate perché già presenti a risoluzione uguale o maggiore:** IT.CWA intera (macchina 1111×1159 px contro 1773×1849 della foto in uso) e due duplicati ridimensionati a 1920 px (dettaglio dei rulli di IT.CC, vaschetta di rame di IT.AF).

Anomalie nei testi originali (non modificati, come da regola di non riscrivere i contenuti estratti): la descrizione di IT.CWA inizia con "ItalTherm, il Forno continuo per ricottura filo ItalTherm Un sistema…" (manca un punto e il nome è ripetuto); la descrizione di IT.GMS inizia in maiuscolo ("SISTEMA AUTOMATICO DI FUSIONE DEI GRANI ItalTherm…") e il suo testo è quasi uguale a quello di IT.GMB.

## Verifica anomalie e foto da migliorare (elenco completo)

**Corretto subito:** la mia funzione dei titoli scriveva "Ad" con la maiuscola ("Forno a Nastro Ad Atmosfera Controllata", "…Trasmissione Ad Ingranaggi") mentre "per" e "con" restavano minuscoli. Ora "ad", "dei", "degli", "delle", "nel", "nella", "sul", "su" restano minuscoli.

**Anomalie nei testi e nelle tabelle originali (NON modificate: servono i dati giusti dal titolare)**
- IT.AF: colonna "ITAF600" senza punto (IT.AF600); "Zona di riscaldamento" vuota ("—"); elenco puntato "…atmosfera protettivaRobusto" (parole attaccate).
- IT.BF: "6o(w)×3o(H)" con la lettera o al posto dello zero; larghezza "sso" (cifre illeggibili) nelle dimensioni; "1448(H)M M" con spazio nell'unità; la riga "Gas protettivo" contiene "880 ° C/80 MIN" (è una temperatura/tempo, non un gas).
- IT.CC: "Tempo di fusione ABOUT 5-6 MINS / ABOUT 15-30 MINS" e altri valori in inglese nella pagina italiana; "ARGON GAS O NITROGENO / ARGON GAS…" in due lingue.
- IT.CWA: descrizione "ItalTherm, il Forno continuo per ricottura filo ItalTherm Un sistema…" (manca un punto, nome ripetuto); "Consumo di gas NITROGENO / NITROGEN 2-3UM" (unità poco chiara); dimensioni e peso nella stessa cella.
- IT.FM e IT.GMB: tabelle quasi identiche (stesse dimensioni 2100×2360×2600, pesi 330/350/380 kg e tempi), probabile copia; IT.GMB e IT.GMS: primo paragrafo identico, in maiuscolo ("SISTEMA AUTOMATICO DI FUSIONE DEI GRANI…").
- IT.GMS: pesi 230 / 250 / 380 kg (salto anomalo per il modello da 15 kg).
- IT.GT: stessa potenza (30 kW), peso (230 kg) e dimensioni per i tre modelli da 20, 30 e 50 kg (da verificare).
- IT.KB: IT.KB08 senza potenza ("—"); "Capacità dello stampo" solo per IT.KB02.
- IT.MT e IT.SM: stessi testi, potenze, pesi, dimensioni e tempi; il testo dice "da 1 kg a 15 kg" ma le tabelle partono da 6 kg (IT.MT) e 5 kg (IT.SM); "800×700×1050 M M" in IT.MT.
- Tutte le tabelle mescolano italiano e inglese ("VOLTAGGIO/ VOLTAGE", "ABOUT…MINS"): è così nel sito originale.
- Home italiana: i testi delle quattro tessere servizio ("ItalTherm Mesh Belt Heat Treatment…", "Gear-Driven Tilting Metal Melting Furnace") e le relative pagine servizio sono in inglese anche in italiano (non tradotti nell'originale).
- Contatti: "Telefono : +39 0575 802485" con spazio prima dei due punti (anche in inglese: "Phone :").
- Indirizzo e telefono: il sito (dati originali) riporta "Viale S. Maria delle Vertighe, 50/B, 52048 Monte San Savino (AR)" e +39 0575 802485; il mockup mostra un indirizzo e un numero diversi (+39 0575 810487) e la tavola un altro ancora. Non usati: i recapiti dei mockup non sono verificati.

**Foto da migliorare (per sezione)** — dimensioni dopo il ritaglio automatico del bianco
- Foto principale (appare nelle card del catalogo e della home, nel menu, nella prima immagine della scheda): IT.GT 1031×675 (la più piccola; foto larga con carrello e lingotti); IT.GMB 906×864; IT.FM 1133×1062; IT.SM 838×1575 (ritaglio stretto e alto: nel riquadro la macchina resta piccola); IT.BF 1944×884 (forma lunga 2,2:1, nel riquadro riempie metà altezza).
- Tessere "servizi" della home: usano la foto principale di IT.BF, IT.CWA, IT.AF e IT.GT; la più debole è IT.GT.
- Gallerie: IT.CWA [2ª] 588×392; IT.GMS [3ª] 370×556 e [4ª] 131×361; IT.KB [2ª] 250×192; IT.FM e IT.GT hanno una sola foto.
- Hero e banner di sezione (Catalogo, Azienda, Contatti): ancora da fornire (foto emozionali larghe).

## Correzione dei refusi sicuri, traduzione dei servizi e documento per il titolare

- **Refusi corretti** (aggiunti alle regole di `scripts/extract-content.py` e registrati in `content/corrections.json`, che ora ha 181 voci; verificato rieseguendo lo script su una copia: il risultato coincide con il contenuto): «1050 M M» e «(H)M M» → «MM» (IT.MT e IT.BF, IT/EN); colonna «ITAF600» → «IT.AF600»; in IT.AF «protettivaRobusto / Design e funzionalità…» → «protettiva / Robusto design e funzionalità…» (in inglese «AtmosphereRobust / Design and…» → «Atmosphere / Robust Design and…»); in IT.CWA «ItalTherm Un sistema» → «ItalTherm. Un sistema» (inglese: tolto il nome ripetuto e aggiunto il punto); «Telefono :» / «Phone :» → «Telefono:» / «Phone:». Nessun numero e nessun dato tecnico è stato modificato.
- **Traduzione italiana dei servizi** (BOZZA mia, da far controllare): titoli, descrizioni, elenchi e intestazioni delle 4 pagine servizio (`content/it/services/*.json`), che prima erano in inglese anche in italiano. Titoli: «Forno ribaltabile per fusione metalli a ingranaggi», «Forni di ricottura ItalTherm», «Forno continuo di ricottura filo ItalTherm», «Forno per trattamento termico a nastro a rete ItalTherm». Tolti gli asterischi residui dall'estrazione («*Key Features»). Gli indirizzi (slug) delle pagine non cambiano. **Attenzione:** rieseguendo `scripts/extract-content.py` la traduzione e la terza immagine di IT.CWA vanno rifatte, perché lo script rigenera i file dai testi originali.
- **Documento per il titolare:** `docs/VERIFICHE_PER_IL_TITOLARE.md` (e una pagina condivisibile) con i 34 punti da confermare: dati tecnici, incoerenze tra servizi e schede, recapiti, testi scritti da me, foto da fornire. Incoerenze trovate tra pagine servizio e schede: «10-50 kg» contro 20-50 kg (IT.GT), 300-800 °C contro 1000 °C (IT.CWA), 300-1200 °C contro 1000 °C (IT.BF); le «applicazioni tipiche» del forno a nastro (SMT, LED, automotive, fotovoltaico) non riguardano i metalli preziosi.

## Dati corretti dalle schede PDF dei prodotti

Il titolare ha inviato le schede PDF (16 file, 10 prodotti diversi: ripetute più volte; manca IT.SM). Le tabelle sono immagini, tranne IT.GT, IT.KB e una versione di IT.FM: le ho lette a vista. **Sette dati del sito erano sbagliati rispetto alle schede e sono stati corretti** (in `scripts/extract-content.py`, tabella `DATASHEET`, registrati in `content/corrections.json`; IT/EN):
- **IT.GT50:** potenza 35 KW (non 30) e peso 250 KG (non 230). GT20 e GT30 coincidono.
- **IT.FM:** potenze 30 / 45 / 75 KW (non 20 / 30 / 35).
- **IT.KB04:** potenza 45 KW (non 35).
- **IT.CC05:** velocità di colata 10-20 CM/M (non 0-20).
- **IT.CWA:** consumo di gas «2-3L/M» (non «2-3UM»).
- **IT.BF:** camera di riscaldamento 1000(L)×60(W)×30(H) MM e dimensioni 3970(L)×550(W)×1448(H) MM («6o», «3o» e «sso» erano 60, 30 e 550).
- **IT.AF:** zona di riscaldamento 400×300×150 MM (AF400) e 600×300×150 MM (AF600): nella scheda il testo è bianco quasi invisibile, quindi **da confermare**.
Confermati identici alle schede: IT.AF (altre righe), IT.GMB, IT.GMS, IT.MT. Restano così nelle schede PDF stesse (quindi non sono errori del sito): FM e GMB con dati uguali, GMS con 380 kg, GT con stesse dimensioni, IT.BF «Gas protettivo 880°C/80MIN», KB08 senza potenza, titolo «Mod IT.BK». Il documento `docs/VERIFICHE_PER_IL_TITOLARE.md` è stato aggiornato.

## Verifica completa IT/EN contro il sito online (4 dicembre)

**Lingua predefinita:** aprendo il dominio ora il server risponde con un reindirizzamento 301 diretto da `/` a `/en/` (prima c'era solo una pagina di scelta lingua con refresh lato client). Regola in `server/.htaccess.tpl`, un solo passaggio da qualsiasi schema/host (http, www); testata in `tests/seo.test.mjs`. La pagina di scelta resta come riserva per server che ignorano le regole.

**Confronto con https://ital-therm.it/** (38 pagine scaricate, 4.245 righe): il contenuto online coincide con la copia da cui è stato estratto; ogni riga di testo è presente nella pagina corrispondente del nuovo sito. Differenze solo volute: servizi tradotti in italiano, refusi e dati corretti (schede PDF), e il testo segnaposto «Lorem Ipsum» online in una pagina servizio, non riportato.

**Indirizzi del sito vecchio:** controllati 73 indirizzi della mappa online. Mancavano 33 reindirizzamenti, ora aggiunti: il nuovo indirizzo inglese di IT.CWA (`/product/continuous-wire-annealing/`, il precedente era `anealing`), le 22 pagine «tag» dei prodotti (EN e IT, ognuna porta al prodotto) e gli 11 PDF delle schede nel vecchio percorso `wp-content/uploads/...` (ora vanno a `/assets/docs/<prodotto>.pdf`). Risultato: 73 su 73 portano a una pagina esistente, in un solo passaggio.

**Controlli tecnici sul sito costruito:** 4.483 riferimenti (link, immagini, script, ancore) su 44 pagine, 0 rotti; nessuna immagine senza `alt`; 21 coppie di pagine IT/EN con la stessa struttura e `hreflang` reciproci corretti (4 scarti spiegati sotto); un solo titolo duplicato («Cookie policy | ITALTHERM», uguale in IT e EN); titoli e descrizioni presenti e di lunghezza adatta; sitemap EN/IT con 21 pagine ciascuna.

**Differenze tra italiano e inglese nei testi originali (non è la stessa pagina tradotta):**
- **Azienda:** l'inglese è una versione breve (171 parole) dell'italiana (353). L'italiano ha frasi che l'inglese non ha: «Frequenza adattiva…», «isolamento multistrato **brevettato** della bobina», «Supporto tecnico specializzato…», e l'ultimo elenco «Perché scegliere» è diverso. Anche il paragrafo iniziale e il testo introduttivo differiscono.
- **IT.CWA:** descrizione italiana tradotta male dall'inglese («raffreddamento rapido **dell'acqua**» invece di «in acqua», «**colori** brillanti» invece di «superfici brillanti», «ItalTherm, il Forno continuo per ricottura filo ItalTherm» con il nome ripetuto). In inglese la frase «for bright, / oxide-free results» è spezzata su due righe (due paragrafi).
- **IT.CC (EN):** riga finale spuria «ItalTherm CONTINUOUS CASTING METAL MELTING FURNACE :» nella scheda Descrizione.
- **Contatti:** il modulo italiano nell'originale chiedeva «Azienda» e aveva un CAPTCHA, quello inglese no (ora il campo Azienda è facoltativo in entrambe le lingue); indirizzo «50/b» in inglese e «50/B» in italiano.
- Titoli delle pagine servizio e indirizzi italiani con parole inglesi (`/it/servizi/gear-driven-…`): il titolo ora è tradotto, l'indirizzo no (cambiarlo richiederebbe un nuovo reindirizzamento).

**Ortografia:** letto l'elenco delle parole rare di tutte le pagine italiane e inglesi: nessun refuso nuovo. Ortografia inglese uniformata all'americano nei miei testi (privacy: «authorized», «behavior»; etichetta «Catalog»), come i testi originali («aluminum», «optimized»).

### Refusi sicuri corretti dopo la verifica (4 dicembre)
IT.CC (EN): tolta la riga finale spuria «ItalTherm CONTINUOUS CASTING METAL MELTING FURNACE :». IT.CWA (EN): riunita la frase «for bright, oxide-free results» spezzata su due paragrafi. Contatti (EN): indirizzo «50/b» → «50/B». Regole in `scripts/extract-content.py` (`apply_text_fixes`, `RULES`) e voci in `content/corrections.json`. Restano da decidere: descrizione italiana di IT.CWA e pagina Azienda inglese.

### Descrizione italiana di IT.CWA e pagina Azienda inglese (4 dicembre)
- **IT.CWA (IT):** riscritta la descrizione tradotta male dall'inglese. Corretti tre errori: nome ripetuto («ItalTherm, il Forno continuo per ricottura filo ItalTherm»), «raffreddamento rapido *dell'acqua*» → «in acqua», «*immersione* controllata» (era «controlled soaking») → «mantenimento controllato», e «*colori* brillanti» → «superfici brillanti». Testo ora: «Forno continuo per ricottura filo ItalTherm. Un sistema ad alta precisione per la ricottura continua di fili di metalli preziosi, che offre riscaldamento uniforme, mantenimento controllato, raffreddamento rapido in acqua, tensione servo-regolata e un'atmosfera protettiva ricca di idrogeno per superfici brillanti e risultati privi di ossidi.» Regole in `scripts/extract-content.py`.
- **Azienda (EN):** la pagina inglese originale era un riassunto breve; ora è la traduzione del testo italiano, sezione per sezione (stessi paragrafi e stesso numero di punti elenco: 5 / 3 / 3 / 4). È una **bozza mia da far controllare**. Il testo italiano contiene affermazioni da confermare con il titolare, ora presenti in entrambe le lingue: «isolamento multistrato **brevettato** della bobina» (patented multilayer coil insulation), «+30% di velocità», «Frequenza adattiva», «funzionamento 24/7». Se il brevetto non esiste va tolto in italiano e in inglese (punto 5 in `docs/VERIFICHE_PER_IL_TITOLARE.md`). Implementato come `ABOUT_EN` in `scripts/extract-content.py` (lo script lo riapplica dopo la rigenerazione); voce in `content/corrections.json`.
- Parità IT/EN: 21 coppie su 21 con la stessa struttura, tranne il modulo contatti (il testo introduttivo italiano ha un paragrafo in meno, come online).

## Moduli di invio: prova completa e correzione di un errore grave (4 dicembre)

**Errore trovato e corretto:** `contact_send_mail()` passava a `mail()` le intestazioni come elenco di righe «Nome: valore». Da PHP 7.2 un elenco deve essere associativo, quindi su PHP 8 `mail()` lanciava «Header name cannot be numeric» e il modulo rispondeva sempre «Non è stato possibile inviare la richiesta», **senza mai inviare l'email** (i test usavano un invio finto e non lo vedevano). Ora le intestazioni sono una stringa separata da CRLF. Nuovo test (`tests/contact-php.test.mjs`) che chiama davvero `mail()` con un sendmail finto: fallisce senza la correzione, passa con.

**Prova end-to-end** (PHP 8.3 con server integrato e sendmail finto che salva le email), 12 casi: valido EN con azienda, telefono e prodotto (200, email con Reply-To del visitatore e oggetto «[ital-therm.it] Request from Mario Rossi – IT.CC»); valido IT senza azienda; email diverse, consenso mancante, messaggio corto, telefono non valido (422 con messaggio nella lingua giusta); honeypot (finto successo, nessuna email); GET (405); tentativo di header injection nel nome (rifiutato); invio senza JavaScript (303 verso `?sent=1#st-ok` / `?error=1#st-err`); quarta richiesta dallo stesso IP in un'ora (429).
**Prova nel browser** (IT e EN): invio vuoto bloccato dal browser sul primo campo; email diverse → errore sul campo; invio valido → messaggio di conferma nella lingua giusta e campi svuotati; il pulsante «Richiedi un preventivo» della scheda prodotto apre il modulo con il prodotto preselezionato.

**Da verificare sul server vero (non provabile qui):** (1) che l'hosting abbia `mail()`/sendmail attivo e accetti il parametro `-f no-reply@ital-therm.it`; (2) SPF e DKIM del dominio per il mittente `no-reply@ital-therm.it`, altrimenti le email possono finire nello spam; (3) che le richieste arrivino a `info@ital-therm.it` (fare un invio di prova dopo la pubblicazione); (4) la cartella temporanea per il limite di richieste deve essere scrivibile (o impostare `ITALTHERM_RATE_DIR`).

**PDF delle schede:** i PDF forniti dal titolare sono identici byte per byte a quelli già nel sito (`assets/docs`): nessuna sostituzione necessaria (quanto detto prima sui «PDF vecchi» era sbagliato). Due file forniti sono varianti più vecchie e non usate: un IT.FM più piccolo (325 KB; il sito usa quello da 1,9 MB) e un IT.AF diverso (21,1 MB; il sito usa quello da 21,4 MB). IT.SM (34 MB) e IT.AF (21 MB) sono molto pesanti da scaricare: conviene comprimerli. Il PDF di IT.SM, letto, coincide con il sito ed è identico a IT.MT.

## Prima pagina: sempre la versione inglese, senza scelta (4 dicembre)
Tre livelli, tutti verificati: (1) **server Apache:** `/` → 301 diretto a `/en/` (già presente, un solo passaggio da qualsiasi schema/host); (2) **riserva statica** `index.html` (host senza regole di reindirizzamento, o file aperti dal disco): non c'è più la pagina di scelta lingua, solo un reindirizzamento immediato a `en/` (meta refresh + script, percorso relativo; canonical e hreflang x-default restano `/en/`); (3) **pacchetto zip:** `index.html` apre `en/index.html`, l'elenco delle pagine è in `pagine.html`. Il cambio lingua IT | EN resta nell'intestazione di ogni pagina. Test aggiornati.

## PDF delle schede: da 62 MB a 3,7 MB, senza perdite (4 dicembre)
Le schede erano appesantite da dati privati di Adobe Illustrator (`PieceInfo`, pagina di lavoro nascosta) che non servono alla lettura né alla stampa: IT.SM 34 MB → 223 KB, IT.AF 21 MB → 419 KB, le altre 9 da 1,2–1,9 MB → 170–480 KB. Rimossi solo quei dati e ricompattato il file: immagini e testo non sono toccati. Verifica su tutti gli 11 file: 1 pagina, testo estratto identico, pagina resa a 110 dpi identica pixel per pixel. Gli originali restano nella cronologia git (e sul sito attuale). Se il titolare modifica una scheda in Illustrator, conviene salvarla senza "Conserva funzionalità di modifica di Illustrator".

## Mittente delle email del modulo: info@ital-therm.it (4 dicembre)
Su richiesta le email del modulo contatti escono ora da `info@ital-therm.it` (prima `no-reply@`), con `-f info@ital-therm.it` come mittente della busta. Reply-To resta l'indirizzo di chi scrive. SPF/DKIM vanno quindi verificati per `info@`, che deve esistere come casella sul dominio. Nota: mittente e destinatario coincidono, quindi alcuni provider possono segnalare il messaggio come sospetto se SPF/DKIM non sono a posto: prova di invio indispensabile dopo la pubblicazione.

## Cartella release/ nel repository (4 dicembre)
`dist/` è output di build e resta fuori da git (per questo non si trovava su GitHub). Aggiunta `release/` = copia di `dist/` pronta da caricare sull'hosting (182 file, ~12 MB, `.htaccess`, `contact.php` e `contact-lib.php` inclusi), con `LEGGIMI-CARICAMENTO.txt`. Si rigenera con `npm run release`.

## Confronto con il sito online (18 dicembre)
Nuovo documento `docs/CONFRONTO_SITO_ONLINE.md` (71 pagine online confrontate con il nuovo sito). Unica correzione: titolo sezione servizi della home italiana "Services" → "Servizi" (`content/it/pages.json`; se si rigenera con l'estrattore va rifatta). `release/` rigenerata.

## Home e Contatti: testi dal sito online riportati (18 dicembre)
- **Home (en/it):** le 4 schede dei servizi mostrano la prima frase della pagina servizio (come l'anteprima del sito online, che però era troncata a metà frase), limitata a 4 righe; `src/lib/views.mjs`, `assets/css/site.css` (`.svt p`).
- **Contatti (en/it):** aggiunta la frase introduttiva originale ("Please complete the form (required)…" / "Si prega di compilare il modulo (obbligatorio)…") come campo `intro` di `content/*/pages.json`, mostrata sopra il testo già presente nel riquadro del modulo.
- **Azienda inglese:** non aggiunto l'elenco puntato online: le stesse informazioni sono già nel testo allineato all'italiano (corretto quanto scritto in `docs/CONFRONTO_SITO_ONLINE.md`).

## Rimossi 4 file .whl finiti nel repository per errore (19 dicembre)
Quattro pacchetti Python (`lxml`, `packaging`, `pikepdf`, `pillow`, ~15 MB) erano finiti nella radice del repository per un `pip download` di prova. Rimossi e aggiunto `*.whl` a `.gitignore`. Nessun effetto sul sito.

## Renderer PHP per hosting senza Node + correzione etichetta pallini hero (20 dicembre)
- **Nuovo `server/app/Render/*.php`** (namespace `Italtherm\Render`, PHP >= 8.1, senza Composer): port 1:1 del renderer Node. `Site::build($bundle, $root, $now)` restituisce `percorso => contenuto` di tutto ciò che `build.mjs` scrive in `dist/` tranne `assets/` e `contact*.php`. `Site::bundleFromFiles('content')` costruisce il bundle dai JSON. Template copiati in `server/app/templates/` (`head.html`, `htaccess.tpl`): vanno tenuti allineati a `templates/head.html` e `server/.htaccess.tpl` (lo verifica `tests/php-render.test.mjs`).
- **Test**: `php tests/php/golden.php dist` confronta byte per byte l'output PHP con quello Node (51 file, 0 differenze); `tests/php-render.test.mjs` lo esegue in `npm test` (saltato se manca `php`). `build(outDir)` accetta ora una cartella di destinazione (default `dist/`).
- **Errore corretto (Node)**: nella home i pallini del carosello hero avevano `aria-label="undefined IT.KB"` perché la prima slide ha `cat: "prod"`, che non esiste in `strings.cats`. Ora usa `t.cats[cat] ?? t.filters[cat]` ("Production systems IT.KB" / "Sistemi di produzione IT.KB"); `src/lib/views.mjs` e port PHP.

## Traduzioni e correzioni in vista del back office (20 dicembre)
- **Home italiana, sezione «Servizi»**: i 10 blocchi di testo erano rimasti in inglese (non visibili sul sito, ma comparivano nel back office). Sostituiti con i testi italiani già presenti nelle pagine servizio. Nessun testo nuovo inventato.
- **Meta description italiane (Home, Azienda, Prodotti)**: contenevano testo "incollato" dal vecchio sito (`ITALTHERMTecnologie Avanzate…`, elenchi di titoli senza spazi). Sostituite con la traduzione italiana delle descrizioni inglesi, già corrette. Il sito pubblico già scartava quei testi; ora il campo è pulito nel pannello.
- **Verifica traduzioni (script IT↔EN)**: restano uguali nelle due lingue solo dati tecnici bilingue per origine («TEMPO DI FUSIONE/ MELTING TIME»), indirizzi di foto/PDF, indirizzo aziendale e slug: non sono mancanze. Struttura diversa tra IT ed EN nei moduli (16/19/20 etichette) e un blocco in più nella pagina Contatti: derivano dal sito originale, da non toccare senza il titolare.

## Pagine personalizzate e nuovi blocchi (20 dicembre)
- Ogni slug di `pages.json` diverso da home/about/products/contact/privacy/cookies diventa una pagina generica `/<lang>/<slug>/` (solo nelle lingue in cui esiste); campo opzionale `menu_label` = voce di menu tra Prodotti e Contatti (header, drawer, footer).
- Nuovi blocchi `image`, `table`, `cta`, `quote` (stile `blk-*` in coda a `site.css`); i blocchi sconosciuti o incompleti non producono più errore ma nessun output. Livelli `h` 2-5 rispettati solo nelle pagine personalizzate.
- Port PHP allineato; fixture `tests/php/fixtures/custom-pages.json` per il golden con pagine personalizzate.

## Back office: errori trovati e corretti durante i test (20 dicembre)
- **Redirect nel pannello**: l'espressione regolare che controlla l'indirizzo di destinazione conteneva il carattere `#` usato anche come delimitatore, quindi **ogni** redirect veniva rifiutato ("Indirizzi non validi"). Corretto (`server/app/src/Admin.php`).
- **Editor ad albero (sezioni/blocchi)**: su una pagina senza sezioni il pulsante «+ Aggiungi» inseriva una semplice stringa invece di una sezione (la pagina risultava corrotta). Ora l'editor conosce la radice (`data-root`) e usa il modello giusto; cambiando il tipo di blocco si carica il modello dei campi (immagine, tabella, pulsante, citazione…).
- **Elimina pagina**: il pulsante usava un gestore `onclick` bloccato dalla Content-Security-Policy; ora usa `data-confirm`.
- **Stato predefinito delle pagine nuove**: «Pronta» (prima «Bozza» → non venivano pubblicate senza che l'utente capisse perché).
- **Archivio richieste**: `contact.php` ora salva ogni richiesta valida nel database (non quelle del campo trappola anti-spam), solo se il pannello è installato; l'email resta il canale principale.
- **Contatore visite**: disattivato di default; si attiva da Statistiche (aggiunge `assets/js/hit.js` alle pagine alla pubblicazione). **Da fare prima di attivarlo**: l'informativa privacy/cookie dichiara «nessuna analisi statistica» e va aggiornata dal titolare/consulente.
- `package.json`: lo script `release` ora assembla anche `_app/`, `admin/`, `hit.php`, i contenuti di partenza e il codice di installazione (`scripts/assemble-release.mjs`).

## Back office: correzioni dalla revisione di sicurezza (20 dicembre)
- **Redirect/.htaccess**: il «vecchio indirizzo» dei prodotti, servizi e pagine ora accetta solo percorsi semplici (prima un a-capo poteva inserire direttive Apache); `Redirects::rule()` elimina i caratteri di controllo; l'unione del blocco PHP di cPanel in `.htaccess` conserva solo le righe dei gestori PHP.
- **Redirect nel pannello**: riservati agli amministratori, destinazione solo interna al sito (niente più reindirizzamenti verso siti esterni), vietato `/admin` e `/_app` come origine.
- **Contatore visite**: conta solo se attivato e solo per pagine realmente pubblicate (niente righe a caso nel database).
- **Esportazione CSV richieste**: neutralizzate le celle che iniziano con `= + - @` (formule in Excel).
- **assets/.htaccess** (nuovo, nel pacchetto): nessun file `.php` eseguibile dentro `assets/`. Lo script di assemblaggio esclude `config.php`, `.bak`, `.sqlite` dal pacchetto.
- `Store::savePage` valida lo slug anche per l'importazione zip.

## Sito indipendente dal dominio, tutto in un'unica cartella (20 dicembre)
- Nessun dominio scritto nel `.htaccess`: i reindirizzamenti usano l'host richiesto (`RewriteRule ^ - [E=ITHOST:%1]`, host senza `www`, un solo salto). Verificato su Apache 2.4 reale con host diversi, www, http/https dietro proxy.
- Indirizzo del sito nelle pagine (canonical, sitemap, dati strutturati): impostazione «Indirizzo pubblico», **vuoto = automatico** (indirizzo da cui si preme Pubblica). Il wizard di installazione pubblica il sito da solo a fine procedura.
- Sito di prova nascosto ai motori di ricerca di default (spunta in wizard/Impostazioni); destinatario e mittente del modulo contatti configurabili (default `info@ital-therm.it`).
- Il limite anti-spam del modulo contatti salva i suoi file in `_app/var` (cartella del sito) invece che nella cartella temporanea di sistema.
- `npm run release` costruisce il pacchetto con `NOINDEX=1` (`NOINDEX=0 npm run release` per il sito pubblico senza back office).
- Test `.htaccess` e simulatore aggiornati alle nuove regole (185 test ok, golden PHP 0 differenze).

## Panoramica con statistiche, changelog nella barra laterale (20 dicembre)
- **Panoramica** rifatta con schede: visite 30/7 giorni e oggi (con variazione sul periodo precedente), richieste nuove, prodotti pubblicati, traduzioni da completare, pagine/servizi, foto, ultima pubblicazione; grafico visite 30 giorni, ripartizione EN/IT, **prodotti più visitati**, pagine più visitate, ultime richieste, ultime modifiche. I dati di visita compaiono se il contatore è attivo (Statistiche).
- **Barra laterale in basso a sinistra**: utente collegato, ruolo, **ultima modifica (chi, quando)** e link al **Changelog** (la voce «Cronologia» del menu si chiama ora «Changelog»; mostra utente, data/ora e permette il ripristino).

## Favicon, titoli schede, revisione cookie/GDPR (20 dicembre)
- **Favicon ItalTherm** nel back office (login, tutte le pagine, wizard) e nel sito: aggiunto `/favicon.ico` (16/32/48 px) nella radice, oltre a `favicon.svg` e `apple-touch-icon`; prima il back office non aveva nessuna icona e i browser cercavano un `/favicon.ico` inesistente (errore 404).
- **Titolo della scheda nel back office**: «Back office · <pagina> · ItalTherm» (login e wizard compresi).
- **Avviso cookie**: aggiunto il link alla *cookie policy* accanto a quello dell'informativa privacy (il testo è corretto: solo un cookie tecnico `it_notice`, mappa caricata al clic, nessun consenso richiesto). Esito della revisione: nessun banner con accetta/rifiuta necessario finché non si attivano strumenti non tecnici.
- Anomalia: informativa e cookie policy dicono «nessuna analisi statistica»; se si attiva il contatore visite vanno aggiornate prima (il contatore non usa cookie e non salva l'IP).
- Nuovo `docs/STANDARDS.md`: regole comuni (GDPR/Italia, SEO, design, accessibilità, responsabilità) per tutti i siti; richiamato in `CLAUDE.md`.


## Banner privacy/cookie a due livelli, compatibilità PHP 8.0 (20 dicembre)
- **Banner**: ora spiega in primo piano cookie (solo `it_notice`, tecnico, 180 giorni), uso dei dati del modulo di contatto, mappa (solo al clic) e diritti/reclamo al Garante, con tendina «Come trattiamo i tuoi dati» e link a informativa e cookie policy; pulsante «OK, ho capito» / «OK, understood». IT e EN.
- **Errore trovato (mio)**: l'informativa diceva «il sito non ha un database», ma le richieste sono archiviate anche nel database del back office. Testo «Conservazione» corretto in IT e EN (anche in `content/*/legal.json`); sul sito già installato si aggiorna da solo una volta all'apertura del back office (poi basta Pubblica). Il tempo massimo di conservazione non è fissato: da decidere con il titolare.
- **Errore «syntax error, unexpected identifier "string"» in pubblicazione**: il generatore usava funzioni di PHP 8.1 (`readonly`, tipo `never`, `array_is_list`) e il server è PHP 8.0. Sostituite; ora serve PHP 8.0 o superiore (wizard e guide aggiornati).

## Controllo completo del sito e moduli collegati alla pagina (22 dicembre)
- **Controllo IT/EN**: 42 pagine online tutte raggiungibili, nessun collegamento rotto, nessuna immagine mancante, nessun errore nella console.
- **Modulo in ogni scheda prodotto** (11 prodotti, IT e EN): già riferito al prodotto. «Richiedi un preventivo» e «Richiedi informazioni» portano lì. **Errore trovato**: prima «Richiedi informazioni» apriva il modulo generico perdendo il prodotto.
- **Servizi**: i pulsanti delle 4 pagine aprono il modulo contatti indicando il servizio (`?service=`). Prima non veniva indicato.
- **Email a ItalTherm in italiano**, con prodotto, servizio, pagina del modulo e lingua del cliente (prima era in inglese). Oggetto: `[ItalTherm] Richiesta da …`.
- **Email di conferma al cliente** nella sua lingua: non ripete il testo del modulo (altrimenti il modulo potrebbe essere usato per spedire messaggi a terzi), massimo una all'ora per indirizzo; si disattiva in Impostazioni.
- **Errori trovati e corretti**: un prodotto o servizio aggiunto dal back office non compariva nell'email; dopo l'invio restava scritto «Richiesta per: …» anche con il modulo svuotato e il pulsante perdeva la freccia; cambiando prodotto nel menu la riga non si aggiornava; senza JavaScript si torna ora alla pagina di partenza.
- **Refusi nelle tabelle** (IT e EN, verificati sui PDF): IT.GMB parentesi non chiuse in «Potenza» e «15 K» → «15 KG»; IT.FM «EQUIPPE» → «EQUIPPED»; IT.FM, IT.MT, IT.SM «MAX TEMPERATUR» → «MAX TEMPERATURE». Etichette bilingui e valori lasciati come sono (deciso).
- **Informativa privacy** IT/EN: aggiunti servizio, pagina del modulo ed email di conferma.
- Sul sito già installato, refusi e informativa si aggiornano da soli all'apertura del back office; poi va premuto **Pubblica**.
- **Non modificato**: titolo di IT.GT troncato con «…», PDF unico per le due lingue, limite di 3 richieste all'ora per indirizzo IP.

## Email dei moduli con grafica ItalTherm (22 dicembre)
- **Notifica all'azienda e conferma al cliente (IT/EN)** ora hanno logo, colori del sito e pulsanti (Rispondi, Chiama, Apri nel back office / Chiamaci, WhatsApp). Senza foto del prodotto (deciso). Ogni email contiene anche la versione in solo testo.
- Il logo viaggia dentro l'email: aprendola non si contatta alcun sito. I testi scritti dal cliente non possono inserire codice.
- I collegamenti usano l'indirizzo registrato quando si preme **Pubblica**: prima della prima pubblicazione dopo l'aggiornamento non compaiono.
- **Refuso trovato e corretto**: titolo della tabella inglese di IT.MT «TILT/NG … MELT/NG» → «TILTING … MELTING» (letto solo dagli screen reader). Sul sito già installato si aggiorna all'apertura del back office.

## Istruzioni di caricamento corrette (22 dicembre)
- **Errore trovato e corretto**: `LEGGIMI-CARICAMENTO.txt` nello zip completo era rimasto alla versione senza back office (non nominava `_app`, `admin` e il pulsante Pubblica). Ora distingue aggiornamento e prima installazione.

## Sito definitivo su ital-therm.it: statistiche, consensi, copia nascosta, indicizzazione (22 dicembre)
- **Pacchetto per il sito definitivo**: `npm run release` ora produce pagine indicizzabili (`NOINDEX=1` solo per una copia di prova). Il wizard propone «Sito di prova» solo se l'indirizzo non è ital-therm.it; la Panoramica avvisa se il definitivo è nascosto a Google o se una copia è visibile.
- **Statistiche dettagliate** (Statistiche): visite, pagine, canali, siti di provenienza, campagne, paesi, pagine di ingresso, passaggi tra pagine, azioni, dispositivi, schermo, browser, sistema, lingua, orari, CSV. Totali anonimi per tutti (nessun cookie, IP non salvato); percorso della singola visita solo con consenso. Conservazione: 90 giorni i percorsi, 25 mesi i totali.
- **Avviso «Accetta / Rifiuta»** con pulsanti uguali e «Preferenze cookie» nel footer; la revoca cancella la visita. Informativa e cookie policy (IT/EN) si aggiornano da sole alla pubblicazione in base all'interruttore delle statistiche.
- **Moduli**: casella obbligatoria con richiesta esplicita («Ho letto e accetto l’informativa privacy e autorizzo il trattamento…»); accettazione con data nell'email all'azienda, frase nella conferma al cliente, riga nell'archivio Richieste.
- **Copia nascosta** delle richieste (Impostazioni e wizard): invio separato, il destinatario non la vede; arriva anche se la casella principale rifiuta il messaggio. L'informativa cita l'assistenza tecnica tra i destinatari.
- **Conferme al cliente**: una per richiesta, massimo tre all'ora per indirizzo (prima una).
- **Errori trovati e corretti**: il contatore era acceso sul sito di prova mentre l'informativa diceva «nessuna analisi statistica»; in Panoramica «Visite» contava le pagine viste (ora «Pagine viste»); l'archivio Richieste indicava sempre info@ital-therm.it anche con un altro destinatario.
- **Da validare** con il titolare o un consulente: testi privacy, tempi di conservazione, nomina a responsabile del trattamento di chi riceve la copia.

## Correzioni dopo la messa online (22 dicembre)
- **Errore corretto**: `/admin/` e `/admin/install/` rispondevano 403 e si aprivano solo scrivendo `index.php`. La regola generale `DirectoryIndex index.html` valeva anche lì; ora `admin/.htaccess` indica `index.php`.
- **Errore corretto**: zip caricati nella cartella, `LEGGIMI-CARICAMENTO.txt` e `GUIDA-BACKOFFICE.md` erano scaricabili da chiunque; ora sono bloccati (dopo «Pubblica»).
- **Errore corretto**: `/admin` senza barra finale rispondeva ancora 403 (la barra veniva aggiunta solo sotto `/en` e `/it`); ora porta a `/admin/`.
