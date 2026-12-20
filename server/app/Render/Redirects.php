<?php
// Port of src/lib/redirects.mjs: old WordPress URLs -> new URLs, and the Apache .htaccess built from them.
declare(strict_types=1);

namespace Italtherm\Render;

final class Redirects
{
    /** Theme demo pages with no content of their own: answered with 410 Gone. */
    public const DEMO_GONE = ['blog-grid', 'faqs', 'projects-gird', 'pricing', 'cart', 'cart-2', 'checkout', 'checkout-2', 'my-account', 'testimonials', 'team-grid', 'services-gird', 'content-from-mizox'];

    /** Demo pages that map to a real page instead: slug -> canonical page key. */
    public const DEMO_MOVED = ['home' => 'home', 'italtherm-continuous-casting-machine' => 'about'];

    /** Old WordPress product-tag slug -> product slug. */
    public const PRODUCT_TAGS = [
        'automatic-bullion-bars-production-system-mod-it-kb' => 'it-kb', 'continuous-casting-machines-it-cc' => 'it-cc', 'annealing-furnaces' => 'it-af',
        'controlled-atmosphere-belt-furnace-model-it-bf' => 'it-bf', 'continuous-wire-annealing' => 'it-cwa',
        'gear-driven-tilting-metal-melting-furnace-model-it-gt' => 'it-gt', 'grains-production-system-it-gms' => 'it-gms',
        'grains-production-system-model-it-gmb' => 'it-gmb', 'manual-tiltingit-mt' => 'it-mt', 'static-metal-melting-furnace-it-sm' => 'it-sm',
        'vacuum-flake-production-system-it-fm' => 'it-fm',
    ];

    /** The shop renamed the English URL of IT.CWA after the content was captured: both must redirect. */
    public const EXTRA_MOVED = [['from' => '/product/continuous-wire-annealing/', 'slug' => 'it-cwa']];

    private static function norm(string $p): string
    {
        return $p === '/' ? $p : preg_replace('~/+\z~', '', $p);
    }

    private static function findBySlug(array $list, string $slug): ?array
    {
        foreach ($list as $x) {
            if (($x['slug'] ?? null) === $slug) {
                return $x;
            }
        }
        return null;
    }

    /**
     * buildRedirects(contents) -> list of ['from', 'to'?, 'status']. Every content `old_path` that is not already its own new URL is
     * redirected to the new page of the same language; demo pages get 410 (or a 301 for DEMO_MOVED). Query strings are dropped by the rules.
     *
     * @return list<array{from:string,to?:string,status:int}>
     */
    public static function build(array $contents): array
    {
        $out = [];
        $add = static function (string $from, ?string $to = null) use (&$out): void {
            if (self::norm($from) === '/' || ($to !== null && $to !== '' && self::norm($from) === self::norm($to))) {
                return; // `/` is the language chooser; paths that kept their URL stay
            }
            $k = self::norm($from);
            if (array_key_exists($k, $out)) {
                throw new \RuntimeException("duplicate redirect source $from");
            }
            $out[$k] = ($to !== null && $to !== '') ? ['from' => $from, 'to' => $to, 'status' => 301] : ['from' => $from, 'status' => 410];
        };
        foreach (['en', 'it'] as $lang) {
            $c = $contents[$lang];
            foreach ($c['pages'] ?? [] as $p) {
                if (ok($p['old_path'] ?? null)) {
                    $add(Html::str($p['old_path']), Routes::pageUrl(Html::str($p['slug'] ?? null), $lang));
                }
            }
            foreach ($c['products'] ?? [] as $p) {
                if (ok($p['old_path'] ?? null)) {
                    $add(Html::str($p['old_path']), Routes::productUrl($p, $lang));
                }
            }
            foreach ($c['services'] ?? [] as $s) {
                if (ok($s['old_path'] ?? null)) {
                    $add(Html::str($s['old_path']), Routes::serviceUrl($s, $lang));
                }
            }
            $prefix = $lang === 'en' ? '/' : '/it/';
            $add($prefix . 'product-category/ital-therm/', Routes::pageUrl('products', $lang));
            // "tag" archives of the old shop: each one listed a single product (the AF tag is "annealing-furnaces")
            foreach (self::PRODUCT_TAGS as $tag => $slug) {
                $p = self::findBySlug($c['products'] ?? [], $slug);
                $add($prefix . 'product-tag/' . $tag . '/', $p ? Routes::productUrl($p, $lang) : Routes::pageUrl('products', $lang));
            }
            foreach (self::DEMO_GONE as $slug) {
                $add($prefix . $slug . '/');
            }
            foreach (self::DEMO_MOVED as $slug => $key) {
                $add($prefix . $slug . '/', Routes::pageUrl($key, $lang));
            }
        }
        foreach (self::EXTRA_MOVED as $x) {
            $p = self::findBySlug($contents['en']['products'] ?? [], $x['slug']);
            if (!$p) {
                throw new \RuntimeException('product ' . $x['slug'] . ' not found');
            }
            $add($x['from'], Routes::productUrl($p, 'en'));
        }
        // The old data-sheet PDFs (wp-content/uploads/...) now live in /assets/docs/<product>.pdf
        foreach ($contents['en']['products'] ?? [] as $p) {
            if (!ok($p['pdf'] ?? null)) {
                continue;
            }
            $path = parse_url(Html::str($p['pdf']), PHP_URL_PATH);
            if (!is_string($path) || $path === '') {
                throw new \RuntimeException('invalid URL ' . Html::str($p['pdf']));
            }
            $from = rawurldecode($path);
            if (!array_key_exists(self::norm($from), $out)) {
                $out[self::norm($from)] = ['from' => $from, 'to' => '/assets/docs/' . Html::str($p['slug'] ?? null) . '.pdf', 'status' => 301];
            }
        }
        return array_values($out);
    }

    /** One RewriteRule line. */
    private static function rule(array $r): string
    {
        // never let a line break (or any control character) open a new .htaccess directive
        $r['from'] = (string) preg_replace('/[\x00-\x1F\x7F]+/', '', (string) $r['from']);
        $r['to'] = (string) preg_replace('/[\x00-\x20\x7F]+/', '', (string) ($r['to'] ?? ''));
        $pdf = (bool) preg_match('/\.pdf\z/i', $r['from']);
        $trimmed = (string) preg_replace('~/+\z~', '', (string) preg_replace('~^/+~', '', $r['from']));
        // a space inside a RewriteRule pattern needs escaping: `.` matches it just as well
        $body = str_replace(' ', '.', (string) preg_replace('/[.*+?^${}()|\[\]\\\\]/', '\\\\$0', $trimmed));
        $re = $pdf ? "^$body\$" : "^$body/?\$";
        // Absolute https targets: any scheme or host reaches the final canonical URL in one hop, and a TLS-terminating proxy cannot downgrade it.
        if ($r['status'] === 410) {
            return "RewriteRule $re - [G,L]";
        }
        $target = preg_match('~^https?://~', $r['to']) ? $r['to'] : 'https://%{ENV:ITHOST}' . $r['to'];
        return 'RewriteRule ' . $re . ' ' . $target . '? [R=' . $r['status'] . ',L]';
    }

    /** buildHtaccess(map) -> the htaccess template with the redirect section filled in. `$template` = contents of server/.htaccess.tpl. */
    public static function buildHtaccess(array $map, string $template): string
    {
        $moved = array_map([self::class, 'rule'], array_values(array_filter($map, static fn ($r) => $r['status'] === 301 || $r['status'] === 302)));
        $gone = array_map([self::class, 'rule'], array_values(array_filter($map, static fn ($r) => $r['status'] === 410)));
        $section = implode("\n", [
            '# --- 301: old WordPress URLs -> new pages (with or without trailing slash; the trailing "?" drops the query string) ---',
            ...$moved,
            '',
            '# --- 410 Gone: demo pages of the old theme, never real content ---',
            ...$gone,
        ]);
        $out = Html::replaceFirst($template, '# {{REDIRECTS}}', $section);
        $out = str_replace('{{SITE_URL}}', 'https://%{ENV:ITHOST}', $out);
        return Html::replaceFirst($out, '# {{NOINDEX}}', Seo::noindex() ? 'Header always set X-Robots-Tag "noindex, nofollow"' : '# (production: indexing allowed)');
    }
}
