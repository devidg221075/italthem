<?php
// Installation wizard: checks the server, connects to the MySQL database created in cPanel, creates the tables,
// imports the current site content and creates the first administrator. Runs once; afterwards it refuses to run.
declare(strict_types=1);
define('SITE_ROOT', dirname(__DIR__, 2));
require SITE_ROOT . '/_app/bootstrap.php';

use Italtherm\App\{Auth, Db, Schema, Store};

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

function wizard_page(string $title, string $body, int $step): void
{
    global $h;
    $steps = ['Requisiti', 'Database', 'Amministratore', 'Fine'];
    $nav = '';
    foreach ($steps as $i => $s) {
        $nav .= '<li class="' . ($i + 1 === $step ? 'on' : ($i + 1 < $step ? 'done' : '')) . '">' . ($i + 1) . '. ' . $h($s) . '</li>';
    }
    echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Back office · ' . $h($title) . ' · Installazione ItalTherm</title><link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">'
        . '<link rel="stylesheet" href="../assets/admin.css"><style>body{display:block}.w{max-width:720px;margin:5vh auto;padding:0 16px}ol.st{display:flex;gap:8px;list-style:none;padding:0;margin:0 0 18px;flex-wrap:wrap}ol.st li{padding:6px 12px;border-radius:99px;background:#e6ebf3;color:#5d6b82;font-size:13px;font-weight:600}ol.st li.on{background:#112337;color:#fff}ol.st li.done{background:#e3f4ea;color:#16794c}.ok{color:#16794c}.ko{color:#b3261e}code{background:#eef2f8;padding:1px 6px;border-radius:6px}</style></head><body><div class="w">'
        . '<h1>ITALTHERM · Installazione del back office</h1><ol class="st">' . $nav . '</ol><div class="card">' . $body . '</div></div></body></html>';
}

if (app_config() !== null) {
    http_response_code(403);
    wizard_page('Già installato', '<h2>Il back office è già installato</h2><p>Per motivi di sicurezza la procedura non può essere rieseguita. <a href="../">Vai al back office</a>.</p><p class="mut sm">Per reinstallare dall’inizio (cancella tutti i dati del database!) elimina il file <code>_app/config.php</code> dal server e svuota le tabelle.</p>', 4);
    exit;
}

Auth::startSession();
$codeFile = SITE_ROOT . '/_app/install-code.txt';
$expected = is_file($codeFile) ? trim((string) file_get_contents($codeFile)) : '';
$step = (int) ($_POST['step'] ?? 1);
$err = '';
$csrf = Auth::csrf();
$detected = (((($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http') . '://' . preg_replace('/[^a-z0-9.:-]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
$isTest = !preg_match('/(^|\.)ital-therm\.it$/i', (string) parse_url($detected, PHP_URL_HOST));
$field = static fn (string $n, string $label, string $v = '', string $type = 'text', string $hint = '') => '<label class="f">' . $label . '</label><input type="' . $type . '" name="' . $n . '" value="' . htmlspecialchars($v, ENT_QUOTES) . '" required' . ($type === 'password' ? ' autocomplete="new-password"' : '') . '>' . ($hint ? '<div class="mut sm">' . $hint . '</div>' : '');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !Auth::checkCsrf($_POST['_csrf'] ?? null)) {
    $step = 1;
    $err = 'Sessione scaduta: riprova.';
}
$ok = ($_SESSION['inst_ok'] ?? false) === true;
if ($step >= 2 && !$ok) {
    if ($expected === '' || !hash_equals($expected, trim((string) ($_POST['code'] ?? '')))) {
        $step = 1;
        $err = 'Codice di installazione errato o mancante.';
    } else {
        $_SESSION['inst_ok'] = true;
    }
}

$hidden = '<input type="hidden" name="_csrf" value="' . $h($csrf) . '">';

// ---- step 1: requirements
if ($step === 1) {
    $checks = [
        ['PHP 8.0 o superiore (attuale: ' . PHP_VERSION . ')', PHP_VERSION_ID >= 80000, true],
        ['Estensione PDO MySQL', extension_loaded('pdo_mysql'), true],
        ['Estensione mbstring', extension_loaded('mbstring'), true],
        ['Estensione JSON', extension_loaded('json'), true],
        ['Cartella del sito scrivibile (per «Pubblica»)', is_writable(SITE_ROOT), true],
        ['Cartella _app scrivibile (per salvare la configurazione)', is_writable(SITE_ROOT . '/_app'), true],
        ['Libreria immagini GD con WebP (per caricare foto)', function_exists('imagewebp'), false],
        ['Estensione zip (per esportare/importare i contenuti)', class_exists('ZipArchive'), false],
        ['Contenuti di partenza presenti (_app/defaults)', is_file(SITE_ROOT . '/_app/defaults/content/featured.json'), true],
    ];
    $blocking = false;
    $rows = '';
    foreach ($checks as [$l, $okc, $must]) {
        $rows .= '<tr><td>' . $h($l) . '</td><td class="' . ($okc ? 'ok' : 'ko') . '">' . ($okc ? '✔ ok' : ($must ? '✘ necessario' : '! consigliato')) . '</td></tr>';
        $blocking = $blocking || (!$okc && $must);
    }
    $b = ($err ? '<div class="flash err">' . $h($err) . '</div>' : '') . '<h2>1. Requisiti del server</h2><table class="t">' . $rows . '</table>';
    if ($blocking) {
        $b .= '<p class="ko">Risolvi i punti segnati «necessario» (da cPanel → «Seleziona versione PHP» / «Estensioni») e ricarica la pagina.</p>';
    } else {
        $b .= '<form method="post">' . $hidden . '<input type="hidden" name="step" value="2">' . $field('code', 'Codice di installazione', '', 'text', 'È scritto nel file <code>_app/install-code.txt</code> (aprilo da cPanel → Gestione file). Serve a impedire che altri avviino l’installazione.')
            . '<p><button class="btn p">Continua</button></p></form>';
    }
    wizard_page('Requisiti', $b, 1);
    exit;
}

$cfgDb = ['host' => trim((string) ($_POST['db_host'] ?? 'localhost')), 'port' => trim((string) ($_POST['db_port'] ?? '')), 'name' => trim((string) ($_POST['db_name'] ?? '')), 'user' => trim((string) ($_POST['db_user'] ?? '')), 'pass' => (string) ($_POST['db_pass'] ?? '')];

// ---- step 2: database form (and connection test)
if ($step === 2) {
    $b = '<h2>2. Database MySQL</h2><p>Da cPanel → <b>«Database MySQL»</b> crea un database e un utente, assegna l’utente al database con «Tutti i privilegi», poi inserisci qui i dati. Su cPanel i nomi hanno di solito il prefisso del tuo account (es. <code>account_italtherm</code>).</p>';
    if (!empty($_POST['db_name'])) {
        try {
            $db = Db::fromConfig($cfgDb);
            $v = (string) $db->val('SELECT VERSION()');
            $_SESSION['inst_db'] = $cfgDb;
            $b = '<h2>3. Account amministratore</h2><p class="ok">✔ Connessione al database riuscita (' . $h($v) . ').</p><p>Verranno create le tabelle e importati tutti i contenuti attuali del sito (prodotti, pagine, servizi, testi in italiano e inglese).</p>'
                . '<form method="post">' . $hidden . '<input type="hidden" name="step" value="3">' . $field('admin_name', 'Nome e cognome') . $field('admin_email', 'Email di accesso', '', 'email')
                . $field('admin_pass', 'Password (min. 10 caratteri, lettere e numeri)', '', 'password') . $field('admin_pass2', 'Ripeti la password', '', 'password') . '<h3 style="margin-top:20px">Indirizzo e posta</h3>' . '<p class="mut sm">L’indirizzo del sito viene rilevato automaticamente: funziona su qualsiasi dominio o sottodominio, e puoi cambiarlo in seguito da Impostazioni.</p>'
                . '<p><label><input type="checkbox" name="noindex" value="1"' . ($isTest ? ' checked' : '') . '> Sito di prova: nascondi ai motori di ricerca</label></p>'
                . '<label class="f">Email che riceve le richieste del modulo contatti (vuoto = info@ital-therm.it)</label><input type="text" name="mail_to" value="">'
                . '<label class="f">Copia nascosta delle richieste (facoltativa)</label><input type="text" name="mail_bcc" value="">'
                . '<label class="f">Mittente delle email: una casella che esiste davvero (vuoto = info@ital-therm.it)</label><input type="text" name="mail_from" value="">'
                . '<p><label><input type="checkbox" name="stats_on" value="1" checked> Statistiche di visita, con avviso «Accetta / Rifiuta» e informativa aggiornata</label></p>'
                . '<p><button class="btn p">Installa</button></p></form>';
            wizard_page('Amministratore', $b, 3);
            exit;
        } catch (Throwable $e) {
            $b = '<div class="flash err">Connessione non riuscita: ' . $h($e->getMessage()) . '</div>' . $b;
        }
    }
    $b .= '<form method="post">' . $hidden . '<input type="hidden" name="step" value="2">' . $field('db_host', 'Host del database', $cfgDb['host'] ?: 'localhost', 'text', 'Quasi sempre <code>localhost</code>.')
        . $field('db_name', 'Nome del database', $cfgDb['name']) . $field('db_user', 'Utente del database', $cfgDb['user']) . '<label class="f">Password del database</label><input type="password" name="db_pass" autocomplete="off" required>'
        . '<p class="mut sm">La password viene salvata solo nel file <code>_app/config.php</code>, non accessibile da internet.</p><p><button class="btn p">Verifica la connessione</button></p></form>';
    wizard_page('Database', $b, 2);
    exit;
}

// ---- step 3: create schema, import content, create admin, write config
if ($step === 3) {
    $cfgDb = $_SESSION['inst_db'] ?? null;
    try {
        if (!$cfgDb) {
            throw new RuntimeException('Sessione scaduta: ricomincia dal passo 2.');
        }
        $name = trim((string) $_POST['admin_name']);
        if ($name === '' || (string) $_POST['admin_pass'] !== (string) $_POST['admin_pass2']) {
            throw new InvalidArgumentException('Nome mancante o le due password non coincidono.');
        }
        $mail = [];
        foreach (['mail_to' => 'destinatario', 'mail_bcc' => 'copia nascosta', 'mail_from' => 'mittente'] as $k => $l) { // checked before anything is created
            $mail[$k] = trim((string) ($_POST[$k] ?? ''));
            if ($mail[$k] !== '' && !filter_var($mail[$k], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Indirizzo email non valido: $l.");
            }
        }
        $db = Db::fromConfig($cfgDb);
        $existing = (int) $db->val("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'");
        if ($existing && (int) $db->val('SELECT COUNT(*) FROM users') > 0) {
            throw new RuntimeException('Il database contiene già un’installazione con utenti. Usa un database vuoto.');
        }
        $secret = bin2hex(random_bytes(32));
        $auth = new Auth($db, $secret);
        Schema::create($db);
        $auth->createUser((string) $_POST['admin_email'], $name, (string) $_POST['admin_pass'], 'admin');
        $store = new Store($db);
        $n = $store->importBundle(Store::bundleFromFiles(SITE_ROOT . '/_app/defaults/content'), ['id' => 1, 'name' => $name], true);
        $store->setSetting('site_url', '');
        $store->setSetting('noindex', !empty($_POST['noindex']) ? '1' : '0');
        foreach ($mail as $k => $v) {
            $store->setSetting($k, $v);
        }
        $store->setSetting('stats_enabled', !empty($_POST['stats_on']) ? '1' : '0');
        $store->setSetting('installed_at', gmdate('Y-m-d H:i:s'));
        $store->setSetting('dirty', gmdate('Y-m-d H:i:s'));
        $cfg = "<?php\n// Generated by the install wizard. Keep private: contains the database password.\nreturn " . var_export(['db' => $cfgDb, 'secret' => $secret, 'installed' => gmdate('c')], true) . ";\n";
        $tmp = SITE_ROOT . '/_app/config.php.tmp';
        if (file_put_contents($tmp, $cfg) === false || !rename($tmp, SITE_ROOT . '/_app/config.php')) {
            throw new RuntimeException('Impossibile scrivere _app/config.php (permessi della cartella _app).');
        }
        @chmod(SITE_ROOT . '/_app/config.php', 0640);
        @unlink($codeFile);
        // First publication: regenerates every page with this site's own address (any domain or subdomain).
        $pubNote = '';
        try {
            $pubRes = (new \Italtherm\App\Publisher($store, SITE_ROOT, APP_ROOT))->publish(['id' => 1, 'name' => $name]);
            $pubNote = '<p class="ok">✔ Sito pubblicato (' . (int) $pubRes['files'] . ' file).</p>';
        } catch (Throwable $pe) {
            $pubNote = '<div class="flash err">Il sito non è stato ancora pubblicato automaticamente (' . $h($pe->getMessage()) . '). Dal back office premi «Pubblica».</div>';
        }
        unset($_SESSION['inst_db'], $_SESSION['inst_ok']);
        wizard_page('Installazione completata', '<h2>4. Fatto!</h2>' . $pubNote . '<p class="ok">✔ Tabelle create e contenuti importati: ' . (int) $n['products'] . ' prodotti, ' . (int) $n['services'] . ' servizi, ' . (int) $n['pages'] . ' pagine, in italiano e inglese.</p>'
            . '<ol><li><a href="../">Accedi al back office</a> con l’email e la password appena create.</li><li>Controlla i contenuti e premi <b>«Pubblica sul sito»</b> per rigenerare le pagine dal database.</li><li>Per sicurezza elimina (o rendi inaccessibile) la cartella <code>admin/install</code>.</li></ol>', 4);
    } catch (Throwable $e) {
        wizard_page('Errore', '<div class="flash err">' . $h($e->getMessage()) . '</div><p><a href="./">Ricomincia</a></p>', 3);
    }
    exit;
}
wizard_page('Requisiti', '<p><a href="./">Inizia</a></p>', 1);
