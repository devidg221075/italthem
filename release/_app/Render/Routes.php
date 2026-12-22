<?php
// Port of src/lib/routes.mjs.
declare(strict_types=1);

namespace Italtherm\Render;

final class Routes
{
    public const LANGS = ['en', 'it'];

    /** canonical key -> url slug per language ('' = language root) */
    private const SLUGS = [
        'home' => ['en' => '', 'it' => ''],
        'about' => ['en' => 'about-us', 'it' => 'chi-siamo'],
        'products' => ['en' => 'products', 'it' => 'prodotti'],
        'contact' => ['en' => 'contact', 'it' => 'contatti'],
        'privacy' => ['en' => 'privacy', 'it' => 'privacy'],
        'cookies' => ['en' => 'cookie-policy', 'it' => 'cookie-policy'],
    ];
    private const ALIASES = ['about-us' => 'about', 'chi-siamo' => 'about', 'prodotti' => 'products', 'contatti' => 'contact', 'contattaci' => 'contact'];

    /** Pages the site always has. Any other slug in pages.json is a custom page: /<lang>/<slug>/. */
    public const FIXED_SLUGS = ['home', 'about', 'products', 'contact', 'privacy', 'cookies'];

    public static function isCustomSlug(mixed $slug): bool
    {
        return !in_array($slug, self::FIXED_SLUGS, true);
    }

    /** A custom page slug is lowercase words joined by single hyphens and must not collide with a fixed route or section folder. */
    public static function validateCustomSlug(mixed $slug): string
    {
        if (!is_string($slug) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
            throw new \RuntimeException('custom page slug "' . Html::str($slug) . '" is not valid (lowercase letters, digits and single hyphens)');
        }
        $reserved = [...self::FIXED_SLUGS, ...array_keys(self::ALIASES), 'products', 'prodotti', 'services', 'servizi', 'about-us', 'chi-siamo', 'contact', 'contatti', 'cookie-policy'];
        if (in_array($slug, $reserved, true)) {
            throw new \RuntimeException("custom page slug \"$slug\" is reserved");
        }
        return $slug;
    }

    public const NAV_KEYS = ['home', 'about', 'products', 'contact'];

    public const NAV_LABELS = [
        'en' => ['home' => 'Home', 'about' => 'About us', 'products' => 'Products', 'contact' => 'Contact us'],
        'it' => ['home' => 'Home', 'about' => 'Chi siamo', 'products' => 'Prodotti', 'contact' => 'Contattaci'],
    ];

    /** Header / footer / drawer labels (approved mockups: "Azienda"). NAV_LABELS stays for page titles and SEO. */
    public const MENU_LABELS = [
        'en' => ['home' => 'Home', 'about' => 'Company', 'products' => 'Products', 'contact' => 'Contact'],
        'it' => ['home' => 'Home', 'about' => 'Azienda', 'products' => 'Prodotti', 'contact' => 'Contatti'],
    ];

    private const SECTION = ['products' => ['en' => 'products', 'it' => 'prodotti'], 'services' => ['en' => 'services', 'it' => 'servizi']];

    public static function canonicalKey(string $slug): string
    {
        $k = self::ALIASES[$slug] ?? $slug;
        return $k === '' ? 'home' : $k;
    }

    private static function checkLang(string $lang): void
    {
        if (!in_array($lang, self::LANGS, true)) {
            throw new \InvalidArgumentException("unknown language \"$lang\"");
        }
    }

    /** pageUrl('about', 'it') -> '/it/chi-siamo/'; unknown slugs are used verbatim. */
    public static function pageUrl(string $slug, string $lang): string
    {
        self::checkLang($lang);
        $key = self::canonicalKey($slug);
        $s = isset(self::SLUGS[$key]) ? self::SLUGS[$key][$lang] : $slug;
        return $s !== '' ? "/$lang/$s/" : "/$lang/";
    }

    public static function otherLang(string $lang): string
    {
        return $lang === 'en' ? 'it' : 'en';
    }

    /** productUrl(['slug' => 'it-cc'], 'it') -> '/it/prodotti/it-cc/'. */
    public static function productUrl(array $product, string $lang): string
    {
        self::checkLang($lang);
        return '/' . $lang . '/' . self::SECTION['products'][$lang] . '/' . Html::str($product['slug'] ?? null) . '/';
    }

    /** serviceUrl(['slug' => 'x'], 'it') -> '/it/servizi/x/'. */
    public static function serviceUrl(array $service, string $lang): string
    {
        self::checkLang($lang);
        return '/' . $lang . '/' . self::SECTION['services'][$lang] . '/' . Html::str($service['slug'] ?? null) . '/';
    }
}
