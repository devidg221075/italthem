<?php
declare(strict_types=1);

namespace Italtherm\App;

/**
 * Visit statistics, first party only. Two separate levels:
 *  - anonymous totals for everybody (stat_daily, page_hits): counters per day, no IP, no identifiers, no link between two page views;
 *  - single visits (stat_visits, stat_views): only after "Accept" in the notice, with a random code that lives in the browser tab.
 * The IP address is never stored in either level.
 */
final class Stats
{
    public const KEEP_VISITS_DAYS = 90;
    public const KEEP_TOTALS_MONTHS = 25;
    private const MAX_VALUES = 200;      // distinct values per day and dimension: a script cannot fill the table
    private const MAX_VISITS_DAY = 5000;
    private const MAX_VIEWS = 200;
    private const SESSION = 1800;
    public const SCREENS = ['xs' => 'Fino a 479 px (telefono)', 's' => '480–767 px (telefono grande)', 'm' => '768–1023 px (tablet)', 'l' => '1024–1439 px (portatile)', 'xl' => '1440–1919 px (desktop)', 'xxl' => 'Da 1920 px (schermo grande)'];
    public const ACTIONS = ['tel' => 'Clic sul telefono', 'mail' => 'Clic sull’email', 'wa' => 'Clic su WhatsApp', 'pdf' => 'Apertura di un PDF'];

    public static function sameSite(array $server): bool
    {
        $o = (string) ($server['HTTP_ORIGIN'] ?? '');
        return $o === '' || strcasecmp((string) preg_replace('{^https?://}i', '', $o), (string) ($server['HTTP_HOST'] ?? '')) === 0;
    }

    /** Endpoint logic of hit.php. `$b` = posted fields, `$path` = ?p=. */
    public static function collect(Db $db, string $path, array $b, string $ua, string $langHeader, ?int $now = null): void
    {
        $now ??= time();
        if ($db->val("SELECT v FROM settings WHERE k='stats_enabled'") !== '1') {
            return;
        }
        $f = static fn (string $k, int $max = 190): string => is_string($b[$k] ?? null) ? mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F<>]+/u', '', $b[$k])), 0, $max) : '';
        $visit = preg_match('/^[a-f0-9]{32}$/', $f('v')) ? $f('v') : '';
        $type = $f('t', 1) ?: 'a';
        if ($type === 'x') { // consent withdrawn: the visit is deleted
            $db->run('DELETE FROM stat_views WHERE visit_id=?', [$visit]);
            $db->run('DELETE FROM stat_visits WHERE id=?', [$visit]);
            return;
        }
        // only pages that really exist (no table flooding with random paths)
        $pub = json_decode((string) $db->val("SELECT v FROM settings WHERE k='published_files'"), true) ?: [];
        $exists = static fn (string $p): bool => (bool) preg_match('#^/(en|it)/[a-z0-9/_-]*$#i', $p) && in_array(ltrim(rtrim($p, '/') . '/index.html', '/'), $pub, true);
        if (!$exists($path)) {
            return;
        }
        $day = gmdate('Y-m-d', $now);
        if ($type === 'e') {
            if (isset(self::ACTIONS[$f('k')])) {
                self::add($db, $day, 'action', $f('k') . ' ' . $path);
            }
            return;
        }
        if ($type === 'd') { // seconds on a page of a consented visit
            self::seconds($db, $visit, (int) $f('n'), (int) $f('s'));
            return;
        }
        $dev = self::device($ua);
        $src = self::source($f('r'), $f('us', 60), $f('um', 60));
        $camp = trim(implode(' / ', array_filter([$f('us', 60), $f('um', 60), $f('uc', 60)])));
        $country = self::country($f('z', 60));
        $lang = preg_match('/^[a-z]{2}/i', $langHeader, $m) ? strtolower($m[0]) : '';
        if ($type === 'v') {
            if ($visit !== '') {
                self::visit($db, $visit, $path, (int) $f('n'), $now, [
                    'channel' => $src[0], 'source' => $src[1], 'campaign' => $camp, 'country' => $country, 'lang' => $lang, 'device' => $dev[0], 'browser' => $dev[1], 'os' => $dev[2],
                    'screen' => preg_match('/^\d{2,5}x\d{2,5}$/', $f('w', 12)) ? $f('w', 12) : '', 'viewport' => preg_match('/^\d{2,5}x\d{2,5}$/', $f('vp', 12)) ? $f('vp', 12) : '',
                ]);
                self::seconds($db, $visit, (int) $f('n') - 1, (int) $f('ps'));
            }
            return;
        }
        // ---- anonymous totals
        $db->tx(static function (Db $db) use ($day, $path, $f, $exists, $dev, $src, $camp, $country, $lang, $now): void {
            $db->run('INSERT INTO page_hits (day, path, hits) VALUES (?,?,1) ' . self::plusOne($db, 'day, path'), [$day, $path]);
            if ($f('t') === '') {
                return; // page still open with the previous script: only the page counter
            }
            self::add($db, $day, 'hour', (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone('Europe/Rome'))->format('H'));
            $from = $f('f');
            if ($from !== '' && $from !== $path && $exists($from)) {
                self::add($db, $day, 'step', "$from > $path");
            }
            if ($f('e') !== '1') {
                return;
            }
            // first page of a visit
            foreach (['entry' => $path, 'channel' => $src[0], 'source' => $src[1], 'campaign' => $camp, 'country' => $country, 'lang' => $lang, 'device' => $dev[0], 'browser' => $dev[1], 'os' => $dev[2], 'screen' => isset(self::SCREENS[$f('w')]) ? $f('w') : ''] as $dim => $val) {
                if ($val !== '') {
                    self::add($db, $day, $dim, $val);
                }
            }
        });
        if (random_int(1, 200) === 1) {
            self::purge($db, $now);
        }
    }

    private static function plusOne(Db $db, string $keys): string
    {
        return $db->sqlite ? "ON CONFLICT($keys) DO UPDATE SET hits=hits+1" : 'ON DUPLICATE KEY UPDATE hits=hits+1';
    }

    private static function add(Db $db, string $day, string $dim, string $val): void
    {
        if (mb_strlen($val) > 190) {
            return;
        }
        if ($db->val('SELECT hits FROM stat_daily WHERE day=? AND dim=? AND val=?', [$day, $dim, $val]) === null
            && (int) $db->val('SELECT COUNT(*) FROM stat_daily WHERE day=? AND dim=?', [$day, $dim]) >= self::MAX_VALUES) {
            $val = 'altro';
        }
        $db->run('INSERT INTO stat_daily (day, dim, val, hits) VALUES (?,?,?,1) ' . self::plusOne($db, 'day, dim, val'), [$day, $dim, $val]);
    }

    private static function visit(Db $db, string $id, string $path, int $seq, int $now, array $data): void
    {
        $at = gmdate('Y-m-d H:i:s', $now);
        $seq = max(1, min(self::MAX_VIEWS, $seq));
        $row = $db->one('SELECT last_at FROM stat_visits WHERE id=?', [$id]);
        if (!$row) {
            if ((int) $db->val('SELECT COUNT(*) FROM stat_visits WHERE started_at>=?', [gmdate('Y-m-d 00:00:00', $now)]) >= self::MAX_VISITS_DAY) {
                return;
            }
            $db->upsert('stat_visits', ['id' => $id, 'started_at' => $at, 'last_at' => $at] + $data, ['id']);
        } elseif (strtotime($row['last_at'] . ' UTC') < $now - 2 * self::SESSION) {
            return;
        } else {
            $db->run('UPDATE stat_visits SET last_at=? WHERE id=?', [$at, $id]);
        }
        if ($db->val('SELECT id FROM stat_views WHERE visit_id=? AND seq=?', [$id, $seq]) === null) {
            $db->run('INSERT INTO stat_views (visit_id, seq, path, at, secs) VALUES (?,?,?,?,0)', [$id, $seq, $path, $at]);
        }
    }

    private static function seconds(Db $db, string $visit, int $seq, int $secs): void
    {
        $secs = max(0, min(3600, $secs));
        $db->run('UPDATE stat_views SET secs=? WHERE visit_id=? AND seq=? AND secs<?', [$secs, $visit, $seq, $secs]);
    }

    public static function purge(Db $db, ?int $now = null): void
    {
        $now ??= time();
        $old = gmdate('Y-m-d H:i:s', $now - self::KEEP_VISITS_DAYS * 86400);
        $db->run('DELETE FROM stat_views WHERE at<?', [$old]);
        $db->run('DELETE FROM stat_visits WHERE last_at<?', [$old]);
        $day = gmdate('Y-m-d', strtotime('-' . self::KEEP_TOTALS_MONTHS . ' months', $now));
        $db->run('DELETE FROM stat_daily WHERE day<?', [$day]);
        $db->run('DELETE FROM page_hits WHERE day<?', [$day]);
    }

    /** @return array{0:string,1:string,2:string} device, browser, system: families only, no versions */
    public static function device(string $ua): array
    {
        $pick = static function (array $map, string $else) use ($ua): string {
            foreach ($map as $name => $re) {
                if (preg_match($re, $ua)) {
                    return $name;
                }
            }
            return $else;
        };
        return [
            $pick(['Tablet' => '/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', 'Telefono' => '/Mobi|iPhone|iPod|Android/i'], 'Computer'),
            $pick(['Edge' => '/Edg(e|A|iOS)?\//', 'Opera' => '/OPR\/|Opera/', 'Samsung Internet' => '/SamsungBrowser/', 'Firefox' => '/Firefox|FxiOS/', 'Chrome' => '/Chrome|CriOS/', 'Safari' => '/Safari|AppleWebKit/'], 'Altro'),
            $pick(['iOS / iPadOS' => '/iPhone|iPad|iPod/', 'Android' => '/Android/', 'Windows' => '/Windows/', 'macOS' => '/Macintosh|Mac OS X/', 'ChromeOS' => '/CrOS/', 'Linux' => '/Linux/'], 'Altro'),
        ];
    }

    /** @return array{0:string,1:string} channel, source. Only the site name of the referrer is used, never the full address. */
    public static function source(string $host, string $utmSource, string $utmMedium): array
    {
        $host = strtolower($host);
        $host = preg_match('/^[a-z0-9]([a-z0-9.-]{0,120}[a-z0-9])?$/', $host) ? (string) preg_replace('/^(www|m|l|lm)\./', '', $host) : '';
        if ($utmSource !== '' || $utmMedium !== '') {
            return ['Campagna', $utmSource ?: ($host ?: $utmMedium)];
        }
        if ($host === '') {
            return ['Diretto', 'Accesso diretto'];
        }
        foreach ([
            'Assistenti AI' => '/(^|\.)(chatgpt\.com|openai\.com|perplexity\.ai|gemini\.google\.com|claude\.ai|copilot\.microsoft\.com|deepseek\.com|mistral\.ai)$/',
            'Email' => '/^(mail|webmail|outlook)\.|(^|\.)(mail\.google\.com|mail\.yahoo\.com|outlook\.(com|live\.com|office\.com|office365\.com))$/',
            'Motori di ricerca' => '/(^|\.)(google\.[a-z.]{2,6}|bing\.com|duckduckgo\.com|yahoo\.[a-z.]{2,6}|ecosia\.org|yandex\.[a-z.]{2,6}|baidu\.com|qwant\.com|startpage\.com|brave\.com|naver\.com)$/',
            'Social' => '/(^|\.)(facebook\.com|instagram\.com|linkedin\.com|lnkd\.in|t\.co|x\.com|twitter\.com|youtube\.com|youtu\.be|pinterest\.[a-z.]{2,6}|tiktok\.com|whatsapp\.com|wa\.me|telegram\.org|t\.me|reddit\.com|threads\.net)$/',
        ] as $channel => $re) {
            if (preg_match($re, $host)) {
                return [$channel, $host];
            }
        }
        return ['Altri siti', $host];
    }

    /** Country code estimated from the time zone of the browser: the IP address is not used. */
    public static function country(string $zone): string
    {
        if (!preg_match('{^[A-Za-z]+(/[A-Za-z_+-]+){1,2}$}', $zone)) {
            return '';
        }
        try {
            $c = (string) ((new \DateTimeZone($zone))->getLocation()['country_code'] ?? '');
            return preg_match('/^[A-Z]{2}$/', $c) ? $c : '';
        } catch (\Throwable) {
            return '';
        }
    }

    // ------------------------------------------------------------------ privacy texts: always in step with the switch

    private const LEGAL = [
        'it' => [
            'swap' => [
                'Trattiamo dati personali solo quando ci invii una richiesta tramite il modulo di contatto, per risponderti. I dati sono:' => 'Trattiamo i tuoi dati personali quando ci invii una richiesta tramite il modulo di contatto, per risponderti (per le visite al sito vedi «Statistiche di visita»). I dati del modulo sono:',
                'Questo sito non usa cookie di tracciamento, di analisi statistica o pubblicitari e, all’apertura' => 'Questo sito non usa cookie di profilazione o pubblicitari e, all’apertura',
                'chiamato it_notice, che ricorda che hai chiuso l’avviso in basso; scade' => 'chiamato it_stats, che ricorda se hai accettato o rifiutato le statistiche dettagliate; scade',
                'it_notice: ricorda che hai chiuso l’avviso in fondo alla pagina. Contiene solo il valore 1, non è condiviso con nessuno e scade dopo circa sei mesi (180 giorni). Viene impostato solo quando premi OK.' => 'it_stats: ricorda se hai accettato o rifiutato le statistiche dettagliate. Contiene solo «yes» o «no», non è condiviso con nessuno e scade dopo circa sei mesi (180 giorni). Viene impostato solo quando scegli.',
                'Non usiamo cookie di analisi, di tracciamento, di profilazione o pubblicitari e,' => 'Non usiamo cookie di profilazione o pubblicitari né servizi di statistica di terze parti e,',
                'Poiché è usato solo un cookie tecnico, non è richiesto il consenso.' => 'Il cookie tecnico non richiede consenso; le statistiche dettagliate sì, e se rifiuti non vengono raccolte.',
                'Puoi eliminare il cookie it_notice in qualsiasi momento dalle impostazioni del browser' => 'Puoi cambiare scelta in qualsiasi momento con «Preferenze cookie» in fondo a ogni pagina. Puoi anche eliminare il cookie it_stats dalle impostazioni del browser',
            ],
            'privacy' => ['h' => 'Statistiche di visita', 'p' => ['Raccogliamo le statistiche direttamente su questo sito, senza servizi di terzi e senza salvare l’indirizzo IP, per capire quali contenuti sono utili e migliorarli.'],
                'ul' => ['Totali anonimi, per tutte le visite: pagine viste e passaggi da una pagina all’altra, nome del sito o della campagna di provenienza, paese stimato dal fuso orario, lingua, tipo di dispositivo, browser, sistema, fascia di larghezza dello schermo, ora, clic su telefono, email, WhatsApp e PDF. Sono contatori giornalieri: non contengono identificativi e non permettono di ricostruire la visita di una persona. Base giuridica: legittimo interesse a misurare l’uso del sito (Art. 6, par. 1, lett. f GDPR).',
                    'Percorso della singola visita, solo se premi «Accetta»: un codice casuale collega le pagine viste nella stessa scheda del browser, con orario e durata, risoluzione dello schermo e i dati indicati sopra. Base giuridica: il tuo consenso (Art. 6, par. 1, lett. a GDPR). Il codice si cancella quando chiudi la scheda e non viene collegato alle richieste inviate dal modulo.'],
                'after' => ['Conserviamo i percorsi delle singole visite per 90 giorni e i totali anonimi per 25 mesi. Il rifiuto non ha conseguenze sulla navigazione. Puoi revocare il consenso in qualsiasi momento con «Preferenze cookie» in fondo a ogni pagina: la visita in corso viene cancellata.']],
            'cookies' => ['h' => 'Statistiche dettagliate (solo con il tuo consenso)', 'p' => ['Se premi «Accetta», il browser conserva nella memoria della scheda (sessionStorage, voce it_visit) un codice casuale che collega le pagine della stessa visita. È di prima parte, si cancella quando chiudi la scheda e dopo 30 minuti di inattività ne viene creato uno nuovo. Se rifiuti non viene creato. I totali anonimi delle visite non usano cookie né identificativi. Dettagli nella [[privacy]].']],
        ],
        'en' => [
            'swap' => [
                'We process personal data only when you send us a request through the contact form, in order to answer it. The data are:' => 'We process your personal data when you send us a request through the contact form, in order to answer it (for visits to the site see “Visit statistics”). The form data are:',
                'This site does not use tracking, analytics or advertising cookies, and it does not' => 'This site does not use profiling or advertising cookies, and it does not',
                'named it_notice, which remembers that you closed the notice bar; it expires' => 'named it_stats, which remembers whether you accepted or rejected detailed statistics; it expires',
                'it_notice: remembers that you closed the notice bar at the bottom of the page. It contains only the value 1, is not shared with anyone and expires after about six months (180 days). It is set only when you press OK.' => 'it_stats: remembers whether you accepted or rejected detailed statistics. It contains only “yes” or “no”, is not shared with anyone and expires after about six months (180 days). It is set only when you choose.',
                'We do not use analytics, tracking, profiling or advertising cookies, and we' => 'We do not use profiling or advertising cookies or third-party statistics services, and we',
                'Because only a technical cookie is used, no consent is required for it.' => 'The technical cookie needs no consent; detailed statistics do, and if you reject them they are not collected.',
                'You can delete the it_notice cookie at any time from your browser settings' => 'You can change your choice at any time with “Cookie preferences” at the bottom of every page. You can also delete the it_stats cookie from your browser settings',
            ],
            'privacy' => ['h' => 'Visit statistics', 'p' => ['We collect statistics directly on this site, without third-party services and without storing the IP address, to understand which content is useful and improve it.'],
                'ul' => ['Anonymous totals, for all visits: pages viewed and moves from one page to another, name of the site or campaign you come from, country estimated from the time zone, language, device type, browser, system, screen width range, hour, clicks on phone, email, WhatsApp and PDF. They are daily counters: they contain no identifiers and cannot be used to reconstruct one person’s visit. Legal basis: legitimate interest in measuring the use of the site (Art. 6(1)(f) GDPR).',
                    'Path of a single visit, only if you press “Accept”: a random code links the pages viewed in the same browser tab, with time and duration, screen resolution and the data listed above. Legal basis: your consent (Art. 6(1)(a) GDPR). The code is deleted when you close the tab and is not linked to requests sent through the form.'],
                'after' => ['We keep the paths of single visits for 90 days and the anonymous totals for 25 months. Rejecting has no effect on browsing. You can withdraw consent at any time with “Cookie preferences” at the bottom of every page: the current visit is deleted.']],
            'cookies' => ['h' => 'Detailed statistics (only with your consent)', 'p' => ['If you press “Accept”, the browser keeps in the memory of the tab (sessionStorage, item it_visit) a random code that links the pages of the same visit. It is first-party, is deleted when you close the tab, and after 30 minutes of inactivity a new one is created. If you reject, it is not created. The anonymous visit totals use no cookies or identifiers. Details in the [[privacy]].']],
        ],
    ];

    /** Legal texts of the published pages while the statistics are on (the texts in the database stay as they are). */
    public static function legal(array $legal, string $lang): array
    {
        $L = self::LEGAL[$lang];
        array_walk_recursive($legal, static function (&$v) use ($L): void {
            $v = is_string($v) ? strtr($v, $L['swap']) : $v;
        });
        foreach (['privacy' => 3, 'cookies' => 2] as $doc => $pos) {
            if (isset($legal[$doc]['sections']) && is_array($legal[$doc]['sections'])) {
                $s = array_values($legal[$doc]['sections']);
                array_splice($s, min($pos, count($s)), 0, [$L[$doc]]);
                $legal[$doc]['sections'] = $s;
            }
        }
        return $legal;
    }

    /** True when the installed texts still say something the statistics make untrue (sentences rewritten by hand). */
    public static function legalConflict(array $legal, string $lang): bool
    {
        $txt = '';
        $all = self::legal($legal, $lang);
        array_walk_recursive($all, static function ($v) use (&$txt): void {
            $txt .= is_string($v) ? $v . "\n" : '';
        });
        return str_contains($txt, 'it_notice');
    }
}
