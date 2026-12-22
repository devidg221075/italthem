<?php
// Golden test: the PHP renderer must reproduce, byte for byte, what the Node build wrote to dist/.
//
//   node build.mjs && php tests/php/golden.php dist
//
// Takes the path of an existing Node-built dist dir (it does NOT run the Node build), renders the site with
// \Italtherm\Render\Site::build() from the repository's content/ folder, using as "now" the date found in
// dist/sitemap.xml (<lastmod>), and compares every produced file with dist/. Prints a summary with the first
// differing line of each mismatch and exits non-zero on any difference. Files that Site::build() does not
// produce (assets/, contact*.php, favicon.ico) are not compared, but every other file of dist/ must have been produced.
declare(strict_types=1);

require __DIR__ . '/../../server/app/Render/load-from-files.php';

$repo = dirname(__DIR__, 2);
// optional: --extra=<fixture.json> applies the same content patch the Node build got (custom pages + service blocks, see
// tests/php/fixtures/custom-pages.json and tests/php-render.test.mjs)
$extra = null;
$args = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--extra=')) {
        $extra = json_decode((string) file_get_contents(substr($a, 8)), true, 512, JSON_THROW_ON_ERROR);
    } else {
        $args[] = $a;
    }
}
$dist = $args[0] ?? $repo . '/dist';
if (!is_dir($dist)) {
    fwrite(STDERR, "usage: php tests/php/golden.php <node-built dist dir>\n");
    exit(2);
}
$dist = rtrim(realpath($dist) ?: $dist, '/');

$sitemap = @file_get_contents($dist . '/sitemap.xml');
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
if ($sitemap !== false && preg_match('~<lastmod>(\d{4}-\d{2}-\d{2})</lastmod>~', $sitemap, $m)) {
    $now = new DateTimeImmutable($m[1] . ' 12:00:00', new DateTimeZone('UTC'));
}

$t0 = microtime(true);
$bundle = Italtherm\Render\loadBundleFromFiles($repo . '/content');
if ($extra) {
    foreach (['en', 'it'] as $l) {
        foreach ($extra['pages'][$l] ?? [] as $p) {
            $bundle[$l]['pages'][] = $p;
        }
        if (!empty($extra['service_blocks'][$l])) {
            $bundle[$l]['services'][0]['blocks'] = [...($bundle[$l]['services'][0]['blocks'] ?? []), ...$extra['service_blocks'][$l]];
        }
    }
}
$files = Italtherm\Render\Site::build($bundle, $repo, $now);
$ms = (int) round((microtime(true) - $t0) * 1000);

$bad = 0;
$firstDiff = static function (string $a, string $b): string {
    $la = explode("\n", $a);
    $lb = explode("\n", $b);
    $n = max(count($la), count($lb));
    for ($i = 0; $i < $n; $i++) {
        if (($la[$i] ?? null) !== ($lb[$i] ?? null)) {
            $x = $la[$i] ?? '<missing>';
            $y = $lb[$i] ?? '<missing>';
            // show a window around the first differing byte, lines can be very long
            $k = 0;
            $max = min(strlen($x), strlen($y));
            while ($k < $max && $x[$k] === $y[$k]) {
                $k++;
            }
            $from = max(0, $k - 60);
            return sprintf("line %d, col %d\n    node: %s\n    php : %s", $i + 1, $k + 1, substr($x, $from, 160), substr($y, $from, 160));
        }
    }
    return 'identical lines but different bytes (line endings / trailing data)';
};

foreach ($files as $rel => $php) {
    $path = $dist . '/' . $rel;
    $node = is_file($path) ? file_get_contents($path) : null;
    if ($node === null) {
        echo "MISSING in dist: $rel\n";
        $bad++;
    } elseif ($node !== $php) {
        echo "DIFF $rel (node " . strlen($node) . " B, php " . strlen($php) . " B)\n  first difference at " . $firstDiff($node, $php) . "\n";
        $bad++;
    }
}

// every file of dist/ except assets/ and contact*.php must have been produced by PHP
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dist, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = substr($f->getPathname(), strlen($dist) + 1);
    if (str_starts_with($rel, 'assets/') && !preg_match('~^assets/search-(en|it)\.json$~', $rel)) {
        continue;
    }
    if (in_array($rel, ['contact.php', 'contact-lib.php', 'favicon.ico'], true)) {
        continue;
    }
    if (!array_key_exists($rel, $files)) {
        echo "NOT PRODUCED by PHP: $rel\n";
        $bad++;
    }
}

printf("%d files compared in %d ms (now = %s), %d differences\n", count($files), $ms, $now->format('Y-m-d'), $bad);
exit($bad === 0 ? 0 : 1);
