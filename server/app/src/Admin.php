<?php
declare(strict_types=1);

namespace Italtherm\App;

/** Admin panel front controller: one method per screen, route = ?r=name. All writes are POST + CSRF. */
final class Admin
{
    /** Favicon ItalTherm (le stesse del sito) per tutte le pagine del back office. */
    private const ICONS = '<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">';

    private Store $store;
    private Auth $auth;
    private ?array $user = null;
    private string $self;

    public function __construct(private Db $db, private array $cfg, private string $siteRoot)
    {
        $this->store = new Store($db);
        try {
            Schema::migrate($db);
            $this->store->migrateLegalRetention();
            $this->store->migrateSpecTypos();
        } catch (\Throwable) {
            // non blocca il back office
        }
        $this->auth = new Auth($db, $cfg['secret']);
        $this->self = strtok($_SERVER['REQUEST_URI'] ?? '/admin/', '?') ?: '/admin/';
    }

    // ------------------------------------------------------------------ helpers
    private static function h(mixed $v): string
    {
        return View::h($v);
    }

    private function url(string $r, array $q = []): string
    {
        return $this->self . '?' . http_build_query(['r' => $r] + $q);
    }

    private function go(string $r, array $q = [], ?string $flash = null, string $kind = 'ok')
    {
        if ($flash !== null) {
            $_SESSION['flash'] = [$kind, $flash];
        }
        header('Location: ' . $this->url($r, $q), true, 303);
        exit;
    }

    private function post(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return false;
        }
        if (!Auth::checkCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(400);
            exit('Sessione scaduta o richiesta non valida. Ricarica la pagina.');
        }
        return true;
    }

    private function requireAdmin(): void
    {
        if (($this->user['role'] ?? '') !== 'admin') {
            http_response_code(403);
            $this->page('Accesso negato', '<div class="card">Questa sezione è riservata agli amministratori.</div>');
            exit;
        }
    }

    private function csrf(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::h(Auth::csrf()) . '">';
    }

    private function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    private function jpost(string $k, mixed $default = []): mixed
    {
        $v = json_decode((string) ($_POST[$k] ?? ''), true);
        return $v === null ? $default : $v;
    }

    private function lines(string $s): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', $s) ?: []), fn ($x) => $x !== ''));
    }

    // ------------------------------------------------------------------ entry
    public function run(): void
    {
        Auth::startSession();
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'");
        $r = preg_replace('/[^a-z-]/', '', (string) ($_GET['r'] ?? 'dash'));
        if ($r === 'login') {
            $this->login();
            return;
        }
        $this->user = $this->auth->user();
        if (!$this->user) {
            $this->go('login');
        }
        $m = 'r_' . str_replace('-', '_', $r);
        if (!method_exists($this, $m)) {
            http_response_code(404);
            $this->page('Non trovato', '<div class="card">Pagina non trovata.</div>');
            return;
        }
        try {
            $this->$m();
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $_SESSION['flash'] = ['err', $e->getMessage()];
            $back = $_SERVER['HTTP_REFERER'] ?? '';
            header('Location: ' . ($back !== '' && str_starts_with($back, (($_SERVER['HTTPS'] ?? '') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '')) ? $back : $this->url('dash')), true, 303);
        }
    }

    // ------------------------------------------------------------------ layout
    private function page(string $title, string $body, string $actions = ''): void
    {
        $flash = '';
        if (!empty($_SESSION['flash'])) {
            [$k, $t] = $_SESSION['flash'];
            unset($_SESSION['flash']);
            $flash = '<div class="flash ' . ($k === 'err' ? 'err' : ($k === 'warn' ? 'warn' : '')) . '" role="status">' . self::h($t) . '</div>';
        }
        $cur = preg_replace('/[^a-z-]/', '', (string) ($_GET['r'] ?? 'dash'));
        $menu = [['dash', 'Panoramica', 'dash'], ['products', 'Catalogo prodotti', 'products'], ['pages', 'Pagine', 'pages'], ['services', 'Servizi', 'services'], ['media', 'Foto e documenti', 'media'],
            ['texts', 'Testi del sito', 'texts'], ['translations', 'Traduzioni', 'translations'], ['requests', 'Richieste', 'requests'], ['stats', 'Statistiche', 'stats'],
            ['history', 'Changelog', 'history'], ['redirects', 'Redirect', 'redirects']];
        if ($this->user['role'] === 'admin') {
            $menu[] = ['users', 'Utenti', 'users'];
            $menu[] = ['settings', 'Impostazioni', 'tools'];
            $menu[] = ['tools', 'Strumenti', 'tools'];
        }
        $nav = '';
        foreach ($menu as [$r, $l, $i]) {
            $on = $cur === $r || ($r === 'products' && $cur === 'product') || ($r === 'pages' && $cur === 'page') || ($r === 'services' && $cur === 'service') || ($r === 'texts' && str_starts_with($cur, 'text')) ? ' on' : '';
            $nav .= '<a class="m' . $on . '" href="' . self::h($this->url($r)) . '">' . View::icon($i) . self::h($l) . '</a>';
        }
        $dirty = $this->store->isDirty();
        $pub = '<form method="post" action="' . self::h($this->url('publish')) . '" class="row" style="margin:0">' . $this->csrf()
            . ($dirty ? '<span class="pill warn">Modifiche non pubblicate</span>' : '<span class="pill ok">Sito aggiornato</span>')
            . '<button class="btn p" data-confirm="Pubblicare ora le modifiche sul sito?">Pubblica sul sito</button></form>';
        $lastChange = '';
        $lr = $this->store->revisions(null, null, 1)[0] ?? null;
        if ($lr) {
            $lastChange = '<span class="last">Ultima modifica:<br><b style="display:inline;color:#fff">' . self::h($lr['user_name'] ?: '—') . '</b><br>' . self::h(View::dt($lr['created_at'])) . '<br><a href="' . self::h($this->url('history')) . '">Apri il changelog →</a></span>';
        }
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
            . '<title>Back office · ' . self::h($title) . ' · ItalTherm</title>' . self::ICONS . '<link rel="stylesheet" href="assets/admin.css"></head><body>'
            . '<aside class="sb"><a class="lg" href="' . self::h($this->url('dash')) . '">ITALTHERM<small>BACK OFFICE</small></a>' . $nav . '<hr>'
            . '<a class="m" href="/it/" target="_blank" rel="noopener">' . View::icon('pages') . 'Vedi il sito ↗</a>'
            . '<div class="who"><b>' . self::h($this->user['name']) . '</b>' . self::h($this->user['role'] === 'admin' ? 'Amministratore' : 'Redattore') . $lastChange . '<a href="' . self::h($this->url('account')) . '" style="color:#8ea0bb">Il mio account</a> · '
            . '<a href="' . self::h($this->url('logout')) . '" style="color:#8ea0bb">Esci</a></div></aside>'
            . '<main><div class="top"><div style="flex:1"><h1>' . self::h($title) . '</h1></div>' . $actions . $pub . '</div>' . $flash . $body . '</main>'
            . '<dialog id="picker" data-all="' . View::json((new Media($this->db, $this->siteRoot))->images()) . '"><div class="row sp"><h2 style="margin:0">Scegli una foto</h2><button class="btn s close" type="button">Chiudi</button></div><div class="imgs" style="margin-top:12px"></div></dialog>'
            . '<script src="assets/admin.js"></script></body></html>';
    }

    private function langTabs(string $group): string
    {
        return '';
    }

    // ------------------------------------------------------------------ auth screens
    private function login(): void
    {
        $err = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!Auth::checkCsrf($_POST['_csrf'] ?? null)) {
                $err = 'Sessione scaduta, riprova.';
            } elseif ($this->auth->throttled($this->ip(), (string) ($_POST['email'] ?? ''))) {
                http_response_code(429);
                $err = 'Troppi tentativi: riprova tra ' . Auth::WINDOW_MIN . ' minuti.';
            } elseif ($this->auth->login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), $this->ip())) {
                $this->go('dash');
            } else {
                $err = 'Email o password non corretti.';
            }
        }
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Back office · Accesso · ItalTherm</title>' . self::ICONS . '<link rel="stylesheet" href="assets/admin.css"></head><body style="display:block"><div class="login"><div class="card"><h1 style="margin-top:0">ITALTHERM</h1><p class="mut">Back office · accedi per gestire i contenuti.</p>'
            . ($err ? '<div class="flash err">' . self::h($err) . '</div>' : '')
            . '<form method="post" action="' . self::h($this->url('login')) . '">' . $this->csrf() . '<label class="f">Email</label><input type="email" name="email" autocomplete="username" required autofocus><label class="f">Password</label><input type="password" name="password" autocomplete="current-password" required><p><button class="btn p" style="width:100%;justify-content:center">Accedi</button></p></form></div></div></body></html>';
    }

    private function r_logout(): void
    {
        $this->auth->logout();
        header('Location: ' . $this->url('login'), true, 303);
    }

    private function r_account(): void
    {
        if ($this->post()) {
            $row = $this->db->one('SELECT pass_hash FROM users WHERE id=?', [$this->user['id']]);
            if (!password_verify((string) ($_POST['old'] ?? ''), $row['pass_hash'])) {
                $this->go('account', [], 'La password attuale non è corretta.', 'err');
            }
            if ($p = Auth::passwordProblem((string) $_POST['new'])) {
                $this->go('account', [], $p, 'err');
            }
            $this->db->run('UPDATE users SET pass_hash=?, name=? WHERE id=?', [password_hash((string) $_POST['new'], PASSWORD_DEFAULT), trim((string) ($_POST['name'] ?: $this->user['name'])), $this->user['id']]);
            $this->go('account', [], 'Password aggiornata.');
        }
        $this->page('Il mio account', '<div class="card" style="max-width:520px"><form method="post">' . $this->csrf() . '<label class="f">Nome</label><input type="text" name="name" value="' . self::h($this->user['name']) . '">'
            . '<label class="f">Email</label><input type="text" value="' . self::h($this->user['email']) . '" disabled><label class="f">Password attuale</label><input type="password" name="old" autocomplete="current-password" required>'
            . '<label class="f">Nuova password (min. 10 caratteri, lettere e numeri)</label><input type="password" name="new" autocomplete="new-password" required><p><button class="btn p">Salva</button></p></form></div>');
    }

    // ------------------------------------------------------------------ dashboard
    private function r_dash(): void
    {
        $miss = $this->missingTranslations();
        $reqNew = (int) $this->db->val("SELECT COUNT(*) FROM requests WHERE status='new'");
        $req30 = (int) $this->db->val('SELECT COUNT(*) FROM requests WHERE created_at>=?', [gmdate('Y-m-d H:i:s', time() - 30 * 86400)]);
        $last = $this->store->revisions(null, null, 8);
        $lp = $this->store->setting('last_publish');
        $statsOn = $this->store->setting('stats_enabled', '0') === '1';
        $day = static fn (int $ago) => gmdate('Y-m-d', time() - $ago * 86400);
        $sum = fn (string $from, string $to) => (int) $this->db->val('SELECT COALESCE(SUM(hits),0) FROM page_hits WHERE day>=? AND day<=?', [$from, $to]);
        $v30 = $sum($day(29), $day(0));
        $vPrev = $sum($day(59), $day(30));
        $v7 = $sum($day(6), $day(0));
        $v1 = $sum($day(0), $day(0));
        $delta = $vPrev > 0 ? (int) round(100 * ($v30 - $vPrev) / $vPrev) : null;
        $deltaHtml = $delta === null ? '<span class="mut sm">nessun periodo precedente</span>' : '<span class="pill ' . ($delta >= 0 ? 'ok' : 'warn') . '">' . ($delta >= 0 ? '▲ +' : '▼ ') . $delta . '%</span> <span class="mut sm">vs 30 gg prima</span>';
        $prodRows = $this->db->all('SELECT p.slug, p.code, p.published, (SELECT title FROM product_i18n i WHERE i.slug=p.slug AND i.lang=\'it\') AS t FROM products p ORDER BY p.sort_order, p.code');
        $pub = count(array_filter($prodRows, static fn ($r) => (int) $r['published'] === 1));
        $media = (int) $this->db->val('SELECT COUNT(*) FROM media');
        $card = static fn (string $label, string $value, string $foot = '', string $cls = '') => '<div class="card kc ' . $cls . '"><div class="mut sm">' . $label . '</div><div class="kpi">' . $value . '</div><div class="kf">' . $foot . '</div></div>';
        $prod = (bool) preg_match('/(^|\.)ital-therm\.it$/i', (string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        $hidden = $this->store->setting('noindex', '0') === '1';
        $h = $prod === $hidden ? '<div class="flash warn">' . ($prod ? 'Il sito definitivo è nascosto a Google: togli la spunta «Sito di prova» in Impostazioni e premi «Pubblica».' : 'Questo indirizzo non è ital-therm.it ma è visibile a Google: se è una copia di prova, spunta «Sito di prova» in Impostazioni e premi «Pubblica».') . '</div>' : '';
        $h .= '<div class="grid g4">'
            . $card('Pagine viste · 30 giorni', $statsOn || $v30 ? number_format($v30, 0, ',', '.') : '—', $statsOn ? $deltaHtml : '<a href="' . self::h($this->url('stats')) . '">Attiva il contatore →</a>')
            . $card('Pagine viste · 7 giorni', $statsOn || $v7 ? number_format($v7, 0, ',', '.') : '—', '<span class="mut sm">oggi: ' . number_format($v1, 0, ',', '.') . '</span>')
            . $card('Richieste nuove', (string) $reqNew, '<a href="' . self::h($this->url('requests')) . '">' . $req30 . ' negli ultimi 30 giorni →</a>', $reqNew ? 'hot' : '')
            . $card('Prodotti', (string) count($prodRows), '<span class="mut sm">' . $pub . ' pubblicati · ' . (count($prodRows) - $pub) . ' non pubblicati</span>')
            . '</div>';
        $h .= '<div class="grid g4" style="margin-top:18px">'
            . $card('Traduzioni da completare', (string) count($miss), $miss ? '<a href="' . self::h($this->url('translations')) . '">Vai alle traduzioni →</a>' : '<span class="pill ok">Tutto pronto</span>')
            . $card('Pagine e servizi', (string) (count($this->store->listPages()) + count($this->store->listServices())), '<a href="' . self::h($this->url('pages')) . '">Gestisci pagine →</a>')
            . $card('Foto e documenti', (string) $media, '<a href="' . self::h($this->url('media')) . '">Libreria →</a>')
            . $card('Ultima pubblicazione', '<span style="font-size:18px">' . self::h(View::dt($lp)) . '</span>', $this->store->isDirty() ? '<span class="pill warn">Modifiche non pubblicate</span>' : '<span class="pill ok">Sito aggiornato</span>')
            . '</div>';

        // visits chart (30 days)
        $by = array_column($this->db->all('SELECT day, SUM(hits) h FROM page_hits WHERE day>=? GROUP BY day', [$day(29)]), 'h', 'day');
        $series = [];
        for ($i = 29; $i >= 0; $i--) {
            $series[$day($i)] = (int) ($by[$day($i)] ?? 0);
        }
        $max = max(1, ...array_values($series));
        $chart = '<div class="bars" style="height:150px">';
        foreach ($series as $d => $n) {
            $chart .= '<i title="' . self::h("$d: $n pagine") . '" style="height:' . max(2, (int) round(100 * $n / $max)) . '%"></i>';
        }
        $chart .= '</div><div class="row sp mut sm"><span>' . self::h(gmdate('d/m/Y', time() - 29 * 86400)) . '</span><span>oggi</span></div>';
        $h .= '<div class="grid" style="grid-template-columns:2fr 1fr;margin-top:18px"><div class="card"><div class="row sp"><h2 style="margin:0">Pagine viste negli ultimi 30 giorni</h2><a class="btn s" href="' . self::h($this->url('stats')) . '">Dettagli</a></div>'
            . ($statsOn || $v30 ? $chart : '<p class="mut">Il contatore di visite è spento. Attivalo da <a href="' . self::h($this->url('stats')) . '">Statistiche</a> e ripubblica il sito: qui vedrai visite, prodotti più visti e lingue.</p>') . '</div>';
        // language split
        $en = (int) $this->db->val("SELECT COALESCE(SUM(hits),0) FROM page_hits WHERE day>=? AND path LIKE '/en/%'", [$day(29)]);
        $it = (int) $this->db->val("SELECT COALESCE(SUM(hits),0) FROM page_hits WHERE day>=? AND path LIKE '/it/%'", [$day(29)]);
        $tot = max(1, $en + $it);
        $h .= '<div class="card"><h2>Lingue (30 gg)</h2>'
            . '<div class="hb"><div class="hl"><span>English</span><b>' . round(100 * $en / $tot) . '%</b></div><div class="ht"><i style="width:' . round(100 * $en / $tot) . '%"></i></div></div>'
            . '<div class="hb"><div class="hl"><span>Italiano</span><b>' . round(100 * $it / $tot) . '%</b></div><div class="ht"><i class="b2" style="width:' . round(100 * $it / $tot) . '%"></i></div></div>'
            . '<div class="mut sm" style="margin-top:12px">Pubblicati: ' . $pub . ' prodotti, ' . count($this->store->listServices()) . ' servizi.</div></div></div>';

        // top products and top pages
        $hits = $this->db->all('SELECT path, SUM(hits) h FROM page_hits WHERE day>=? GROUP BY path', [$day(29)]);
        $perProd = [];
        $perPage = [];
        foreach ($hits as $r) {
            if (preg_match('#^/(?:en/products|it/prodotti)/([a-z0-9-]+)/$#', $r['path'], $m)) {
                $perProd[$m[1]] = ($perProd[$m[1]] ?? 0) + (int) $r['h'];
            } else {
                $perPage[$r['path']] = (int) $r['h'];
            }
        }
        arsort($perProd);
        arsort($perPage);
        $names = [];
        foreach ($prodRows as $r) {
            $names[$r['slug']] = trim(($r['code'] ?? '') . ' · ' . ($r['t'] ?? ''), ' ·');
        }
        $bar = static function (array $rows, callable $label, string $empty): string {
            if (!$rows) {
                return '<p class="mut">' . $empty . '</p>';
            }
            $mx = max($rows);
            $o = '';
            foreach (array_slice($rows, 0, 8, true) as $k => $n) {
                $o .= '<div class="hb"><div class="hl"><span>' . $label($k) . '</span><b>' . number_format($n, 0, ',', '.') . '</b></div><div class="ht"><i style="width:' . max(2, (int) round(100 * $n / $mx)) . '%"></i></div></div>';
            }
            return $o;
        };
        $h .= '<div class="grid g2" style="margin-top:18px"><div class="card"><h2>Prodotti più visitati (30 gg)</h2>'
            . $bar($perProd, fn ($k) => self::h($names[$k] ?? $k), 'Ancora nessuna visita registrata sulle schede prodotto.') . '</div>'
            . '<div class="card"><h2>Pagine più visitate (30 gg)</h2>' . $bar($perPage, fn ($k) => self::h($k), 'Ancora nessuna visita registrata.') . '</div></div>';

        // content status + recent requests
        $h .= '<div class="grid g2" style="margin-top:18px"><div class="card"><h2>Ultime richieste dal sito</h2>';
        $rq = $this->db->all('SELECT id, created_at, name, company, product, status FROM requests ORDER BY id DESC LIMIT 5');
        if (!$rq) {
            $h .= '<p class="mut">Nessuna richiesta ricevuta.</p>';
        }
        foreach ($rq as $r) {
            $h .= '<div class="row sp" style="padding:7px 0;border-bottom:1px solid var(--line)"><div><b>' . self::h($r['name'] ?: '—') . '</b> <span class="mut sm">' . self::h($r['company'] ?? '') . '</span><div class="mut sm">' . self::h(View::dt($r['created_at'])) . ($r['product'] ? ' · ' . self::h($r['product']) : '') . '</div></div>'
                . ($r['status'] === 'new' ? '<span class="pill warn">Nuova</span>' : '<span class="pill">' . self::h($r['status']) . '</span>') . '</div>';
        }
        $h .= '<p><a href="' . self::h($this->url('requests')) . '">Tutte le richieste →</a></p></div>'
            . '<div class="card"><h2>Changelog · ultime modifiche</h2>' . $this->revTable($last, false) . '<p><a href="' . self::h($this->url('history')) . '">Apri il changelog completo →</a></p></div></div>';
        if ($miss) {
            $h .= '<div class="card" style="margin-top:18px"><h2>Da completare</h2>';
            foreach (array_slice($miss, 0, 8) as $m) {
                $h .= '<div class="row sp" style="padding:6px 0;border-bottom:1px solid var(--line)"><a href="' . self::h($m['url']) . '">' . self::h($m['label']) . '</a>' . View::pill($m['status']) . ' <span class="mut sm">' . self::h(strtoupper($m['lang'])) . '</span></div>';
            }
            $h .= '</div>';
        }
        $this->page('Buongiorno, ' . explode(' ', $this->user['name'])[0], $h);
    }

    /** @return list<array{label:string,url:string,lang:string,status:string}> */
    private function missingTranslations(): array
    {
        $o = [];
        foreach ($this->store->listProducts() as $p) {
            foreach (Store::LANGS as $l) {
                $t = $p['i18n'][$l] ?? null;
                $s = !$t || trim((string) $t['title']) === '' ? 'missing' : $t['status'];
                if ($s !== 'ready') {
                    $o[] = ['label' => $p['code'], 'url' => $this->url('product', ['slug' => $p['slug']]), 'lang' => $l, 'status' => $s];
                }
            }
        }
        foreach ($this->store->listServices() as $p) {
            foreach (Store::LANGS as $l) {
                $t = $p['i18n'][$l] ?? null;
                $s = !$t || trim((string) $t['title']) === '' ? 'missing' : $t['status'];
                if ($s !== 'ready') {
                    $o[] = ['label' => 'Servizio · ' . ($p['i18n']['it']['title'] ?? $p['slug']), 'url' => $this->url('service', ['slug' => $p['slug']]), 'lang' => $l, 'status' => $s];
                }
            }
        }
        foreach ($this->store->listPages() as $p) {
            foreach (Store::LANGS as $l) {
                $t = $p['i18n'][$l] ?? null;
                $s = !$t || trim((string) $t['title']) === '' ? 'missing' : $t['status'];
                if ($s !== 'ready') {
                    $o[] = ['label' => 'Pagina · ' . ($p['i18n']['it']['title'] ?? $p['slug']), 'url' => $this->url('page', ['slug' => $p['slug']]), 'lang' => $l, 'status' => $s];
                }
            }
        }
        foreach (['site', 'strings', 'legal'] as $d) {
            foreach (Store::LANGS as $l) {
                $s = $this->store->getDoc($d, $l) === null ? 'missing' : $this->store->docStatus($d, $l);
                if ($s !== 'ready') {
                    $o[] = ['label' => 'Testi · ' . $d, 'url' => $this->url('text', ['doc' => $d]), 'lang' => $l, 'status' => $s];
                }
            }
        }
        return $o;
    }

    private function revTable(array $rows, bool $restore): string
    {
        if (!$rows) {
            return '<p class="mut">Nessuna modifica registrata.</p>';
        }
        $names = ['create' => 'Creato', 'update' => 'Modificato', 'delete' => 'Eliminato', 'restore' => 'Ripristinato', 'import' => 'Importato', 'publish' => 'Pubblicato'];
        $e = ['product' => 'Prodotto', 'service' => 'Servizio', 'page' => 'Pagina', 'doc' => 'Testi', 'publish' => 'Sito'];
        $h = '<table class="t"><tr><th>Data e ora</th><th>Utente</th><th>Cosa</th><th>Azione</th>' . ($restore ? '<th></th>' : '') . '</tr>';
        foreach ($rows as $r) {
            $h .= '<tr><td>' . self::h(View::dt($r['created_at'])) . '</td><td>' . self::h($r['user_name']) . '</td><td>' . self::h(($e[$r['entity']] ?? $r['entity']) . ' · ' . ($r['summary'] ?: $r['entity_key'] . ($r['lang'] ? ' (' . strtoupper($r['lang']) . ')' : ''))) . '</td><td>' . self::h($names[$r['action']] ?? $r['action']) . '</td>';
            if ($restore) {
                $h .= '<td>' . (in_array($r['entity'], ['product', 'service', 'page', 'doc'], true) && $r['action'] !== 'delete'
                    ? '<form method="post" action="' . self::h($this->url('history')) . '" style="margin:0">' . $this->csrf() . '<input type="hidden" name="restore" value="' . (int) $r['id'] . '"><button class="btn s" data-confirm="Ripristinare questa versione? Il contenuto attuale verrà sostituito (resta comunque nella cronologia).">Ripristina</button></form>' : '') . '</td>';
            }
            $h .= '</tr>';
        }
        return $h . '</table>';
    }

    // ------------------------------------------------------------------ products
    private const GROUPS = ['melt' => 'Forni di fusione', 'heat' => 'Trattamenti termici', 'prod' => 'Sistemi di produzione'];

    private function r_products(): void
    {
        $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
        $g = (string) ($_GET['g'] ?? '');
        $h = '<form class="row wrap" method="get" style="margin-bottom:16px"><input type="hidden" name="r" value="products"><div style="flex:1;min-width:220px"><input type="search" name="q" placeholder="Cerca codice o titolo" value="' . self::h($q) . '"></div>'
            . '<div><select name="g"><option value="">Tutte le categorie</option>';
        foreach (self::GROUPS as $k => $l) {
            $h .= '<option value="' . $k . '"' . ($g === $k ? ' selected' : '') . '>' . self::h($l) . '</option>';
        }
        $h .= '</select></div><button class="btn">Filtra</button></form><div class="grid g4">';
        $n = 0;
        foreach ($this->store->listProducts() as $p) {
            $title = $p['i18n']['it']['title'] ?? ($p['i18n']['en']['title'] ?? '');
            if (($g && $p['grp'] !== $g) || ($q && !str_contains(mb_strtolower($p['code'] . ' ' . $title), $q))) {
                continue;
            }
            $n++;
            $img = $p['images'][0] ?? null;
            $thumb = $img ? $this->thumb((string) $img) : null;
            $st = [];
            foreach (Store::LANGS as $l) {
                $s = $p['i18n'][$l]['status'] ?? 'missing';
                $st[] = '<span class="pill ' . ($s === 'ready' ? 'ok' : 'warn') . '">' . strtoupper($l) . ($s === 'ready' ? '' : ' ' . self::h(strip_tags(View::pill($s)))) . '</span>';
            }
            $h .= '<a class="prod" href="' . self::h($this->url('product', ['slug' => $p['slug']])) . '">' . ($thumb ? '<img src="' . self::h($thumb) . '" alt="" loading="lazy">' : '<img alt="" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">')
                . '<div><b>' . self::h($p['code']) . '</b>' . ($p['published'] ? '' : ' <span class="pill bad">Non pubblicato</span>') . '<small>' . self::h($title) . '</small><div class="row wrap" style="margin-top:8px">' . implode('', $st) . '<span class="pill">' . count($p['images']) . ' foto</span></div></div></a>';
        }
        $h .= '</div>' . ($n ? '' : '<div class="card">Nessun prodotto trovato.</div>');
        $this->page('Catalogo prodotti', $h, '<a class="btn p" href="' . self::h($this->url('product', ['new' => 1])) . '">＋ Nuovo prodotto</a>');
    }

    /** Thumbnail URL of an image name/URL from the optimised manifest, or null. */
    private function thumb(string $name): ?string
    {
        static $m = null;
        $m ??= json_decode((string) @file_get_contents($this->siteRoot . '/assets/img/opt/manifest.json'), true) ?: [];
        $key = rawurldecode(basename(explode('?', $name)[0]));
        $v = $m[$key]['variants'][0]['file'] ?? null;
        return $v ? '/assets/img/opt/' . rawurlencode($v) : null;
    }

    private function r_product(): void
    {
        $new = isset($_GET['new']);
        $slug = (string) ($_GET['slug'] ?? '');
        $p = $new ? ['slug' => '', 'code' => '', 'group' => 'melt', 'sort' => count($this->store->listProducts()) + 1, 'published' => false, 'images' => [], 'pdf' => '',
            'i18n' => ['it' => ['title' => '', 'short' => '', 'table_title' => '', 'download_label' => '', 'meta' => '', 'old_path' => '', 'specs' => ['columns' => [], 'rows' => []], 'status' => 'draft'],
                'en' => ['title' => '', 'short' => '', 'table_title' => '', 'download_label' => '', 'meta' => '', 'old_path' => '', 'specs' => ['columns' => [], 'rows' => []], 'status' => 'draft']], 'benefits' => ['it' => [], 'en' => []]]
            : $this->store->getProduct($slug);
        if (!$p) {
            $this->go('products', [], 'Prodotto non trovato.', 'err');
        }
        if ($this->post()) {
            if (isset($_POST['delete'])) {
                $this->requireAdmin();
                $this->store->deleteProduct($slug, $this->user);
                $this->go('products', [], 'Prodotto eliminato (resta ripristinabile dalla cronologia).');
            }
            $slugNew = $new ? strtolower(trim((string) $_POST['slug'])) : $slug;
            $data = ['slug' => $slugNew, 'code' => trim((string) $_POST['code']), 'group' => $_POST['group'], 'sort' => (int) $_POST['sort'], 'published' => !empty($_POST['published']),
                'images' => array_values(array_filter((array) $this->jpost('images', []), 'is_string')), 'pdf' => $p['pdf'], 'i18n' => [], 'benefits' => []];
            if (!isset(self::GROUPS[$data['group']]) || $data['code'] === '') {
                throw new \InvalidArgumentException('Codice e categoria sono obbligatori.');
            }
            if ($new && $this->store->getProduct($slugNew)) {
                throw new \InvalidArgumentException('Esiste già un prodotto con questo indirizzo (slug).');
            }
            foreach (Store::LANGS as $l) {
                $specs = $this->jpost("specs_$l", ['columns' => [], 'rows' => []]);
                $data['i18n'][$l] = ['title' => trim((string) $_POST["title_$l"]), 'short' => trim((string) $_POST["short_$l"]), 'table_title' => trim((string) $_POST["table_title_$l"]),
                    'download_label' => trim((string) $_POST["download_label_$l"]), 'meta' => trim((string) $_POST["meta_$l"]), 'old_path' => trim((string) $_POST["old_path_$l"]),
                    'specs' => ['columns' => array_values((array) ($specs['columns'] ?? [])), 'rows' => array_values((array) ($specs['rows'] ?? []))], 'status' => $_POST["status_$l"] ?? 'ready'];
                if ($data['i18n'][$l]['title'] === '') {
                    throw new \InvalidArgumentException('Il titolo è obbligatorio in entrambe le lingue (puoi lasciare lo stato «Bozza»).');
                }
                $data['benefits'][$l] = $this->lines((string) ($_POST["benefits_$l"] ?? ''));
            }
            if (!empty($_FILES['pdf']['name'])) {
                (new Media($this->db, $this->siteRoot))->addPdf($_FILES['pdf'], $slugNew, $this->user);
            }
            $this->store->saveProduct($data, $this->user);
            $this->go('product', ['slug' => $slugNew], 'Scheda salvata. Ricorda di pubblicare per vedere le modifiche sul sito.');
        }
        $media = new Media($this->db, $this->siteRoot);
        $thumbs = [];
        foreach ($media->images() as $m) {
            $thumbs[$m['file']] = $m['thumb'];
        }
        $hasPdf = !$new && is_file($this->siteRoot . '/assets/docs/' . $p['slug'] . '.pdf');
        $h = '<form method="post" enctype="multipart/form-data" data-guard>' . $this->csrf()
            . '<div class="tabs" data-group="p"><button data-t="t1">Scheda</button><button data-t="t2">Testi IT / EN</button><button data-t="t3">Modelli e dati</button><button data-t="t4">Foto</button><button data-t="t5">Documenti</button><button data-t="t6">Anteprima</button></div>';
        $h .= '<div class="pane card" id="t1" data-group="p"><div class="grid g2"><div><label class="f">Codice</label><input type="text" name="code" value="' . self::h($p['code']) . '" required>'
            . '<label class="f">Indirizzo (slug) — non modificabile dopo la creazione</label><input type="text" name="slug" value="' . self::h($p['slug']) . '" ' . ($new ? 'required pattern="[a-z0-9][a-z0-9-]{1,78}" placeholder="es. it-xx"' : 'disabled') . '>'
            . '<label class="f">Categoria</label><select name="group">';
        foreach (self::GROUPS as $k => $l) {
            $h .= '<option value="' . $k . '"' . ($p['group'] === $k ? ' selected' : '') . '>' . self::h($l) . '</option>';
        }
        $h .= '</select></div><div><label class="f">Ordine nel catalogo</label><input type="number" name="sort" value="' . (int) $p['sort'] . '">'
            . '<label class="f">Visibilità</label><label><input type="checkbox" name="published" value="1"' . ($p['published'] ? ' checked' : '') . '> Pubblicato sul sito</label>'
            . '<p class="mut sm">L’ordine in evidenza (menu, home, catalogo) si imposta in «Testi del sito → Selezioni in evidenza».</p></div></div></div>';
        $h .= '<div class="pane card" id="t2" data-group="p"><div class="grid g2">';
        foreach (['it' => 'Italiano', 'en' => 'English'] as $l => $ln) {
            $t = $p['i18n'][$l];
            $h .= '<div><div class="lang-h"><i>' . strtoupper($l) . '</i>' . $ln . '</div><label class="f">Titolo</label><input type="text" name="title_' . $l . '" value="' . self::h($t['title']) . '">'
                . '<label class="f">Descrizione breve (la prima riga è il sottotitolo)</label><textarea name="short_' . $l . '" rows="8">' . self::h($t['short']) . '</textarea>'
                . '<label class="f">Vantaggi (uno per riga)</label><textarea name="benefits_' . $l . '" rows="5">' . self::h(implode("\n", $p['benefits'][$l] ?? [])) . '</textarea>'
                . '<label class="f">Titolo della tabella dati</label><input type="text" name="table_title_' . $l . '" value="' . self::h($t['table_title']) . '">'
                . '<label class="f">Testo del pulsante download</label><input type="text" name="download_label_' . $l . '" value="' . self::h($t['download_label']) . '">'
                . '<label class="f">Note (SKU / categoria / tag)</label><textarea name="meta_' . $l . '" rows="3">' . self::h($t['meta']) . '</textarea>'
                . '<label class="f">Vecchio indirizzo (per i redirect)</label><input type="text" name="old_path_' . $l . '" value="' . self::h($t['old_path']) . '">'
                . '<label class="f">Stato traduzione</label><select name="status_' . $l . '">';
            foreach (['ready' => 'Pronta', 'review' => 'Da rivedere', 'draft' => 'Bozza'] as $k => $kl) {
                $h .= '<option value="' . $k . '"' . ($t['status'] === $k ? ' selected' : '') . '>' . $kl . '</option>';
            }
            $h .= '</select></div>';
        }
        $h .= '</div></div><div class="pane card" id="t3" data-group="p"><p class="mut">Tabella dei dati tecnici mostrata sulla scheda. Ogni colonna è un modello; ogni riga una caratteristica. Le celle accettano più righe (invio).</p>';
        foreach (['it' => 'Italiano', 'en' => 'English'] as $l => $ln) {
            $h .= '<h3>' . $ln . '</h3><input type="hidden" id="specs_' . $l . '" name="specs_' . $l . '" value="' . View::json($p['i18n'][$l]['specs']) . '"><div class="specs-ed" data-input="#specs_' . $l . '"></div>';
        }
        $h .= '</div><div class="pane card" id="t4" data-group="p"><p class="mut">Foto della scheda: la prima è la copertina. Le foto si caricano in «Foto e documenti».</p><input type="hidden" id="images" name="images" value="' . View::json($p['images']) . '"><div class="imgs-ed" data-input="#images" data-thumbs="' . View::json($thumbs) . '"></div>'
            . '<p><a href="' . self::h($this->url('media')) . '">Carica nuove foto →</a></p></div>';
        $h .= '<div class="pane card" id="t5" data-group="p"><label class="f">Scheda tecnica PDF</label>'
            . ($hasPdf ? '<p><a href="/assets/docs/' . self::h($p['slug']) . '.pdf" target="_blank" rel="noopener">Apri il PDF attuale ↗</a> (' . round(filesize($this->siteRoot . '/assets/docs/' . $p['slug'] . '.pdf') / 1024) . ' KB)</p>' : '<p class="mut">Nessun PDF caricato.</p>')
            . '<input type="file" name="pdf" accept="application/pdf"><p class="mut sm">Caricando un nuovo file, sostituisce quello attuale. Max 50 MB: comprimilo prima se pesa molto.</p></div>';
        $h .= '<div class="pane card" id="t6" data-group="p">' . ($new ? '<p class="mut">Salva la scheda per vedere l’anteprima.</p>' : '<p>Le pagine pubblicate:</p><p><a href="/it/prodotti/' . self::h($p['slug']) . '/" target="_blank" rel="noopener">Versione italiana ↗</a> · <a href="/en/products/' . self::h($p['slug']) . '/" target="_blank" rel="noopener">English version ↗</a></p><p class="mut sm">Dopo «Pubblica sul sito» vedrai qui le modifiche.</p>') . '</div>';
        $h .= '<div class="sticky"><a class="btn" href="' . self::h($this->url('products')) . '">Annulla</a><button class="btn p">Salva scheda</button></div></form>';
        if (!$new && $this->user['role'] === 'admin') {
            $h .= '<form method="post" style="margin-top:8px">' . $this->csrf() . '<input type="hidden" name="delete" value="1"><button class="btn d s" data-confirm="Eliminare definitivamente questo prodotto dal catalogo?">Elimina prodotto</button></form>';
        }
        $this->page($new ? 'Nuovo prodotto' : $p['code'], $h, '<a class="btn" href="' . self::h($this->url('history', ['entity' => 'product', 'key' => $p['slug']])) . '">Cronologia</a>');
    }

    // ------------------------------------------------------------------ pages & services (structured text, IT + EN)
    private const STATUSES = ['ready' => 'Pronta', 'review' => 'Da rivedere', 'draft' => 'Bozza'];

    private function statusSelect(string $name, string $cur): string
    {
        $h = '<select name="' . $name . '">';
        foreach (self::STATUSES as $k => $l) {
            $h .= '<option value="' . $k . '"' . ($cur === $k ? ' selected' : '') . '>' . $l . '</option>';
        }
        return $h . '</select>';
    }

    private function r_pages(): void
    {
        $h = '<div class="card"><table class="t"><tr><th>Pagina</th><th>Italiano</th><th>English</th><th></th></tr>';
        foreach ($this->store->listPages() as $p) {
            $h .= '<tr><td><b>' . self::h($p['i18n']['it']['title'] ?? $p['slug']) . '</b><div class="mut sm">' . self::h($p['slug']) . '</div></td>';
            foreach (Store::LANGS as $l) {
                $h .= '<td>' . View::pill($p['i18n'][$l]['status'] ?? 'missing') . '</td>';
            }
            $h .= '<td><a class="btn s" href="' . self::h($this->url('page', ['slug' => $p['slug']])) . '">Modifica</a></td></tr>';
        }
        $h .= '<tr><td><b>Privacy e Cookie policy</b></td><td colspan="2"><span class="mut">Testi legali</span></td><td><a class="btn s" href="' . self::h($this->url('text', ['doc' => 'legal'])) . '">Modifica</a></td></tr></table></div>';
        $this->page('Pagine del sito', $h, '<a class="btn p" href="' . self::h($this->url('page', ['new' => 1])) . '">＋ Nuova pagina</a>');
    }

    private const SECTION_SCHEMA = ['sections' => ['kicker' => '', 'heading' => '', 'blocks' => []], 'blocks' => ['type' => 'p', 'text' => ''], 'items' => '', 'columns' => '', 'rows' => ['', '']];

    private function r_page(): void
    {
        $slug = (string) ($_GET['slug'] ?? '');
        $new = isset($_GET['new']);
        $p = $new ? ['slug' => '', 'sort' => count($this->store->listPages()) + 1, 'i18n' => []] : $this->store->getPage($slug);
        if (!$p) {
            $this->go('pages', [], 'Pagina non trovata.', 'err');
        }
        $custom = $new || !in_array($slug, Store::FIXED_PAGES, true);
        if ($this->post() && !$new && ($_POST['do'] ?? '') === 'delete' && $custom) {
            $this->store->deletePage($slug, $this->user);
            $this->go('pages', [], 'Pagina eliminata. Pubblica per rimuoverla dal sito.');
        }
        if ($this->post()) {
            if ($new) {
                $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
                if (!Store::validCustomSlug($slug) || $this->store->getPage($slug)) {
                    throw new \InvalidArgumentException('Indirizzo non valido o già usato: usa solo lettere minuscole, numeri e trattini (es. «assistenza-tecnica»).');
                }
                $p['slug'] = $slug;
            }
            foreach (Store::LANGS as $l) {
                $old = $p['i18n'][$l] ?? [];
                $t = ['title' => trim((string) $_POST["title_$l"]), 'lead' => trim((string) $_POST["lead_$l"]), 'meta_description' => trim((string) $_POST["meta_$l"]),
                    'old_path' => $old['old_path'] ?? null, 'sections' => (array) $this->jpost("sections_$l", []), 'extra' => $old['extra'] ?? [], 'status' => $_POST["status_$l"] ?? 'ready'];
                if ($custom) {
                    $extra = $old['extra'] ?? [];
                    $ml = trim((string) ($_POST["menu_$l"] ?? ''));
                    if ($ml !== '') {
                        $extra['menu_label'] = $ml;
                    } else {
                        unset($extra['menu_label']);
                    }
                    $t['extra'] = $extra;
                }
                $t['intro'] = isset($_POST["intro_$l"]) ? trim((string) $_POST["intro_$l"]) : ($old['intro'] ?? null);
                $t['form'] = isset($_POST["form_$l"]) ? $this->jpost("form_$l", null) : ($old['form'] ?? null);
                if ($t['title'] === '') {
                    throw new \InvalidArgumentException('Il titolo è obbligatorio in entrambe le lingue.');
                }
                // keep optional keys absent when empty, exactly like the original content files
                foreach (['lead', 'intro', 'meta_description'] as $f) {
                    if ($t[$f] === '' && ($old[$f] ?? null) === null) {
                        $t[$f] = null;
                    }
                }
                $p['i18n'][$l] = $t;
            }
            $this->store->savePage($p, $this->user);
            $this->go('page', ['slug' => $p['slug']], 'Pagina salvata. Pubblica per vederla sul sito.');
        }
        $h = $custom
            ? '<p class="mut">Pagina personalizzata: compare agli indirizzi <code>/it/' . self::h($new ? 'indirizzo' : $slug) . '/</code> e <code>/en/' . self::h($new ? 'indirizzo' : $slug) . '/</code>. Compila il titolo in entrambe le lingue. «Voce di menu» la mostra nel menu e nel footer. Con stato «Bozza» non viene pubblicata. Blocchi disponibili: paragrafo, titoletto, elenco, immagine, tabella, pulsante, citazione.</p>'
            : '<p class="mut">Le pagine Home, Azienda e Contatti hanno una struttura fissa: qui modifichi i testi di ogni sezione e ogni casella. Il layout (grafica) si cambia con Claude.</p>';
        $h .= '<form method="post" data-guard>' . $this->csrf()
            . ($new ? '<div class="card"><label class="f">Indirizzo (uguale nelle due lingue)</label><input type="text" name="slug" pattern="[a-z0-9]+(-[a-z0-9]+)*" required placeholder="es. assistenza-tecnica"></div>' : '')
            . '<div class="grid g2">';
        foreach (['it' => 'Italiano', 'en' => 'English'] as $l => $ln) {
            $t = $p['i18n'][$l] ?? ['title' => '', 'lead' => '', 'intro' => null, 'meta_description' => '', 'sections' => [], 'extra' => [], 'form' => null, 'status' => 'ready'];
            $h .= '<div class="card"><div class="lang-h"><i>' . strtoupper($l) . '</i>' . $ln . '</div><label class="f">Titolo</label><input type="text" name="title_' . $l . '" value="' . self::h($t['title']) . '">'
                . '<label class="f">Sottotitolo / introduzione</label><textarea name="lead_' . $l . '" rows="3">' . self::h($t['lead'] ?? '') . '</textarea>'
                . ($t['intro'] !== null ? '<label class="f">Frase introduttiva del modulo</label><textarea name="intro_' . $l . '" rows="2">' . self::h($t['intro']) . '</textarea>' : '')
                . ($custom ? '<label class="f">Voce di menu (facoltativa)</label><input type="text" name="menu_' . $l . '" value="' . self::h($t['extra']['menu_label'] ?? '') . '">' : '')
                . '<label class="f">Descrizione per Google (meta description)</label><textarea name="meta_' . $l . '" rows="3">' . self::h($t['meta_description'] ?? '') . '</textarea>'
                . '<label class="f">Stato traduzione</label>' . $this->statusSelect("status_$l", $t['status'])
                . '<h3>Sezioni e blocchi</h3><input type="hidden" id="sections_' . $l . '" name="sections_' . $l . '" value="' . View::json($t['sections']) . '"><div class="tree-ed" data-input="#sections_' . $l . '" data-root="sections" data-schema="' . View::json(self::SECTION_SCHEMA) . '"></div>';
            if ($t['form'] !== null) {
                $h .= '<h3>Etichette del modulo</h3><input type="hidden" id="form_' . $l . '" name="form_' . $l . '" value="' . View::json($t['form']) . '"><div class="tree-ed" data-input="#form_' . $l . '"></div>';
            }
            $h .= '</div>';
        }
        $h .= '</div><div class="sticky"><a class="btn" href="' . self::h($this->url('pages')) . '">Annulla</a>' . ($custom && !$new ? '<button class="btn d" name="do" value="delete" formnovalidate data-confirm="Eliminare la pagina in entrambe le lingue?">Elimina pagina</button>' : '') . '<button class="btn p">Salva pagina</button></div></form>';
        $this->page($new ? 'Nuova pagina' : 'Pagina · ' . ($p['i18n']['it']['title'] ?? $slug), $h, $new ? '' : '<a class="btn" href="' . self::h($this->url('history', ['entity' => 'page', 'key' => $slug])) . '">Cronologia</a>');
    }

    private function r_services(): void
    {
        $h = '<div class="card"><table class="t"><tr><th>Servizio</th><th>Italiano</th><th>English</th><th></th></tr>';
        foreach ($this->store->listServices() as $s) {
            $h .= '<tr><td><b>' . self::h($s['i18n']['it']['title'] ?? $s['slug']) . '</b>' . ($s['published'] ? '' : ' <span class="pill bad">Non pubblicato</span>') . '<div class="mut sm">' . self::h($s['slug']) . '</div></td>';
            foreach (Store::LANGS as $l) {
                $h .= '<td>' . View::pill($s['i18n'][$l]['status'] ?? 'missing') . '</td>';
            }
            $h .= '<td><a class="btn s" href="' . self::h($this->url('service', ['slug' => $s['slug']])) . '">Modifica</a></td></tr>';
        }
        $this->page('Servizi', $h . '</table></div>', '<a class="btn p" href="' . self::h($this->url('service', ['new' => 1])) . '">＋ Nuovo servizio</a>');
    }

    private function r_service(): void
    {
        $new = isset($_GET['new']);
        $slug = (string) ($_GET['slug'] ?? '');
        $s = $new ? ['slug' => '', 'sort' => count($this->store->listServices()) + 1, 'published' => false, 'i18n' => ['it' => ['title' => '', 'body' => '', 'blocks' => [], 'old_path' => '', 'status' => 'draft'], 'en' => ['title' => '', 'body' => '', 'blocks' => [], 'old_path' => '', 'status' => 'draft']]]
            : $this->store->getService($slug);
        if (!$s) {
            $this->go('services', [], 'Servizio non trovato.', 'err');
        }
        if ($this->post()) {
            if (isset($_POST['delete'])) {
                $this->requireAdmin();
                $this->store->deleteService($slug, $this->user);
                $this->go('services', [], 'Servizio eliminato.');
            }
            $data = ['slug' => $new ? strtolower(trim((string) $_POST['slug'])) : $slug, 'sort' => (int) $_POST['sort'], 'published' => !empty($_POST['published']), 'i18n' => []];
            if ($new && $this->store->getService($data['slug'])) {
                throw new \InvalidArgumentException('Esiste già un servizio con questo indirizzo.');
            }
            foreach (Store::LANGS as $l) {
                $blocks = (array) $this->jpost("blocks_$l", []);
                $body = trim((string) $_POST["body_$l"]);
                $data['i18n'][$l] = ['title' => trim((string) $_POST["title_$l"]), 'body' => $body, 'blocks' => $blocks, 'old_path' => $s['i18n'][$l]['old_path'] ?? null, 'status' => $_POST["status_$l"] ?? 'ready'];
                if ($data['i18n'][$l]['title'] === '') {
                    throw new \InvalidArgumentException('Il titolo è obbligatorio in entrambe le lingue.');
                }
            }
            $this->store->saveService($data, $this->user);
            $this->go('service', ['slug' => $data['slug']], 'Servizio salvato.');
        }
        $h = '<form method="post" data-guard>' . $this->csrf() . '<div class="card"><div class="grid g3"><div><label class="f">Indirizzo (slug)</label><input type="text" name="slug" value="' . self::h($s['slug']) . '" ' . ($new ? 'required pattern="[a-z0-9][a-z0-9-]{1,118}"' : 'disabled') . '></div>'
            . '<div><label class="f">Ordine</label><input type="number" name="sort" value="' . (int) $s['sort'] . '"></div><div><label class="f">Visibilità</label><label><input type="checkbox" name="published" value="1"' . ($s['published'] ? ' checked' : '') . '> Pubblicato</label></div></div></div><div class="grid g2">';
        foreach (['it' => 'Italiano', 'en' => 'English'] as $l => $ln) {
            $t = $s['i18n'][$l];
            $h .= '<div class="card"><div class="lang-h"><i>' . strtoupper($l) . '</i>' . $ln . '</div><label class="f">Titolo</label><input type="text" name="title_' . $l . '" value="' . self::h($t['title']) . '">'
                . '<label class="f">Testo di anteprima (card nella home)</label><textarea name="body_' . $l . '" rows="5">' . self::h($t['body']) . '</textarea>'
                . '<label class="f">Stato traduzione</label>' . $this->statusSelect("status_$l", $t['status'])
                . '<h3>Contenuto della pagina</h3><input type="hidden" id="blocks_' . $l . '" name="blocks_' . $l . '" value="' . View::json($t['blocks']) . '"><div class="tree-ed" data-input="#blocks_' . $l . '" data-root="blocks" data-schema="' . View::json(self::SECTION_SCHEMA) . '"></div></div>';
        }
        $h .= '</div><div class="sticky"><a class="btn" href="' . self::h($this->url('services')) . '">Annulla</a><button class="btn p">Salva servizio</button></div></form>';
        if (!$new && $this->user['role'] === 'admin') {
            $h .= '<form method="post">' . $this->csrf() . '<input type="hidden" name="delete" value="1"><button class="btn d s" data-confirm="Eliminare questo servizio?">Elimina servizio</button></form>';
        }
        $this->page($new ? 'Nuovo servizio' : ($s['i18n']['it']['title'] ?: $slug), $h);
    }

    // ------------------------------------------------------------------ site texts: company data, UI labels, legal, featured selections
    private const DOCS = [
        'site' => ['Dati dell’azienda', 'Ragione sociale, P.IVA, REA, email, telefoni, indirizzo: usati in intestazione, piè di pagina, contatti e dati strutturati.', true],
        'strings' => ['Etichette, pulsanti e testi fissi', 'Menu, pulsanti, filtri del catalogo, testi del piè di pagina, banner «Hai un progetto?», ricerca, messaggi del modulo.', true],
        'legal' => ['Privacy e Cookie policy', 'Bozze da far validare a un consulente privacy. Segnaposto: [[mail]], [[garante]], {y} = anno.', true],
        'featured' => ['Selezioni in evidenza', 'Prodotti nel carosello della home, menu prodotti, ordine del catalogo, foto scelte per Azienda e Servizi (codice prodotto + numero foto).', false],
        'benefits' => ['Vantaggi dei prodotti', 'Elenchi puntati sotto l’introduzione di ogni scheda (si modificano anche dalla scheda prodotto).', false],
    ];

    private function r_texts(): void
    {
        $h = '<div class="grid g2">';
        foreach (self::DOCS as $k => [$t, $d]) {
            $h .= '<a class="card" style="display:block;color:inherit" href="' . self::h($this->url('text', ['doc' => $k])) . '"><h2>' . self::h($t) . '</h2><p class="mut">' . self::h($d) . '</p></a>';
        }
        $this->page('Testi del sito', $h . '</div>');
    }

    private function r_text(): void
    {
        $doc = (string) ($_GET['doc'] ?? '');
        if (!isset(self::DOCS[$doc])) {
            $this->go('texts');
        }
        [$title, $desc, $perLang] = self::DOCS[$doc];
        $langs = $perLang ? Store::LANGS : [''];
        if ($this->post()) {
            foreach ($langs as $l) {
                $data = $this->jpost("data_$l", null);
                if (!is_array($data)) {
                    throw new \InvalidArgumentException('Dati non validi.');
                }
                if ($doc === 'site') {
                    foreach (['name', 'vat', 'rea', 'email', 'address'] as $f) {
                        if (trim((string) ($data[$f] ?? '')) === '') {
                            throw new \InvalidArgumentException("Il campo «$f» è obbligatorio.");
                        }
                    }
                    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || count((array) ($data['phones'] ?? [])) < 2) {
                        throw new \InvalidArgumentException('Email non valida o telefoni mancanti (servono almeno 2 numeri: telefono e WhatsApp).');
                    }
                }
                $this->store->saveDoc($doc, $l, $data, $this->user, 'update', $perLang ? ($_POST["status_$l"] ?? 'ready') : null);
            }
            $this->go('text', ['doc' => $doc], 'Testi salvati. Pubblica per vederli sul sito.');
        }
        $h = '<p class="mut">' . self::h($desc) . '</p><form method="post" data-guard>' . $this->csrf() . '<div class="grid ' . ($perLang ? 'g2' : '') . '">';
        foreach ($langs as $l) {
            $h .= '<div class="card">' . ($perLang ? '<div class="lang-h"><i>' . strtoupper($l) . '</i>' . ($l === 'it' ? 'Italiano' : 'English') . '</div>' : '')
                . '<input type="hidden" id="data_' . $l . '" name="data_' . $l . '" value="' . View::json($this->store->getDoc($doc, $l) ?? []) . '"><div class="tree-ed" data-input="#data_' . $l . '"></div>'
                . ($perLang ? '<label class="f">Stato traduzione</label>' . $this->statusSelect("status_$l", $this->store->docStatus($doc, $l)) : '') . '</div>';
        }
        $h .= '</div><div class="sticky"><a class="btn" href="' . self::h($this->url('texts')) . '">Annulla</a><button class="btn p">Salva</button></div></form>';
        $this->page($title, $h, '<a class="btn" href="' . self::h($this->url('history', ['entity' => 'doc', 'key' => $doc])) . '">Cronologia</a>');
    }

    private function r_translations(): void
    {
        $miss = $this->missingTranslations();
        $h = '<div class="card"><h2>Stato delle traduzioni</h2>';
        if (!$miss) {
            $h .= '<p>Tutti i contenuti sono presenti e segnati come «Pronta» in italiano e inglese.</p>';
        } else {
            $h .= '<table class="t"><tr><th>Contenuto</th><th>Lingua</th><th>Stato</th></tr>';
            foreach ($miss as $m) {
                $h .= '<tr><td><a href="' . self::h($m['url']) . '">' . self::h($m['label']) . '</a></td><td>' . strtoupper($m['lang']) . '</td><td>' . View::pill($m['status']) . '</td></tr>';
            }
            $h .= '</table>';
        }
        $this->page('Traduzioni', $h . '</div><p class="mut">Ogni scheda ha un selettore «Stato traduzione» per lingua: Bozza → Da rivedere → Pronta.</p>');
    }

    // ------------------------------------------------------------------ media
    private function r_media(): void
    {
        $media = new Media($this->db, $this->siteRoot);
        if ($this->post()) {
            if (isset($_POST['alt_file'])) {
                $this->db->run('UPDATE media SET alt_it=?, alt_en=? WHERE file=?', [trim((string) $_POST['alt_it']), trim((string) $_POST['alt_en']), $_POST['alt_file']]);
                $this->go('media', [], 'Testi alternativi salvati.');
            }
            $n = 0;
            $files = $_FILES['img'] ?? null;
            if ($files && is_array($files['name'])) {
                foreach ($files['name'] as $i => $name) {
                    if ($name === '') {
                        continue;
                    }
                    $media->addImage(['name' => $name, 'tmp_name' => $files['tmp_name'][$i], 'size' => $files['size'][$i], 'error' => $files['error'][$i]], $this->user);
                    $n++;
                }
            }
            $this->go('media', [], $n ? "$n foto caricate e ottimizzate. Ora puoi aggiungerle alle schede prodotto." : 'Nessun file selezionato.', $n ? 'ok' : 'warn');
        }
        $h = '<div class="card"><h2>Carica foto</h2><form method="post" enctype="multipart/form-data">' . $this->csrf() . '<input type="file" name="img[]" accept="image/jpeg,image/png,image/webp" multiple required> <button class="btn p">Carica e ottimizza</button><p class="mut sm">JPG, PNG o WebP (max 25 MB ciascuna). Vengono create automaticamente le versioni leggere per mobile e desktop.</p></form></div>';
        $h .= '<div class="card"><h2>Libreria foto</h2><div class="imgs">';
        foreach ($media->images() as $m) {
            $h .= '<div class="im"><img src="' . self::h($m['thumb']) . '" alt="" loading="lazy"><div><b>' . self::h($m['file']) . '</b><br>' . (int) $m['width'] . '×' . (int) $m['height'] . '</div></div>';
        }
        $h .= '</div></div><div class="card"><h2>Schede tecniche PDF</h2><table class="t"><tr><th>Prodotto</th><th>File</th></tr>';
        foreach ($this->store->listProducts() as $p) {
            $f = $this->siteRoot . '/assets/docs/' . $p['slug'] . '.pdf';
            $h .= '<tr><td><a href="' . self::h($this->url('product', ['slug' => $p['slug']])) . '">' . self::h($p['code']) . '</a></td><td>' . (is_file($f) ? '<a href="/assets/docs/' . self::h($p['slug']) . '.pdf" target="_blank" rel="noopener">' . self::h($p['slug']) . '.pdf</a> · ' . round(filesize($f) / 1024) . ' KB' : '<span class="mut">non caricato</span>') . '</td></tr>';
        }
        $this->page('Foto e documenti', $h . '</table><p class="mut sm">Per sostituire un PDF apri la scheda del prodotto → «Documenti».</p></div>');
    }

    // ------------------------------------------------------------------ requests (contact form archive)
    private function r_requests(): void
    {
        if ($this->post()) {
            $id = (int) $_POST['id'];
            $st = in_array($_POST['status'] ?? '', ['new', 'handled', 'spam'], true) ? $_POST['status'] : 'new';
            $this->db->run('UPDATE requests SET status=?, note=?, handled_by=?, handled_at=? WHERE id=?', [$st, trim((string) ($_POST['note'] ?? '')), $this->user['name'], gmdate('Y-m-d H:i:s'), $id]);
            $this->go('requests', ['id' => $id], 'Richiesta aggiornata.');
        }
        if (isset($_GET['csv'])) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="richieste.csv"');
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");
            fputcsv($o, ['Data', 'Lingua', 'Nome', 'Azienda', 'Email', 'Telefono', 'Prodotto', 'Messaggio', 'Stato', 'Nota']);
            foreach ($this->db->all('SELECT * FROM requests ORDER BY id DESC') as $r) {
                fputcsv($o, array_map(static fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v, [View::dt($r['created_at']), $r['lang'], $r['name'], $r['company'], $r['email'], $r['phone'], $r['product'], $r['message'], $r['status'], $r['note']]));
            }
            return;
        }
        $id = (int) ($_GET['id'] ?? 0);
        $h = '<div class="grid g2"><div class="card"><table class="t"><tr><th>Data</th><th>Da</th><th>Stato</th></tr>';
        $names = ['new' => ['Nuova', 'warn'], 'handled' => ['Gestita', 'ok'], 'spam' => ['Spam', 'bad']];
        foreach ($this->db->all('SELECT id, created_at, name, email, status, product FROM requests ORDER BY id DESC LIMIT 200') as $r) {
            $h .= '<tr><td><a href="' . self::h($this->url('requests', ['id' => $r['id']])) . '">' . self::h(View::dt($r['created_at'])) . '</a></td><td>' . self::h($r['name'] ?: $r['email']) . ($r['product'] ? '<div class="mut sm">' . self::h($r['product']) . '</div>' : '') . '</td><td><span class="pill ' . $names[$r['status']][1] . '">' . $names[$r['status']][0] . '</span></td></tr>';
        }
        $h .= '</table><p class="mut sm">Le richieste arrivano anche via email a ' . self::h($this->store->setting('mail_to') ?: 'info@ital-therm.it') . '. Qui restano archiviate.</p></div><div>';
        if ($id && ($r = $this->db->one('SELECT * FROM requests WHERE id=?', [$id]))) {
            $h .= '<div class="card"><h2>' . self::h($r['name'] ?: $r['email']) . '</h2><p class="mut sm">' . self::h(View::dt($r['created_at'])) . ' · lingua ' . self::h(strtoupper((string) $r['lang'])) . '</p>'
                . '<p><b>Email:</b> <a href="mailto:' . self::h($r['email']) . '">' . self::h($r['email']) . '</a>' . ($r['phone'] ? '<br><b>Telefono:</b> ' . self::h($r['phone']) : '') . ($r['company'] ? '<br><b>Azienda:</b> ' . self::h($r['company']) : '') . ($r['product'] ? '<br><b>Prodotto:</b> ' . self::h($r['product']) : '') . '<br><b>Privacy:</b> informativa accettata il ' . self::h(View::dt($r['created_at'])) . '</p>'
                . '<div style="white-space:pre-wrap;border-left:3px solid var(--line);padding-left:12px">' . self::h($r['message']) . '</div>'
                . '<form method="post">' . $this->csrf() . '<input type="hidden" name="id" value="' . $id . '"><label class="f">Stato</label><select name="status">';
            foreach ($names as $k => [$l]) {
                $h .= '<option value="' . $k . '"' . ($r['status'] === $k ? ' selected' : '') . '>' . $l . '</option>';
            }
            $h .= '</select><label class="f">Nota interna</label><textarea name="note">' . self::h($r['note']) . '</textarea><p><button class="btn p">Salva</button></p>'
                . ($r['handled_by'] ? '<p class="mut sm">Ultimo aggiornamento: ' . self::h($r['handled_by']) . ', ' . self::h(View::dt($r['handled_at'])) . '</p>' : '') . '</form></div>';
        } else {
            $h .= '<div class="card mut">Seleziona una richiesta.</div>';
        }
        $this->page('Richieste dal sito', $h . '</div>', '<a class="btn" href="' . self::h($this->url('requests', ['csv' => 1])) . '">Esporta CSV</a>');
    }

    // ------------------------------------------------------------------ stats
    private function r_stats(): void
    {
        if ($this->post() && isset($_POST['stats_toggle'])) {
            $this->requireAdmin();
            $this->store->setSetting('stats_enabled', !empty($_POST['stats_on']) ? '1' : '0');
            $this->go('stats', [], 'Impostazione salvata. Pubblica il sito per applicarla.');
        }
        Stats::purge($this->db);
        $days = (int) ($_GET['d'] ?? 30);
        $names = [];
        foreach ($this->db->all("SELECT p.slug, p.code, (SELECT title FROM product_i18n i WHERE i.slug=p.slug AND i.lang='it') t FROM products p") as $r) {
            $names[$r['slug']] = (string) $r['code'];
        }
        $view = new StatsView($this->db, fn (array $q) => $this->url('stats', $q), $names);
        if (isset($_GET['csv'])) {
            $view->csv($days);
            return;
        }
        if (isset($_GET['v'])) {
            $this->page('Statistiche · visita', $view->visit((string) $_GET['v'], $days));
            return;
        }
        $on = $this->store->setting('stats_enabled', '0') === '1';
        $h = '';
        foreach (['it' => 'italiana', 'en' => 'inglese'] as $l => $n) {
            if ($on && Stats::legalConflict($this->store->getDoc('legal', $l) ?? [], $l)) {
                $h .= '<div class="flash warn">L’informativa ' . $n . ' è stata modificata a mano e parla ancora del cookie «it_notice»: controllala in Testi → Privacy e cookie.</div>';
            }
        }
        $h .= $view->overview($days);
        $h .= '<div class="card" style="margin-top:18px"><h2>Impostazioni</h2><form method="post" class="row wrap">' . $this->csrf() . '<label><input type="checkbox" name="stats_on" value="1"' . ($on ? ' checked' : '') . '> Raccogli le statistiche di visita</label><input type="hidden" name="stats_toggle" value="1"><button class="btn s">Salva</button></form>'
            . '<p class="mut sm">Premi «Pubblica» dopo ogni cambio: avviso con «Accetta / Rifiuta», informativa privacy e cookie policy si aggiornano insieme. I totali sono anonimi e contano tutti; il percorso della singola visita si registra solo con il consenso. L’indirizzo IP non viene salvato. I bot noti sono esclusi.</p></div>';
        $this->page('Statistiche', $h);
    }

    // ------------------------------------------------------------------ history
    private function r_history(): void
    {
        if ($this->post() && !empty($_POST['restore'])) {
            $r = $this->store->restoreRevision((int) $_POST['restore'], $this->user);
            $this->go('history', [], $r ? 'Versione ripristinata. Pubblica per applicarla al sito.' : 'Versione non trovata.', $r ? 'ok' : 'err');
        }
        $e = isset($_GET['entity']) ? (string) $_GET['entity'] : null;
        $k = isset($_GET['key']) ? (string) $_GET['key'] : null;
        $this->page('Changelog · cronologia delle modifiche', '<div class="card">' . $this->revTable($this->store->revisions($e, $k, 300), true) . '</div>');
    }

    // ------------------------------------------------------------------ redirects (custom, applied on publish)
    private function r_settings(): void
    {
        $this->requireAdmin();
        if ($this->post()) {
            $url = rtrim(trim((string) $_POST['site_url']), '/');
            if ($url !== '' && !preg_match('{^https?://[a-z0-9]([a-z0-9.-]*[a-z0-9])?(:\d{1,5})?$}i', $url)) {
                throw new \InvalidArgumentException('Indirizzo del sito non valido: scrivi solo il dominio, es. https://italtherm.keyidea.it');
            }
            foreach (['mail_to' => 'destinatario', 'mail_bcc' => 'copia nascosta', 'mail_from' => 'mittente'] as $k => $lbl) {
                $v = trim((string) $_POST[$k]);
                if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException("Indirizzo email non valido: $lbl.");
                }
                $this->store->setSetting($k, $v);
            }
            $this->store->setSetting('mail_ack', !empty($_POST['mail_ack']) ? '1' : '0');
            $this->store->setSetting('site_url', $url);
            $this->store->setSetting('noindex', !empty($_POST['noindex']) ? '1' : '0');
            $this->store->setSetting('dirty', gmdate('Y-m-d H:i:s'));
            $this->go('settings', [], 'Impostazioni salvate. Premi «Pubblica» per rigenerare le pagine con il nuovo indirizzo.');
        }
        $g = fn (string $k, string $d = '') => $this->store->setting($k, $d) ?? $d;
        $h = '<form method="post" data-guard>' . $this->csrf() . '<div class="card" style="max-width:720px"><h2>Indirizzo del sito</h2>'
            . '<label class="f">Indirizzo pubblico (senza / finale)</label><input type="text" name="site_url" value="' . self::h($g('site_url')) . '" placeholder="automatico">'
            . '<p class="mut sm">Usato per canonical, hreflang, sitemap e dati strutturati. <b>Vuoto = automatico</b>: a ogni «Pubblica» viene usato l’indirizzo da cui stai lavorando nel pannello, quindi il sito funziona su qualsiasi dominio o sottodominio senza configurare nulla. Compilalo solo se vuoi forzare un indirizzo preciso (es. <code>https://ital-therm.it</code>).</p>'
            . '<label><input type="checkbox" name="noindex" value="1"' . ($g('noindex', '0') === '1' ? ' checked' : '') . '> Sito di prova: nascondi ai motori di ricerca (robots.txt + noindex)</label>'
            . '<p class="mut sm">Da togliere quando il sito va in produzione.</p></div>'
            . '<div class="card" style="max-width:720px"><h2>Email del modulo contatti</h2>'
            . '<label class="f">Destinatario delle richieste</label><input type="text" name="mail_to" value="' . self::h($g('mail_to')) . '" placeholder="info@ital-therm.it">'
            . '<label class="f">Copia nascosta</label><input type="text" name="mail_bcc" value="' . self::h($g('mail_bcc')) . '" placeholder="facoltativa">'
            . '<p class="mut sm">Riceve la stessa email in un invio separato: il destinatario non la vede, e se la casella principale rifiuta il messaggio la copia arriva lo stesso. Chi la riceve tratta dati personali dei clienti: va nominato responsabile del trattamento.</p>'
            . '<label class="f">Mittente</label><input type="text" name="mail_from" value="' . self::h($g('mail_from')) . '" placeholder="info@ital-therm.it">'
            . '<p class="mut sm">Vuoti = info@ital-therm.it. Durante i test metti il tuo indirizzo come destinatario, così le prove non arrivano al cliente; come mittente conviene un indirizzo del dominio che ospita il sito (es. no-reply@keyidea.it) per evitare lo spam.</p>'
            . '<label><input type="checkbox" name="mail_ack" value="1"' . ($g('mail_ack', '1') !== '0' ? ' checked' : '') . '> Invia al cliente un’email di conferma nella sua lingua</label>'
            . '<p class="mut sm">Dice solo che la richiesta è arrivata: non ripete il testo scritto nel modulo. Una per ogni richiesta, al massimo tre all’ora per indirizzo.</p></div>'
            . '<div class="sticky"><button class="btn p">Salva impostazioni</button></div></form>';
        $this->page('Impostazioni', $h);
    }

    private function r_redirects(): void
    {
        $this->requireAdmin();
        if ($this->post()) {
            if (isset($_POST['del'])) {
                $this->db->run('DELETE FROM redirects WHERE id=?', [(int) $_POST['del']]);
                $this->go('redirects', [], 'Redirect eliminato. Pubblica per applicarlo.');
            }
            $from = '/' . ltrim(trim((string) $_POST['from']), '/');
            $to = trim((string) $_POST['to']);
            if (!preg_match('#^/[A-Za-z0-9/_.%~-]*$#', $from) || preg_match('#^/(admin|_app)(/|$)#i', $from) || !preg_match('{^/(?!/)[A-Za-z0-9/_.%~?=&#-]*$}', $to)) {
                throw new \InvalidArgumentException('Indirizzi non validi: usa percorsi come /vecchia-pagina/ e una destinazione interna al sito come /it/prodotti/');
            }
            $this->db->upsert('redirects', ['from_path' => $from, 'to_path' => $to, 'code' => in_array((int) $_POST['code'], [301, 302, 410], true) ? (int) $_POST['code'] : 301, 'note' => trim((string) $_POST['note']), 'created_at' => gmdate('Y-m-d H:i:s')], ['from_path']);
            $this->store->revision('redirect', $from, '', 'create', ['from' => $from, 'to' => $to], $this->user, "$from → $to");
            $this->go('redirects', [], 'Redirect salvato. Pubblica per applicarlo.');
        }
        $h = '<div class="card"><h2>Nuovo redirect</h2><form method="post" class="grid g4">' . $this->csrf() . '<div><label class="f">Da (vecchio indirizzo)</label><input type="text" name="from" placeholder="/vecchia-pagina/" required></div><div><label class="f">A (nuovo indirizzo)</label><input type="text" name="to" placeholder="/it/prodotti/" required></div>'
            . '<div><label class="f">Tipo</label><select name="code"><option value="301">301 permanente</option><option value="302">302 temporaneo</option><option value="410">410 rimosso</option></select></div><div><label class="f">Nota</label><input type="text" name="note"></div><div><button class="btn p">Aggiungi</button></div></form></div>'
            . '<div class="card"><h2>Redirect personalizzati</h2><table class="t"><tr><th>Da</th><th>A</th><th>Tipo</th><th>Nota</th><th></th></tr>';
        foreach ($this->db->all('SELECT * FROM redirects ORDER BY id DESC') as $r) {
            $h .= '<tr><td>' . self::h($r['from_path']) . '</td><td>' . self::h($r['to_path']) . '</td><td>' . (int) $r['code'] . '</td><td>' . self::h($r['note']) . '</td><td><form method="post" style="margin:0">' . $this->csrf() . '<input type="hidden" name="del" value="' . (int) $r['id'] . '"><button class="btn s d" data-confirm="Eliminare il redirect?">✕</button></form></td></tr>';
        }
        $this->page('Redirect', $h . '</table><p class="mut sm">Oltre a questi, il sito mantiene automaticamente i redirect dalle vecchie pagine WordPress (prodotti, servizi, categorie).</p></div>');
    }

    // ------------------------------------------------------------------ users (admin)
    private function r_users(): void
    {
        $this->requireAdmin();
        if ($this->post()) {
            if (isset($_POST['new_email'])) {
                $this->auth->createUser((string) $_POST['new_email'], (string) $_POST['new_name'], (string) $_POST['new_pass'], (string) $_POST['new_role']);
                $this->go('users', [], 'Utente creato.');
            }
            $id = (int) ($_POST['id'] ?? 0);
            if (isset($_POST['toggle'])) {
                if ($id === $this->user['id']) {
                    throw new \InvalidArgumentException('Non puoi disattivare il tuo stesso account.');
                }
                $this->db->run('UPDATE users SET active=1-active WHERE id=?', [$id]);
                $this->go('users', [], 'Stato utente aggiornato.');
            }
            if (isset($_POST['reset'])) {
                if ($pw = Auth::passwordProblem((string) $_POST['reset_pass'])) {
                    throw new \InvalidArgumentException($pw);
                }
                $this->db->run('UPDATE users SET pass_hash=? WHERE id=?', [password_hash((string) $_POST['reset_pass'], PASSWORD_DEFAULT), $id]);
                $this->go('users', [], 'Password reimpostata.');
            }
        }
        $h = '<div class="card"><h2>Nuovo utente</h2><form method="post" class="grid g4">' . $this->csrf() . '<div><label class="f">Nome</label><input type="text" name="new_name" required></div><div><label class="f">Email</label><input type="email" name="new_email" required></div>'
            . '<div><label class="f">Password iniziale</label><input type="password" name="new_pass" autocomplete="new-password" required></div><div><label class="f">Ruolo</label><select name="new_role"><option value="editor">Redattore (contenuti)</option><option value="admin">Amministratore</option></select></div><div><button class="btn p">Crea utente</button></div></form></div>'
            . '<div class="card"><table class="t"><tr><th>Nome</th><th>Ruolo</th><th>Ultimo accesso</th><th></th></tr>';
        foreach ($this->db->all('SELECT * FROM users ORDER BY id') as $u) {
            $h .= '<tr><td><b>' . self::h($u['name']) . '</b><div class="mut sm">' . self::h($u['email']) . '</div></td><td>' . ($u['role'] === 'admin' ? 'Amministratore' : 'Redattore') . ($u['active'] ? '' : ' <span class="pill bad">Disattivato</span>') . '</td><td>' . self::h(View::dt($u['last_login'])) . '</td><td>'
                . '<form method="post" class="row wrap" style="margin:0">' . $this->csrf() . '<input type="hidden" name="id" value="' . (int) $u['id'] . '"><input type="password" name="reset_pass" placeholder="nuova password" autocomplete="new-password" style="width:150px"><button class="btn s" name="reset" value="1">Reimposta</button><button class="btn s" name="toggle" value="1">' . ($u['active'] ? 'Disattiva' : 'Riattiva') . '</button></form></td></tr>';
        }
        $this->page('Utenti', $h . '</table></div>');
    }

    // ------------------------------------------------------------------ tools: publish, export/import (sync with repository / Claude)
    private function r_publish(): void
    {
        if (!$this->post()) {
            $this->go('dash');
        }
        try {
            $r = (new Publisher($this->store, $this->siteRoot, APP_ROOT))->publish($this->user);
            $this->go('dash', [], "Sito pubblicato: {$r['files']} file aggiornati" . ($r['removed'] ? ", {$r['removed']} rimossi" : '') . '.');
        } catch (\Throwable $e) {
            $this->go('dash', [], 'Pubblicazione non riuscita: ' . $e->getMessage(), 'err');
        }
    }

    private function r_tools(): void
    {
        $this->requireAdmin();
        if (isset($_GET['export'])) {
            $b = $this->store->exportBundle(false);
            $tmp = tempnam(sys_get_temp_dir(), 'itx');
            $dir = $tmp . '_d';
            Store::bundleToFiles($b, $dir . '/content');
            $zip = new \ZipArchive();
            $zip->open($tmp . '.zip', \ZipArchive::CREATE);
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                $zip->addFile($f->getPathname(), substr($f->getPathname(), strlen($dir) + 1));
            }
            $zip->close();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="italtherm-contenuti-' . gmdate('Ymd-His') . '.zip"');
            readfile($tmp . '.zip');
            @unlink($tmp . '.zip');
            @unlink($tmp);
            return;
        }
        if ($this->post()) {
            if (empty($_FILES['bundle']['tmp_name']) || $_FILES['bundle']['error'] !== UPLOAD_ERR_OK) {
                throw new \InvalidArgumentException('Seleziona il file .zip esportato.');
            }
            $dir = sys_get_temp_dir() . '/itimp' . bin2hex(random_bytes(4));
            $zip = new \ZipArchive();
            if ($zip->open($_FILES['bundle']['tmp_name']) !== true) {
                throw new \InvalidArgumentException('File zip non valido.');
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if (str_contains($n, '..') || !preg_match('#^content/[A-Za-z0-9_./-]+\.json$#', $n)) {
                    if (!str_ends_with($n, '/')) {
                        throw new \InvalidArgumentException("Il file contiene voci non ammesse ($n).");
                    }
                }
            }
            $zip->extractTo($dir);
            $zip->close();
            $bundle = Store::bundleFromFiles($dir . '/content');
            if (empty($_POST['confirm_replace'])) {
                throw new \InvalidArgumentException('Conferma la sostituzione dei contenuti.');
            }
            $this->store->revision('doc', 'backup-prima-import', '', 'update', $this->store->exportBundle(false), $this->user, 'Copia di sicurezza prima dell’importazione');
            $n = $this->store->importBundle($bundle, $this->user, true);
            $this->go('tools', [], 'Importazione completata: ' . $n['products'] . ' prodotti, ' . $n['services'] . ' servizi, ' . $n['pages'] . ' pagine. Pubblica per applicare.');
        }
        $h = '<div class="grid g2"><div class="card"><h2>Esporta i contenuti</h2><p class="mut">Scarica tutti i contenuti (testi IT/EN, tabelle, selezioni) come file JSON nel formato del repository. Serve per fare modifiche con Claude, per backup o per spostare il sito.</p><a class="btn p" href="' . self::h($this->url('tools', ['export' => 1])) . '">Scarica contenuti (.zip)</a></div>'
            . '<div class="card"><h2>Importa i contenuti</h2><p class="mut">Carica uno .zip esportato (anche modificato da Claude). <b>Sostituisce</b> prodotti, pagine, servizi e testi attuali. Prima viene salvata una copia di sicurezza nella cronologia.</p><form method="post" enctype="multipart/form-data">' . $this->csrf()
            . '<input type="file" name="bundle" accept=".zip" required><p><label><input type="checkbox" name="confirm_replace" value="1"> Ho capito: i contenuti attuali verranno sostituiti</label></p><button class="btn d" data-confirm="Sostituire tutti i contenuti con quelli del file?">Importa</button></form></div></div>'
            . '<div class="card"><h2>Stato del sistema</h2><table class="t"><tr><td>Versione PHP</td><td>' . PHP_VERSION . '</td></tr><tr><td>Database</td><td>' . self::h($this->db->val('SELECT VERSION()') ?? 'SQLite') . '</td></tr><tr><td>Schema</td><td>v' . self::h($this->store->setting('schema_version')) . '</td></tr><tr><td>GD / WebP</td><td>' . (function_exists('imagewebp') ? 'ok' : 'mancante') . '</td></tr><tr><td>Cartella del sito scrivibile</td><td>' . (is_writable($this->siteRoot) ? 'sì' : 'NO') . '</td></tr></table></div>';
        $this->page('Strumenti', $h);
    }
}
