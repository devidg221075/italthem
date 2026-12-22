<?php
// Port of src/lib/seo.mjs: <head> metadata, hreflang, Open Graph, JSON-LD, sitemaps and robots.txt.
declare(strict_types=1);

namespace Italtherm\Render;

final class Seo
{
    /** Production origin; the back office (or SITE_URL in the environment) can override it for a test site. */
    public const DEFAULT_SITE_URL = 'https://ital-therm.it';
    public static ?string $siteUrl = null;
    public static ?bool $noindex = null;

    public static function site(): string
    {
        $u = self::$siteUrl ?? ((string) getenv('SITE_URL') ?: self::DEFAULT_SITE_URL);
        return rtrim($u, '/');
    }

    public static function noindex(): bool
    {
        return self::$noindex ?? (getenv('NOINDEX') === '1');
    }

    public const BRAND = 'ITALTHERM';
    public const THEME_COLOR = '#112337';
    private const LOCALES = ['en' => 'en_US', 'it' => 'it_IT'];
    private const LOGO_PATH = '/assets/img/icon-192.png';

    private const ADDRESS = [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Viale S. Maria delle Vertighe 50/B',
        'addressLocality' => 'Monte San Savino',
        'addressRegion' => 'AR',
        'postalCode' => '52048',
        'addressCountry' => 'IT',
    ];

    public static function absUrl(mixed $p): string
    {
        $s = Html::str($p);
        return preg_match('~^https?://~', $s) ? $s : self::site() . $s;
    }

    /** `<page title> | ITALTHERM`; the page title is cut at a word boundary (with an ellipsis) only when the result would pass 70 characters. */
    public static function makeTitle(mixed $title): string
    {
        $t = Html::clean($title);
        if ($t === '') {
            return self::BRAND;
        }
        $full = mb_stripos($t, self::BRAND, 0, 'UTF-8') !== false ? $t : $t . ' | ' . self::BRAND;
        if (Html::len($full) <= 70) {
            return $full;
        }
        $suffix = $full === $t ? '' : ' | ' . self::BRAND;
        $cut = Html::slice($t, 0, 70 - Html::len($suffix) - 1);
        return self::trimTail($cut) . '…' . $suffix;
    }

    /** `.replace(/\s+\S*$/, '').replace(/[\s,;:–-]+$/, '')` */
    private static function trimTail(string $s): string
    {
        $ws = Html::WS;
        $s = (string) preg_replace('/[' . $ws . ']+[^' . $ws . ']*\z/u', '', $s, 1);
        return (string) preg_replace('/[' . $ws . ',;:–\-]+\z/u', '', $s, 1);
    }

    /** A source text is unusable as a description when it is a fragment, shouting capitals or words glued together by the original extraction. */
    public static function usableMeta(mixed $s): bool
    {
        $t = Html::clean($s);
        if (Html::len($t) < 20) {
            return false;
        }
        if (preg_match('/^[a-z\x{e0}-\x{f6}]/u', $t)) {
            return false;
        }
        $letters = (string) preg_replace('/[^A-Za-z\x{c0}-\x{ff}]/u', '', $t);
        $upper = (string) preg_replace('/[^A-Z\x{c0}-\x{de}]/u', '', $t);
        if ($letters !== '' && mb_strlen($upper, 'UTF-8') / mb_strlen($letters, 'UTF-8') > 0.5) {
            return false;
        }
        return !preg_match('/[A-Z]{3,}[A-Z][a-z]/', $t);
    }

    /**
     * Meta description made only of existing text: the parts are joined until `min` characters are reached,
     * then cut at the last sentence end inside `max`, or at a word boundary with an ellipsis.
     *
     * @param list<mixed> $parts
     */
    public static function makeDescription(array $parts, int $min = 120, int $max = 160): string
    {
        $text = '';
        foreach ($parts as $raw) {
            $p = Html::clean($raw);
            if ($p === '') {
                continue;
            }
            if ($text !== '') {
                $text .= (preg_match('/[.!?:;]\z/', $text) ? ' ' : '. ') . $p;
            } else {
                $text = $p;
            }
            if (Html::len($text) >= $min) {
                break;
            }
        }
        if (Html::len($text) <= $max) {
            return $text;
        }
        $head = Html::slice($text, 0, $max + 1);
        $ends = [];
        if (preg_match_all('/[.!?](?=[' . Html::WS . ']|\z)/u', $head, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as [, $byteOff]) {
                $i = mb_strlen(substr($head, 0, $byteOff), 'UTF-8') + 1;
                if ($i >= $min && $i <= $max) {
                    $ends[] = $i;
                }
            }
        }
        if ($ends) {
            return Html::slice($text, 0, end($ends));
        }
        return self::trimTail(Html::slice($text, 0, $max - 1)) . '…';
    }

    /** JSON for a <script type="application/ld+json"> block: `</` can never close the script. */
    public static function jsonLd(array $obj): string
    {
        return '<script type="application/ld+json">' . str_replace('</', '<\\/', Html::json($obj)) . '</script>';
    }

    private static function meta(string $name, mixed $content): string
    {
        return '<meta name="' . $name . '" content="' . e($content) . '">';
    }

    private static function prop(string $name, mixed $content): string
    {
        return '<meta property="' . $name . '" content="' . e($content) . '">';
    }

    /** One node typed Organization + LocalBusiness; WebSite and Product point to it by @id. */
    private static function organization(array $site): array
    {
        $phones = array_values($site['phones'] ?? []);
        $tel = static fn ($p) => Html::trim(Html::str($p));
        return [
            '@context' => 'https://schema.org',
            '@type' => ['Organization', 'LocalBusiness'],
            '@id' => (self::site() . '/#organization'),
            'name' => $site['name'] ?? null,
            'url' => self::site() . '/',
            'logo' => self::absUrl(self::LOGO_PATH),
            'image' => self::absUrl(self::LOGO_PATH),
            'email' => $site['email'] ?? null,
            'telephone' => $tel($phones[0] ?? null),
            'address' => self::ADDRESS,
            'vatID' => $site['vat'] ?? null,
            'contactPoint' => array_map(static fn ($p) => ['@type' => 'ContactPoint', 'telephone' => $tel($p), 'email' => $site['email'] ?? null, 'contactType' => 'customer service'], $phones),
        ];
    }

    private static function website(string $lang): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => self::site() . '/#website',
            'name' => self::BRAND,
            'url' => self::site() . '/',
            'inLanguage' => $lang,
            'publisher' => ['@id' => (self::site() . '/#organization')],
        ];
    }

    private static function breadcrumbs(array $crumbs): array
    {
        $items = [];
        foreach (array_values($crumbs) as $i => $c) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'] ?? null, 'item' => self::absUrl($c['url'] ?? null)];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    private static function product(array $page): array
    {
        $p = $page['product'];
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $page['title'] ?? null,
            'sku' => $p['code'] ?? null,
            'image' => array_map([self::class, 'absUrl'], array_values($page['images'] ?? [])),
            'description' => Html::clean($p['short'] ?? null),
            'brand' => ['@id' => (self::site() . '/#organization')],
            'url' => self::absUrl($page['url'] ?? null),
        ];
    }

    /**
     * Everything the <head> needs besides charset/viewport/stylesheet.
     * `$page`: [title, description, url?, alternates?:[[lang,url]], type?, image?, images?, crumbs?, product?].
     * Without `url` (isolated renders) the canonical, hreflang and Open Graph URL are left out; `notfound` pages are noindex.
     */
    public static function seoHead(array $page, string $lang, array $ctx = []): string
    {
        $site = $ctx['site'] ?? null;
        $title = self::makeTitle($page['title'] ?? null);
        $out = ['<title>' . e($title) . '</title>'];
        $desc = Html::clean($page['description'] ?? null);
        if ($desc !== '') {
            $out[] = self::meta('description', $desc);
        }
        $type = $page['type'] ?? null;
        $out[] = self::meta('robots', $type === 'notfound' ? 'noindex,follow' : 'index,follow');
        $out[] = self::meta('theme-color', self::THEME_COLOR);
        $out[] = '<link rel="icon" href="/favicon.ico" sizes="any">';
        $out[] = '<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">';
        $out[] = '<link rel="icon" href="/assets/img/icon-192.png" type="image/png" sizes="192x192">';
        $out[] = '<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">';
        if (ok($page['url'] ?? null) && $type !== 'notfound') {
            $url = self::absUrl($page['url']);
            $out[] = '<link rel="canonical" href="' . e($url) . '">';
            $alts = array_values($page['alternates'] ?? []);
            foreach ($alts as $a) {
                $out[] = '<link rel="alternate" hreflang="' . e($a['lang']) . '" href="' . e(self::absUrl($a['url'])) . '">';
            }
            $def = null;
            foreach ($alts as $a) {
                if ($a['lang'] === 'en') {
                    $def = $a;
                    break;
                }
            }
            $def ??= $alts[0] ?? null;
            if ($def) {
                $out[] = '<link rel="alternate" hreflang="x-default" href="' . e(self::absUrl($def['url'])) . '">';
            }
            $out[] = self::prop('og:type', $type === 'product' ? 'product' : 'website');
            $out[] = self::prop('og:site_name', self::BRAND);
            $out[] = self::prop('og:title', $title);
            if ($desc !== '') {
                $out[] = self::prop('og:description', $desc);
            }
            $out[] = self::prop('og:url', $url);
            $out[] = self::prop('og:locale', self::LOCALES[$lang] ?? null);
            foreach ($alts as $a) {
                if ($a['lang'] !== $lang) {
                    $out[] = self::prop('og:locale:alternate', self::LOCALES[$a['lang']] ?? null);
                }
            }
            if (ok($page['image'] ?? null)) {
                $out[] = self::prop('og:image', self::absUrl($page['image']));
            }
            $out[] = self::meta('twitter:card', 'summary_large_image');
            $out[] = self::meta('twitter:title', $title);
            if ($desc !== '') {
                $out[] = self::meta('twitter:description', $desc);
            }
            if (ok($page['image'] ?? null)) {
                $out[] = self::meta('twitter:image', self::absUrl($page['image']));
            }
            if ($site) {
                if ($type === 'home') {
                    $out[] = self::jsonLd(self::organization($site));
                    $out[] = self::jsonLd(self::website($lang));
                }
                if (!empty($page['crumbs'])) {
                    $out[] = self::jsonLd(self::breadcrumbs($page['crumbs']));
                }
                if ($type === 'product' && ok($page['product'] ?? null)) {
                    $out[] = self::jsonLd(self::product($page));
                }
            }
        }
        return implode("\n", $out);
    }

    // -----------------------------------------------------------------------------------------------------------
    // Sitemaps and robots.txt

    private static function alternatesXml(array $page): string
    {
        $alts = array_values($page['alternates']);
        $links = array_map(static fn ($a) => '<xhtml:link rel="alternate" hreflang="' . $a['lang'] . '" href="' . e(self::absUrl($a['url'])) . '"/>', $alts);
        $def = null;
        foreach ($alts as $a) {
            if ($a['lang'] === 'en') {
                $def = $a;
                break;
            }
        }
        $def ??= $alts[0];
        $links[] = '<xhtml:link rel="alternate" hreflang="x-default" href="' . e(self::absUrl($def['url'])) . '"/>';
        return implode("\n", array_map(static fn ($l) => '    ' . $l, $links));
    }

    /**
     * buildSitemaps(pages, now) -> ['sitemap.xml' => index, 'sitemap-en.xml', 'sitemap-it.xml']; every `<lastmod>` is the build date (UTC).
     *
     * @return array<string,string>
     */
    public static function buildSitemaps(array $pages, \DateTimeInterface $now): array
    {
        $lastmod = \DateTimeImmutable::createFromInterface($now)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d');
        $langs = [];
        foreach ($pages as $p) {
            if (!in_array($p['lang'], $langs, true)) {
                $langs[] = $p['lang'];
            }
        }
        $files = [];
        foreach ($langs as $l) {
            $urls = [];
            foreach ($pages as $p) {
                if ($p['lang'] === $l) {
                    $urls[] = "  <url>\n    <loc>" . e(self::absUrl($p['url'])) . "</loc>\n    <lastmod>$lastmod</lastmod>\n" . self::alternatesXml($p) . "\n  </url>";
                }
            }
            $files["sitemap-$l.xml"] = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n" . implode("\n", $urls) . "\n</urlset>\n";
        }
        $entries = array_map(static fn ($l) => "  <sitemap>\n    <loc>" . self::site() . "/sitemap-$l.xml</loc>\n    <lastmod>$lastmod</lastmod>\n  </sitemap>", $langs);
        $files['sitemap.xml'] = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n" . implode("\n", $entries) . "\n</sitemapindex>\n";
        return $files;
    }

    public static function robotsTxt(): string
    {
        if (self::noindex()) {
            return "# Test site: not for search engines.\nUser-agent: *\nDisallow: /\n";
        }
        return "# The old WordPress rules (Disallow: /wp-admin/ and friends) are gone on purpose: this static site has no admin area,\n"
            . "# and CSS/JS must stay crawlable so search engines can render the pages.\n"
            . "User-agent: *\nAllow: /\n\nSitemap: " . self::site() . "/sitemap.xml\n";
    }
}
