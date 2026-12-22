<?php
// Statistics on SQLite: anonymous totals, consented visits, privacy texts and published pages. Usage: php tests/php/stats.php
declare(strict_types=1);
require __DIR__ . '/../../server/app/bootstrap.php';
require __DIR__ . '/../../server/app/Render/load-from-files.php';
use Italtherm\App\{Db, Schema, Stats, Store};

$fail = 0;
$ok = static function (string $what, bool $c) use (&$fail): void {
    if (!$c) { $fail++; echo "FAIL $what\n"; }
};
$db = new Db('sqlite::memory:');
Schema::create($db);
$store = new Store($db);
$store->setSetting('schema_version', '1');
Schema::migrate($db);
$ok('schema upgrade', $store->setting('schema_version') === (string) Schema::VERSION);
$store->setSetting('published_files', json_encode(['en/index.html', 'en/products/index.html']));
$ua = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1';
$now = 1800000000;
$hit = static fn (string $p, array $b) => Stats::collect($db, $p, $b, $ua, 'it-IT,it;q=0.9', $now);
$n = static fn (string $dim, string $v) => (int) $db->val('SELECT hits FROM stat_daily WHERE dim=? AND val=?', [$dim, $v]);

$hit('/en/', ['t' => 'a', 'e' => '1', 'r' => 'www.google.it', 'z' => 'Europe/Rome', 'w' => 'xs']);
$ok('off: nothing stored', (int) $db->val('SELECT COUNT(*) FROM stat_daily') === 0);
$store->setSetting('stats_enabled', '1');
$hit('/en/', ['t' => 'a', 'e' => '1', 'r' => 'www.google.it', 'z' => 'Europe/Rome', 'w' => 'xs']);
$hit('/en/products/', ['t' => 'a', 'f' => '/en/', 'z' => 'Europe/Rome', 'w' => 'xs']);
$hit('/en/products/', ['t' => 'e', 'k' => 'pdf']);
$hit('/en/made-up/', ['t' => 'a', 'e' => '1']);
foreach ([['channel', 'Motori di ricerca'], ['source', 'google.it'], ['country', 'IT'], ['device', 'Telefono'], ['browser', 'Safari'], ['os', 'iOS / iPadOS'], ['screen', 'xs'], ['lang', 'it'], ['entry', '/en/'], ['step', '/en/ > /en/products/'], ['action', 'pdf /en/products/']] as [$d, $v]) {
    $ok("$d = $v", $n($d, $v) === 1);
}
$ok('pages', (int) $db->val('SELECT SUM(hits) FROM page_hits') === 2);
$ok('no single visit without consent', (int) $db->val('SELECT COUNT(*) FROM stat_visits') === 0);
$id = str_repeat('ab', 16);
$hit('/en/', ['t' => 'v', 'v' => $id, 'n' => '1', 'r' => 'chatgpt.com', 'z' => 'Europe/Paris', 'w' => '390x844', 'vp' => '390x700']);
$hit('/en/products/', ['t' => 'v', 'v' => $id, 'n' => '2', 'ps' => '40']);
$hit('/en/', ['t' => 'd', 'v' => $id, 'n' => '1', 's' => '42']);
$v = $db->one('SELECT * FROM stat_visits WHERE id=?', [$id]);
$ok('visit', $v['channel'] === 'Assistenti AI' && $v['country'] === 'FR' && $v['screen'] === '390x844');
$ok('path', array_column($db->all('SELECT path, secs FROM stat_views WHERE visit_id=? ORDER BY seq', [$id]), 'secs', 'path') == ['/en/' => 42, '/en/products/' => 0]);
$hit('/en/', ['t' => 'x', 'v' => $id]);
$ok('withdrawal deletes the visit', (int) $db->val('SELECT COUNT(*) FROM stat_visits') + (int) $db->val('SELECT COUNT(*) FROM stat_views') === 0);
$hit('/en/', ['t' => 'v', 'v' => $id, 'n' => '1']);
Stats::purge($db, $now + 91 * 86400);
$ok('visits deleted after 90 days, totals kept', (int) $db->val('SELECT COUNT(*) FROM stat_visits') === 0 && $n('entry', '/en/') === 1);
Stats::purge($db, $now + 800 * 86400);
$ok('totals deleted after 25 months', (int) $db->val('SELECT COUNT(*) FROM stat_daily') === 0);
for ($i = 0; $i < 230; $i++) { $hit('/en/', ['t' => 'a', 'e' => '1', 'r' => "s$i.example.com"]); }
$ok('distinct values are limited', (int) $db->val("SELECT COUNT(*) FROM stat_daily WHERE dim='source'") <= 201);
$ok('other site refused', !Stats::sameSite(['HTTP_ORIGIN' => 'https://evil.test', 'HTTP_HOST' => 'ital-therm.it']) && Stats::sameSite(['HTTP_ORIGIN' => 'https://ital-therm.it', 'HTTP_HOST' => 'ital-therm.it']));

// privacy texts of the project: every sentence replaced, nothing outdated left
foreach (['it', 'en'] as $l) {
    $legal = json_decode((string) file_get_contents(__DIR__ . "/../../content/$l/legal.json"), true);
    $txt = json_encode(Stats::legal($legal, $l), JSON_UNESCAPED_UNICODE);
    $ok("$l texts", !Stats::legalConflict($legal, $l) && substr_count($txt, 'it_stats') >= 3 && !preg_match('/analisi statistica|cookie di analisi|solo un cookie tecnico|solo quando ci invii|analytics|only a technical cookie|only when you send us/u', $txt));
    $ok("$l sections", count(Stats::legal($legal, $l)['privacy']['sections']) === count($legal['privacy']['sections']) + 1);
}

// published site, statistics on and off
$root = dirname(__DIR__, 2);
$store->importBundle(Store::bundleFromFiles("$root/content"), ['id' => null, 'name' => 'test'], true);
foreach (['1', '0'] as $on) {
    $b = $store->exportBundle();
    $b['stats'] = $on === '1';
    $home = \Italtherm\Render\Site::build($b, $root)['it/index.html'];
    $ok("home $on", $on === '1'
        ? str_contains($home, 'data-c="no">Rifiuta') && str_contains($home, 'data-c="yes">Accetta') && str_contains($home, 'class="cpref">Preferenze cookie') && preg_match('#/assets/js/hit\.js\?v=[0-9a-f]{8}" defer#', $home) && !str_contains($home, 'OK, ho capito')
        : !str_contains($home, 'data-consent') && !str_contains($home, 'hit.js') && !str_contains($home, 'cpref'));
}
echo $fail ? "FAIL ($fail)\n" : "OK statistics\n";
exit($fail ? 1 : 0);
