Cartella "release/": è il sito pronto da pubblicare (copia della cartella dist/, che viene generata con "npm run build").
Carica il CONTENUTO di release/ (non la cartella stessa) nella cartella pubblica dell'hosting (di solito public_html), file nascosto .htaccess compreso.
Istruzioni complete e prove da fare dopo il caricamento: docs/DEPLOY.md
Dopo ogni modifica al sito: npm run build, poi rigenera release/ (npm run release).
