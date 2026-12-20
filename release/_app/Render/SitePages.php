<?php
// Port of src/lib/site-pages.mjs: the list of pages to render.
declare(strict_types=1);

namespace Italtherm\Render;

final class SitePages
{
    private static function fileFor(string $url): string
    {
        return ltrim($url, '/') . 'index.html';
    }

    /**
     * build(['en' => content, 'it' => content], legal) -> list of pages: [lang, slug, key, url, type, title, file, alternates:[[lang,url]], (group, code)].
     * `file` is relative to the site root. `$legal` is [lang => legal.json array] (page titles of privacy and cookies).
     *
     * @return list<array<string,mixed>>
     */
    public static function build(array $contents, array $legal): array
    {
        $pages = [];
        $add = static function (string $type, string $key, array $entries, array $extra = []) use (&$pages): void {
            $langs = array_values(array_filter(Routes::LANGS, static fn ($l) => isset($entries[$l]))); // a custom page may exist in one language only
            $alternates = [];
            foreach ($langs as $l) {
                $alternates[] = ['lang' => $l, 'url' => $entries[$l]['url']];
            }
            foreach ($langs as $l) {
                $url = $entries[$l]['url'];
                $title = $entries[$l]['title'];
                $pages[] = ['lang' => $l, 'slug' => $key, 'key' => $key, 'url' => $url, 'type' => $type, 'title' => $title, 'file' => self::fileFor($url), 'alternates' => $alternates] + $extra;
            }
        };
        $find = static function (string $l, string $slug) use ($contents): ?array {
            foreach ($contents[$l]['pages'] ?? [] as $p) {
                if (($p['slug'] ?? null) === $slug) {
                    return $p;
                }
            }
            return null;
        };
        foreach (['home', 'about', 'products', 'contact', 'privacy', 'cookies'] as $key) {
            $e = [];
            foreach (Routes::LANGS as $l) {
                if ($key === 'privacy') {
                    $title = $legal[$l]['privacy']['title'] ?? null;
                } elseif ($key === 'cookies') {
                    $title = $legal[$l]['cookies']['title'] ?? null;
                } else {
                    $p = $find($l, $key);
                    $title = $p['seo']['title'] ?? $p['title'] ?? null;
                }
                $e[$l] = ['url' => Routes::pageUrl($key, $l), 'title' => $title];
            }
            $add($key, $key, $e);
        }
        foreach ($contents['en']['services'] ?? [] as $s) {
            $e = [];
            foreach (Routes::LANGS as $l) {
                $sl = null;
                foreach ($contents[$l]['services'] ?? [] as $x) {
                    if (($x['slug'] ?? null) === ($s['slug'] ?? null)) {
                        $sl = $x;
                        break;
                    }
                }
                if (!$sl) {
                    throw new \RuntimeException("service \"{$s['slug']}\" missing in $l");
                }
                $e[$l] = ['url' => Routes::serviceUrl($sl, $l), 'title' => $sl['title'] ?? null];
            }
            $add('service', $s['slug'], $e);
        }
        foreach ($contents['en']['products'] ?? [] as $p) {
            $e = [];
            foreach (Routes::LANGS as $l) {
                $pl = null;
                foreach ($contents[$l]['products'] ?? [] as $x) {
                    if (($x['slug'] ?? null) === ($p['slug'] ?? null)) {
                        $pl = $x;
                        break;
                    }
                }
                if (!$pl) {
                    throw new \RuntimeException("product \"{$p['slug']}\" missing in $l");
                }
                $t = Html::displayTitle($pl['title'] ?? null);
                $code = Html::str($pl['code'] ?? null);
                $e[$l] = ['url' => Routes::productUrl($pl, $l), 'title' => str_contains($t, $code) ? $t : "$t $code"];
            }
            $add('product', $p['slug'], $e, ['group' => $p['group'] ?? null, 'code' => $p['code'] ?? null]);
        }
        // Custom pages (created in the back office): every slug of pages.json that is not a fixed page, only in the languages that have it.
        $custom = [];
        foreach (Routes::LANGS as $l) {
            foreach ($contents[$l]['pages'] ?? [] as $p) {
                $slug = $p['slug'] ?? null;
                if (Routes::isCustomSlug($slug) && !in_array($slug, $custom, true)) {
                    $custom[] = $slug;
                }
            }
        }
        foreach ($custom as $slug) {
            Routes::validateCustomSlug($slug);
            $e = [];
            foreach (Routes::LANGS as $l) {
                $p = $find($l, $slug);
                if ($p) {
                    $e[$l] = ['url' => Routes::pageUrl($slug, $l), 'title' => $p['seo']['title'] ?? $p['title'] ?? null];
                }
            }
            $add('page', $slug, $e);
        }
        return $pages;
    }

    /**
     * Custom pages that ask for a menu entry (`menu_label`): list of [slug, label] in pages.json order, shown between Products and Contact.
     *
     * @return list<array{slug:string,label:string}>
     */
    public static function menuPages(array $content): array
    {
        $out = [];
        foreach ($content['pages'] ?? [] as $p) {
            $label = $p['menu_label'] ?? null;
            if (Routes::isCustomSlug($p['slug'] ?? null) && is_string($label) && Html::trim($label) !== '') {
                $out[] = ['slug' => Routes::validateCustomSlug($p['slug']), 'label' => Html::trim($label)];
            }
        }
        return $out;
    }
}
