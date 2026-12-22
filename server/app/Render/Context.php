<?php
// Everything a render needs besides the page being rendered: the content bundle, the site root (assets/), templates and caches.
// Replaces the module-level singletons of the Node renderer (T, PRIVACY, COOKIES, featured.json, benefits.json, manifest cache).
declare(strict_types=1);

namespace Italtherm\Render;

final class Context
{
    public Images $images;
    public Assets $assets;
    /** @var array<string,array> interface strings per language (strings.json) */
    public array $T;
    /** @var array<string,array> legal documents per language: [lang => ['privacy' => …, 'cookies' => …]] */
    public array $legal;
    /** @var array<string,mixed> content/featured.json (HERO_SLIDES, MENU_PRODUCTS, MENU_LIST, SERVICE_PHOTOS, ABOUT_*, CATALOGUE_ORDER, FAMILIES) */
    public array $featured;
    /** @var array<string,mixed> content/benefits.json */
    public array $benefits;
    /** @var array{en:array,it:array} per-language content: site, pages, products, services */
    public array $contents;
    /** head.html, trimmed (JS `.trim()`) */
    public string $head;
    /** .htaccess template */
    public string $htaccessTemplate;
    public \DateTimeImmutable $now;
    /** Visit statistics switched on in the back office: consent notice, footer button and assets/js/hit.js. Never set by the static build. */
    public bool $stats;

    public function __construct(array $bundle, public string $root, ?\DateTimeInterface $now = null, ?string $templatesDir = null)
    {
        $this->now = $now ? \DateTimeImmutable::createFromInterface($now) : new \DateTimeImmutable('now');
        $this->stats = !empty($bundle['stats']);
        $this->images = new Images($root);
        $this->assets = new Assets($root);
        $T = [];
        $legal = [];
        $contents = [];
        foreach (Routes::LANGS as $l) {
            $b = $bundle[$l] ?? [];
            $T[$l] = $b['strings'] ?? [];
            $legal[$l] = $b['legal'] ?? [];
            $contents[$l] = [
                'site' => $b['site'] ?? [],
                'pages' => array_values($b['pages'] ?? []),
                'products' => array_values($b['products'] ?? []),
                'services' => array_values($b['services'] ?? []),
            ];
        }
        $this->T = $T;
        $this->legal = $legal;
        $this->contents = $contents;
        $this->featured = $bundle['featured'] ?? [];
        $this->benefits = $bundle['benefits'] ?? [];
        $dir = $templatesDir ?? dirname(__DIR__) . '/templates';
        $head = @file_get_contents($dir . '/head.html');
        $tpl = @file_get_contents($dir . '/htaccess.tpl');
        if ($head === false || $tpl === false) {
            throw new \RuntimeException("templates not found in $dir (head.html, htaccess.tpl)");
        }
        $this->head = Html::trim($head);
        $this->htaccessTemplate = $tpl;
    }

    /** A list from featured.json, [] when missing. */
    public function f(string $key): array
    {
        $v = $this->featured[$key] ?? [];
        return is_array($v) ? $v : [];
    }
}
