<?php
// CLI: php tests/php/roundtrip.php  (DB via env IT_TEST_DSN/IT_TEST_USER/IT_TEST_PASS; default = in-memory SQLite)
// Imports content/ into the DB, exports the bundle back and checks it is identical (key order ignored).
declare(strict_types=1);
require __DIR__ . '/../../server/app/bootstrap.php';
use Italtherm\App\{Db, Schema, Store};

$dsn = getenv('IT_TEST_DSN') ?: 'sqlite::memory:';
$db = new Db($dsn, getenv('IT_TEST_USER') ?: null, getenv('IT_TEST_PASS') ?: null);
if (!$db->sqlite) {
    foreach (['revisions','requests','page_hits','login_attempts','redirects','media','page_i18n','pages','service_i18n','services','product_i18n','products','docs','users','settings'] as $t) {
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
echo json_encode($n), "\n", $fail ? "FAIL ($fail)\n" : "OK roundtrip identical\n";
exit($fail ? 1 : 0);
