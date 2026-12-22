<?php
// Port of src/lib/search-index.mjs: site search index (assets/search-<lang>.json). Only content that already exists on the site.
declare(strict_types=1);

namespace Italtherm\Render;

final class SearchIndex
{
    private static function flat(mixed $s): string
    {
        return Html::clean($s);
    }

    /**
     * build(content, lang, T, legal) -> ['items' => [['t' => 'p'|'s'|'g', 'c'? => code, 'n' => title, 'u' => url, 'x' => searchable text]]]
     * t = product, service, page. `$t` = interface strings of the language, `$legal` = legal.json of the language.
     */
    public static function build(array $content, string $lang, array $t, array $legal): array
    {
        $items = [];
        foreach ($content['products'] ?? [] as $p) {
            $specs = implode(' ', array_map([Html::class, 'str'], $p['specs']['columns'] ?? []));
            $title = Html::displayTitle($p['title'] ?? null);
            $items[] = [
                't' => 'p', 'c' => $p['code'] ?? null, 'n' => $title, 'u' => Routes::productUrl($p, $lang),
                'x' => Html::slice(self::flat(Html::str($p['code'] ?? 'undefined') . ' ' . $title . ' ' . $specs . ' ' . Html::str($p['short'] ?? 'undefined')), 0, 900),
            ];
        }
        foreach ($content['services'] ?? [] as $s) {
            $texts = [];
            foreach ($s['blocks'] ?? [] as $b) {
                if (($b['type'] ?? null) === 'p') {
                    $texts[] = Html::str($b['text'] ?? 'undefined');
                }
            }
            $items[] = [
                't' => 's', 'n' => $s['title'] ?? null, 'u' => Routes::serviceUrl($s, $lang),
                'x' => Html::slice(self::flat(Html::str($s['title'] ?? 'undefined') . ' ' . implode(' ', $texts)), 0, 600),
            ];
        }
        $pageTitle = [
            'about' => Routes::MENU_LABELS[$lang]['about'],
            'products' => $t['products'] ?? null,
            'contact' => Routes::MENU_LABELS[$lang]['contact'],
            'privacy' => $legal['privacy']['title'] ?? null,
            'cookies' => $legal['cookies']['title'] ?? null,
        ];
        foreach (['about', 'products', 'contact', 'privacy', 'cookies'] as $k) {
            $items[] = ['t' => 'g', 'n' => $pageTitle[$k], 'u' => Routes::pageUrl($k, $lang), 'x' => $pageTitle[$k]];
        }
        foreach ($content['pages'] ?? [] as $p) {
            if (!Routes::isCustomSlug($p['slug'] ?? null)) {
                continue;
            }
            $texts = [];
            foreach ($p['sections'] ?? [] as $s) {
                foreach ($s['blocks'] ?? [] as $b) {
                    if (($b['type'] ?? null) === 'p') {
                        $texts[] = $b['text'] ?? null;
                    }
                }
            }
            $parts = array_filter([$p['title'] ?? null, $p['lead'] ?? null, ...$texts], static fn ($x) => ok($x));
            $items[] = ['t' => 'g', 'n' => $p['title'] ?? null, 'u' => Routes::pageUrl($p['slug'], $lang), 'x' => Html::slice(self::flat(implode(' ', array_map([Html::class, 'str'], $parts))), 0, 600)];
        }
        return ['items' => $items];
    }
}
