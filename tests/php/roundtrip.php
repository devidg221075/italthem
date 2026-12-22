<?php
// CLI: php tests/php/roundtrip.php  (DB via env IT_TEST_DSN/IT_TEST_USER/IT_TEST_PASS; default = in-memory SQLite)
// Imports content/ into the DB, exports the bundle back and checks it is identical (key order ignored).
declare(strict_types=1);
require __DIR__ . '/../../server/app/bootstrap.php';
use Italtherm\App\{Db, Schema, Store};

$dsn = getenv('IT_TEST_DSN') ?: 'sqlite::memory:';
$db = new Db($dsn, getenv('IT_TEST_USER') ?: null, getenv('IT_TEST_PASS') ?: null);
if (!$db->sqlite) {
    foreach (['revisions','requests','page_hits','stat_daily','stat_visits','stat_views','login_attempts','redirects','media','page_i18n','pages','service_i18n','services','product_i18n','products','docs','users','settings'] as $t) {
        $db->pdo->exec("DROP TABLE IF EXISTS $t");
    }
}
Schema::create($db);
$store = new Store($db);
$src = Store::bundleFromFiles(__DIR__ . '/../../content');
$n = $store->importBundle($src, ['id' => null, 'name' => 'test']);
$out = $store->exportBundle();

function norm(mixed $v): mixed {
    if (is_array($v)) {
        $isList = array_is_list($v);
        $o = array_map('norm', $v);
        if (!$isList) { ksort($o); }
        return $o;
    }
    return $v;
}
$fail = 0;
function cmp(string $path, mixed $a, mixed $b): void {
    global $fail;
    if (json_encode(norm($a)) !== json_encode(norm($b))) {
        $fail++;
        echo "DIFF at $path\n";
        if (is_array($a) && is_array($b)) {
            foreach (array_unique([...array_keys($a), ...array_keys($b)]) as $k) {
                if (json_encode(norm($a[$k] ?? null)) !== json_encode(norm($b[$k] ?? null))) {
                    cmp("$path/$k", $a[$k] ?? null, $b[$k] ?? null);
                    if ($GLOBALS['fail'] > 8) { return; }
                }
            }
        } else {
            echo '  src: ' . substr(json_encode($a, JSON_UNESCAPED_UNICODE), 0, 160) . "\n  out: " . substr(json_encode($b, JSON_UNESCAPED_UNICODE), 0, 160) . "\n";
        }
    }
}
cmp('bundle', $src, $out);

// Automatic updates of an installed database: old texts become the current ones, once (every admin page runs them).
$old = $src;
$swap = ['MAX TEMPERATURE' => 'MAX TEMPERATUR', 'il prodotto o il servizio a cui si riferisce la richiesta e la pagina da cui invii il modulo;' => 'il prodotto che stavi consultando, se sei arrivato al modulo da una pagina prodotto;'];
$ack = [' Dopo l’invio puoi ricevere', ' After sending the form you may receive'];
array_walk_recursive($old['it']['legal'], static function (&$v) use ($swap, $ack): void { if (is_string($v)) { $v = explode($ack[0], strtr($v, $swap))[0]; } });
foreach ($old['it']['products'] as &$p) {
    if ($p['slug'] === 'it-sm') { foreach ($p['specs']['rows'] as &$row) { $row['label'] = strtr($row['label'], $swap); } unset($row); }
}
unset($p);
foreach ($old['en']['products'] as &$p) {
    if ($p['slug'] === 'it-mt') { $p['table_title'] = 'MANUAL TILT/NG METAL MELT/NG FURNACE'; }
}
unset($p);
$store->importBundle($old, ['id' => null, 'name' => 'test']);
$rev = static fn () => (int) $db->val('SELECT COUNT(*) FROM revisions');
$r0 = $rev();
$store->migrateLegalRetention(); $store->migrateSpecTypos();
$r1 = $rev();
$store->migrateLegalRetention(); $store->migrateSpecTypos();
cmp('migrated', $src, $store->exportBundle());
if ($r1 !== $r0 + 3 || $rev() !== $r1) { $fail++; echo "migrations: $r0 -> $r1 -> " . $rev() . " revisions (expected +3, then none)\n"; }
echo json_encode($n), "\n", $fail ? "FAIL ($fail)\n" : "OK roundtrip identical\n";
exit($fail ? 1 : 0);
