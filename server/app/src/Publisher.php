<?php
declare(strict_types=1);

namespace Italtherm\App;

/** Regenerates the static site from the database ("Pubblica"): renders every page and writes the files atomically into the web root. */
final class Publisher
{
    public function __construct(private Store $store, private string $root, private string $appRoot)
    {
    }

    /** @return array{files:int,removed:int,at:string} */
    public function publish(?array $user): array
    {
        require_once $this->appRoot . '/Render/bootstrap.php';
        // Public address: the one set in Impostazioni, otherwise the address this request came from (works on any domain/subdomain).
        \Italtherm\Render\Seo::$siteUrl = $this->store->setting('site_url') ?: self::requestOrigin();
        \Italtherm\Render\Seo::$noindex = $this->store->setting('noindex', '0') === '1';
        $bundle = $this->store->exportBundle(true);
        $bundle['redirects'] = array_map(fn ($r) => ['from' => $r['from_path'], 'to' => $r['to_path'], 'code' => (int) $r['code']], $this->store->db->all('SELECT from_path, to_path, code FROM redirects ORDER BY id'));
        $files = \Italtherm\Render\Site::build($bundle, $this->root);
        if (!isset($files['en/index.html'], $files['it/index.html'])) {
            throw new \RuntimeException('Rendering incompleto: pagine principali mancanti, pubblicazione annullata.');
        }
        if ($this->store->setting('stats_enabled', '0') === '1') {
            // Optional cookie-less visit counter: one tiny script that posts the page path to /hit.php.
            foreach ($files as $rel => $content) {
                if (str_ends_with($rel, '.html') && $rel !== '404.html' && str_contains($content, '</body>')) {
                    $files[$rel] = str_replace('</body>', '<script src="/assets/js/hit.js" defer></script></body>', $content);
                }
            }
            $files['assets/js/hit.js'] = "(function(){try{var p=location.pathname;if(/^\\/(en|it)\\//.test(p)&&navigator.sendBeacon){navigator.sendBeacon('/hit.php?p='+encodeURIComponent(p));}}catch(e){}})();\n";
        }
        $written = 0;
        foreach ($files as $rel => $content) {
            if ($rel === '.htaccess') {
                $content = $this->mergeHtaccess($content);
            }
            $this->write($rel, $content);
            $written++;
        }
        // Remove pages that were published earlier and no longer exist (deleted products/services).
        $prev = json_decode($this->store->setting('published_files', '[]') ?? '[]', true) ?: [];
        $removed = 0;
        foreach (array_diff($prev, array_keys($files)) as $rel) {
            if (preg_match('#^(en|it)/.+/index\.html$#', $rel)) {
                $f = $this->root . '/' . $rel;
                if (is_file($f) && @unlink($f)) {
                    @rmdir(dirname($f));
                    $removed++;
                }
            }
        }
        $at = gmdate('Y-m-d H:i:s');
        $this->store->setSetting('published_files', json_encode(array_keys($files)));
        $this->store->setSetting('last_publish', $at);
        $this->store->setSetting('published_origin', (string) \Italtherm\Render\Seo::$siteUrl); // links in the emails of the forms
        $this->store->revision('publish', 'site', '', 'publish', ['files' => $written], $user, "$written file");
        return ['files' => $written, 'removed' => $removed, 'at' => $at];
    }

    private static function requestOrigin(): ?string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if ($host === '' || !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?(:\d{1,5})?$/i', $host)) {
            return null;
        }
        $https = (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . strtolower($host);
    }

    private function write(string $rel, string $content): void
    {
        if (str_contains($rel, '..')) {
            throw new \RuntimeException("Percorso non valido: $rel");
        }
        $path = $this->root . '/' . $rel;
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException("Cartella non scrivibile: " . dirname($rel));
        }
        if (is_file($path) && file_get_contents($path) === $content) {
            return; // unchanged
        }
        $tmp = $path . '.tmp' . bin2hex(random_bytes(3));
        if (file_put_contents($tmp, $content) === false) {
            throw new \RuntimeException("Impossibile scrivere $rel (permessi?)");
        }
        @chmod($tmp, 0644);
        if (!rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException("Impossibile sostituire $rel");
        }
    }

    /** Keeps host-generated blocks (cPanel MultiPHP handler, etc.) that live in the current .htaccess. */
    private function mergeHtaccess(string $new): string
    {
        $cur = $this->root . '/.htaccess';
        if (!is_file($cur)) {
            return $new;
        }
        $old = (string) file_get_contents($cur);
        if (preg_match_all('/^# php -- BEGIN cPanel-generated handler.*?# php -- END cPanel-generated handler, do not edit\R?/ms', $old, $m) && $m[0]) {
            // keep only what cPanel itself writes: comments, IfModule wrappers and php handlers for .php-like extensions
            $keep = [];
            foreach ($m[0] as $blk) {
                foreach (preg_split('/\R/', $blk) as $line) {
                    $ok = preg_match('/^\s*#/', $line) || preg_match('{^\s*</?IfModule(\s+[!a-z_]+)?>\s*$}i', $line)
                        || preg_match('{^\s*(AddHandler|SetHandler)\s+(application/x-httpd-[a-z0-9_-]+|"?proxy:[^\s"]+"?|[a-z0-9_-]*lsphp[a-z0-9_-]*)(\s+\.(php[0-9]*|phtml|phps))*\s*$}i', $line);
                    if ($ok) {
                        $keep[] = $line;
                    }
                }
            }
            $new = rtrim($new) . "\n\n" . implode("\n", $keep) . "\n";
        }
        @copy($cur, $cur . '.bak');
        return $new;
    }
}
