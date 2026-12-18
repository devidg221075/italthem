# Confronto tra il sito online (ital-therm.it) e il nuovo sito

Data: 18 dicembre. Metodo: scaricate tutte le 71 pagine della sitemap online (sito ancora quello vecchio), estratto il testo di ogni pagina e cercato ogni blocco di testo nella pagina corrispondente del nuovo sito (italiano con italiano, inglese con inglese). Le differenze sono sotto, divise per tipo.

## 1. Pagine: cosa corrisponde a cosa
| Online (71 indirizzi) | Nuovo sito |
|---|---|
| Home `/` e `/it/` | `/en/` e `/it/` (la radice `/` apre subito l'inglese) |
| Azienda: `/italtherm-is-an-italian-company…` e `/it/chi-siamo/` | `/en/about-us/` e `/it/chi-siamo/` |
| Contatti: `/contact-us/` e `/it/contattaci/` | `/en/contact/` e `/it/contatti/` |
| 11 schede prodotto per lingua (22) | 11 + 11, stessi modelli IT.AF … IT.SM |
| 4 pagine servizi per lingua (8) | 4 + 4 |
| Catalogo `/shop/`, `/product-category/ital-therm/` e versioni `/it/` | `/en/products/` e `/it/prodotti/` (reindirizzamento dai vecchi indirizzi) |
| 22 pagine "tag" prodotto | reindirizzate alla scheda del prodotto |
| 9 PDF in `wp-content/uploads` | `assets/docs/<modello>.pdf` (reindirizzati; identici nel contenuto, ora molto più leggeri) |
| (non esistono) | Privacy e Cookie policy in italiano e inglese (bozze da far rivedere), pagina 404 |

Online l'indirizzo `/it/product-category/ital-therm/` mostra "Oops! Page Not Found": sul nuovo sito il catalogo italiano funziona.

## 2. Contenuti presenti online e assenti nel nuovo sito (da decidere)
1. **Home, inglese e italiano:** sotto le quattro schede dei servizi il sito online mostra un testo di anteprima per servizio (es. "Precision Meets Affordability: 10-50kg Gear-Driven…", "The ItalTherm mesh belt heat treatment furnace is designed for continuous…"). Nel nuovo sito le schede hanno solo titolo e collegamento; il testo completo è nelle pagine dei servizi.
2. **Pagina Azienda in inglese:** online ha un testo diverso da quello italiano, con titolo "Advanced Solutions for Precious Metal Processing", un elenco puntato (contact-free melting, "Temperature precision ±1°C", "30% faster heating, continuous 24/7 operation", "Section change in under 10 minutes", "Protective gas atmosphere", "Full graphite mold protection", "Heat Treatment Ovens", "Chain soldering (belt furnaces)", "Modular and customizable systems", "Built for continuous industrial use"). Su tua richiesta il nuovo sito ha la pagina inglese allineata al testo italiano: quelle frasi e quei numeri non ci sono più. Restano da confermare con il titolare sia "brevettato" sia i dati +30%, ±1 °C e 24/7.
3. **Contatti:** online ci sono due frasi introduttive ("Please complete the form (required) below to contact Us. Thank you" / "Si prega di compilare il modulo (obbligatorio)…"); il nuovo sito ne ha una sola.
4. **Moduli:** online il campo italiano del nome si chiama "Azienda (Obbligatorio)" (errore del vecchio modulo), nel nuovo è "Nome". Il campo anti-spam visibile ("Questo campo serve per la convalida…") è sostituito da un campo nascosto. Il testo GDPR online (informativa art. 13) è sostituito dalla nostra pagina Privacy: da far rivedere.

## 3. Contenuti che online sono diversi perché li ho corretti (già documentati in `docs/CHANGES.md`)
- **Refusi:** "ANEALING" → "Annealing" (home, catalogo, schede IT.AF e IT.CWA), "ltalTherm ltalTherm … tor" → "ItalTherm … for", "WIRE ANNEAUNG" → "Annealing", "MANUAL TILT/NG … MELT/NG" → "Tilting … Melting", "ItalTherm CONTINUOUS CASTING…" → "IT.CC Continuous Casting…".
- **Dati tecnici** corretti sulle schede PDF: IT.FM potenza "20KW/35KW" online → 30 KW; IT.BF dimensioni online "1000(L)•6o(w)•3o(H)" e "3970(L)•sso(w)…" → 1000×60×30 mm e 3970×550×1448 mm; IT.CWA "NITROGENO / NITROGEN 2-3UM" → "2-3 L/M".
- **Servizi in italiano:** online le quattro pagine italiane dei servizi sono in inglese; il nuovo sito le ha tradotte (bozza da rileggere). Anche la descrizione italiana di IT.CWA, che online è mista inglese/italiano, è stata sistemata.
- **Testi di tema WordPress** non importati: "Lorem ipsum… We made things easier for your business", "Businesses Growth", "web developers", il telefono segnaposto 0575 810487.
- **Etichette di catalogo** (WooCommerce) non riportate: "Showing all 11 results", ordinamento, "SKU / Category / Tag", "Products detail", "View products". Sostituite dai filtri del nuovo catalogo.
- **Nomi delle immagini:** "… - immagine 2" → "IT.xx Nome (2)".

## 4. Anomalia trovata e corretta oggi
- **Home italiana:** il titolo della sezione dei servizi era rimasto "Services" in inglese (viene dal sito online). Ora è **"Servizi"**. Se il contenuto viene rigenerato con `scripts/extract-content.py` va rifatta la modifica in `content/it/pages.json`.

## 5. Cosa corrisponde senza differenze
Tutti i testi delle 11 schede prodotto (descrizioni, specifiche, tabelle, caratteristiche), delle 4 pagine servizi in inglese, della pagina Azienda italiana, di indirizzo, partita IVA e email, e le immagini delle gallerie prodotto.
