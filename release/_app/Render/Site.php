<?php
// Entry point of the PHP port of the Node static-site renderer (build.mjs + src/lib/*.mjs).
//
//   $files = \Italtherm\Render\Site::build($bundle, $root);   // ['en/index.html' => '<!doctype html>…', …]
//
// Returns every file build.mjs writes to dist/ EXCEPT the copied assets/ folder and contact.php/contact-lib.php:
// all page index.html files, index.html (root redirect page), 404.html, sitemap*.xml, robots.txt, .htaccess and
// assets/search-en.json, assets/search-it.json. The caller writes them (see tests/php/golden.php for a reference).
declare(strict_types=1);

namespace Italtherm\Render;

final class Site
{
    /**
     * Renders the whole site.
     *
     * @param array $bundle ['en' => ['site','pages','products','services','strings','legal'], 'it' => [...same], 'featured' => …, 'benefits' => …]
     * @param string $root  folder that contains `assets/` (sha1 cache-busting hashes, assets/img/opt/manifest.json, assets/docs/*.pdf)
     * @param \DateTimeInterface|null $now build time: sitemap <lastmod> (UTC date) and the footer/legal year
     * @param string|null $templatesDir folder with head.html and htaccess.tpl (default: server/app/templates, next to Render/)
     * @return array<string,string> relative path (forward slashes) => contents (UTF-8), in build order
     */
    public static function build(array $bundle, string $root, ?\DateTimeInterface $now = null, ?string $templatesDir = null): array
    {
        $ctx = new Context($bundle, $root, $now, $templatesDir);
        $layout = new Layout($ctx);
        $views = new Views($ctx, $layout);
        $legal = [];
        foreach (Routes::LANGS as $l) {
            $legal[$l] = $ctx->legal[$l];
        }
        $pages = SitePages::build($ctx->contents, $legal);
        $out = [];
        foreach ($pages as $page) {
            $out[$page['file']] = $views->renderSitePage($page);
        }
        $out['index.html'] = self::rootPage();
        $out['404.html'] = $views->renderNotFound();
        foreach (Seo::buildSitemaps($pages, $ctx->now) as $name => $xml) {
            $out[$name] = $xml;
        }
        $out['robots.txt'] = Seo::robotsTxt();
        $map = Redirects::build($ctx->contents);
        // Optional extra redirects managed in the back office: $bundle['redirects'] = [['from'=>'/old/','to'=>'/it/x/','code'=>301], …] (code 410 = gone).
        foreach ($bundle['redirects'] ?? [] as $x) {
            $code = (int) ($x['code'] ?? 301);
            $map[] = $code === 410 ? ['from' => $x['from'], 'status' => 410] : ['from' => $x['from'], 'to' => $x['to'], 'status' => $code === 302 ? 302 : 301];
        }
        $out['.htaccess'] = Redirects::buildHtaccess($map, $ctx->htaccessTemplate);
        foreach (Routes::LANGS as $l) {
            $out["assets/search-$l.json"] = Html::json(SearchIndex::build($ctx->contents[$l], $l, $ctx->T[$l], $ctx->legal[$l]));
        }
        return $out;
    }

    /** Fallback for `/` when the server's own 301 to /en/ is not active (static hosts, file://): opens the English site at once. */
    public static function rootPage(): string
    {
        $u = Seo::site();
        $c = Seo::THEME_COLOR;
        return <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ITALTHERM</title>
<meta http-equiv="refresh" content="0; url=en/">
<script>location.replace("en/")</script>
<meta name="theme-color" content="{$c}">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/assets/img/icon-192.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<link rel="canonical" href="{$u}/en/">
<link rel="alternate" hreflang="en" href="{$u}/en/">
<link rel="alternate" hreflang="it" href="{$u}/it/">
<link rel="alternate" hreflang="x-default" href="{$u}/en/">
</head>
<body>
<h1><a href="en/" hreflang="en">ITALTHERM</a></h1>
</body>
</html>

HTML;
    }

    // ------------------------------------------------------------------------------------------------ bundle from files

    private static function readJson(string $file): mixed
    {
        $raw = is_file($file) ? file_get_contents($file) : false;
        if ($raw === false) {
            throw new \RuntimeException("$file: cannot read file");
        }
        try {
            return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException("$file: invalid JSON ({$e->getMessage()})");
        }
    }

    private static function isStr(mixed $v): bool
    {
        return is_string($v) && Html::trim($v) !== '';
    }

    private static function requireStrings(mixed $obj, array $fields, string $file): void
    {
        if (!is_array($obj)) {
            throw new \RuntimeException("$file: expected an object");
        }
        foreach ($fields as $f) {
            if (!self::isStr($obj[$f] ?? null)) {
                throw new \RuntimeException("$file: missing or empty required field \"$f\"");
            }
        }
    }

    /** @return list<string> sorted *.json file names of a directory ([] when it does not exist) */
    private static function listJson(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $names = array_values(array_filter(scandir($dir) ?: [], static fn ($f) => str_ends_with($f, '.json')));
        sort($names, SORT_STRING);
        return $names;
    }

    /**
     * Builds the `$bundle` for Site::build() from the repository's content/ folder (same validation as Node's loadContent()).
     * Layout: <contentDir>/{en,it}/{site,pages,strings,legal}.json, products/*.json, services/*.json, <contentDir>/{featured,benefits}.json
     */
    public static function bundleFromFiles(string $contentDir): array
    {
        $contentDir = rtrim($contentDir, '/\\');
        $bundle = [];
        foreach (Routes::LANGS as $lang) {
            $dir = "$contentDir/$lang";
            $siteFile = "$dir/site.json";
            $site = self::readJson($siteFile);
            self::requireStrings($site, ['name', 'vat', 'rea', 'email', 'address'], $siteFile);
            if (!is_array($site['phones'] ?? null)) {
                throw new \RuntimeException("$siteFile: missing required field \"phones\"");
            }
            $pagesFile = "$dir/pages.json";
            $pages = self::readJson($pagesFile);
            if (!is_array($pages) || $pages !== array_values($pages)) {
                throw new \RuntimeException("$pagesFile: expected an array");
            }
            foreach ($pages as $i => $p) {
                self::requireStrings($p, ['slug', 'title'], "{$pagesFile}[$i]");
            }
            $products = [];
            foreach (self::listJson("$dir/products") as $f) {
                $file = "$dir/products/$f";
                $p = self::readJson($file);
                self::requireStrings($p, ['slug', 'code', 'title', 'short'], $file);
                $specs = $p['specs'] ?? null;
                if (!is_array($specs) || !is_array($specs['columns'] ?? null) || !is_array($specs['rows'] ?? null)) {
                    throw new \RuntimeException("$file: field \"specs\" must be { columns: [], rows: [] }");
                }
                foreach ($specs['rows'] as $r) {
                    if (!is_array($r) || !self::isStr($r['label'] ?? null) || !is_array($r['values'] ?? null)) {
                        throw new \RuntimeException("$file: field \"specs.rows\" entries need \"label\" and \"values\"");
                    }
                }
                if (!in_array($p['group'] ?? null, ['melt', 'heat', 'prod'], true)) {
                    throw new \RuntimeException("$file: field \"group\" must be one of melt, heat, prod");
                }
                $products[] = $p;
            }
            $services = [];
            foreach (self::listJson("$dir/services") as $f) {
                $file = "$dir/services/$f";
                $s = self::readJson($file);
                self::requireStrings($s, ['slug', 'title', 'body'], $file);
                $services[] = $s;
            }
            $bundle[$lang] = [
                'site' => $site,
                'pages' => $pages,
                'products' => $products,
                'services' => $services,
                'strings' => self::readJson("$dir/strings.json"),
                'legal' => self::readJson("$dir/legal.json"),
            ];
        }
        $bundle['featured'] = self::readJson("$contentDir/featured.json");
        $bundle['benefits'] = self::readJson("$contentDir/benefits.json");
        return $bundle;
    }
}
