<?php
// Port of src/lib/views.mjs: page bodies for home, about, catalogue, product, service, contact, privacy/cookies and 404,
// plus the per-page SEO inputs. Text comes from the content bundle; chrome strings from strings.json.
// (The JS "PLACEHOLDERS=1" preview mode is intentionally not ported: it is never on by default.)
declare(strict_types=1);

namespace Italtherm\Render;

final class Views
{
    private const WHY_ICONS = ['factory', 'layers', 'gear', 'handshake'];
    private const SOLUTION_ICONS = ['crucible', 'conveyor', 'heat'];
    private const BANNER_CAT = ['code' => 'IT.CC', 'image' => 1];
    private const BANNER_CONTACT = ['code' => 'IT.MT', 'image' => 2];

    // Anchors into the original `form` label array of the contact page (per language); the render fails if one is missing.
    private const FORM_LABELS = [
        'en' => ['group' => 'First name and last name', 'first' => 'First name', 'last' => 'Last name', 'email' => 'Your email', 'confirm' => 'Confirm Email', 'req' => 'Your request', 'gdpr' => 'PRIVACY (GDPR)', 'link' => 'privacy', 'enter' => 'Enter Email'],
        'it' => ['company' => 'Azienda', 'group' => 'Nome e cognome del contatto', 'first' => 'Nome', 'last' => 'Cognome', 'email' => 'La tua Email', 'confirm' => 'Conferma email', 'req' => 'Descrivi la tua richiesta', 'gdpr' => 'PRIVACY (GDPR)', 'link' => 'privacy', 'enter' => 'Inserisci email'],
    ];

    private const HOME_TITLE = ['en' => 'ITALTHERM – Industrial Furnaces for Precious Metals', 'it' => 'ITALTHERM – Forni industriali per metalli preziosi'];

    private const NOT_FOUND = [
        'en' => ['h' => 'Page not found', 'p' => 'The page you are looking for does not exist or has been removed.', 'home' => 'Home', 'products' => 'Products', 'contact' => 'Contact us'],
        'it' => ['h' => 'Pagina non trovata', 'p' => 'La pagina che cerchi non esiste o è stata rimossa.', 'home' => 'Home', 'products' => 'Prodotti', 'contact' => 'Contattaci'],
    ];

    private Images $images;

    public function __construct(private Context $ctx, private Layout $layout)
    {
        $this->images = $ctx->images;
    }

    // ------------------------------------------------------------------------------------------------ helpers

    private function catIcon(string $cat): string
    {
        return Icons::icon(['cc' => 'conveyor', 'melt' => 'crucible', 'heat' => 'heat', 'grains' => 'grains'][$cat] ?? null);
    }

    /** `String(s ?? '').trim().toLowerCase()` with the first letter upper-cased. */
    private static function sentence(mixed $s): string
    {
        $t = mb_strtolower(Html::trim(Html::str($s)), 'UTF-8');
        return mb_strtoupper(mb_substr($t, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($t, 1, null, 'UTF-8');
    }

    /** Breadcrumb as in the master board. `$trail` = [[name, url?]], the last one is the current page. */
    private function crumbs(string $lang, array $trail): string
    {
        $t = $this->ctx->T[$lang];
        $out = '<div class="crumb"><a href="' . Routes::pageUrl('home', $lang) . '">' . Icons::icon('home') . '<span>' . e($t['home'] ?? null) . '</span></a>';
        $n = count($trail);
        foreach (array_values($trail) as $i => $x) {
            $out .= ' <span aria-hidden="true">›</span> ' . ($i === $n - 1 ? '<b>' . e($x['name'] ?? null) . '</b>' : '<a href="' . Html::str($x['url'] ?? null) . '">' . e($x['name'] ?? null) . '</a>');
        }
        return $out . '</div>';
    }

    private static function section(array $page, int $i): array
    {
        return $page['sections'][$i] ?? [];
    }

    /** @return list<string> trimmed non-empty lines */
    private static function lines(mixed $text): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', Html::str($text)) as $x) {
            $x = Html::trim($x);
            if ($x !== '') {
                $out[] = $x;
            }
        }
        return $out;
    }

    private static function br(mixed $s): string
    {
        return (string) preg_replace('/\r?\n/', '<br>', e($s));
    }

    private static function findPage(array $pages, string $slug): ?array
    {
        foreach ($pages as $p) {
            if (($p['slug'] ?? null) === $slug) {
                return $p;
            }
        }
        return null;
    }

    private static function byCode(array $products, string $code): array
    {
        foreach ($products as $p) {
            if (($p['code'] ?? null) === $code) {
                return $p;
            }
        }
        throw new \RuntimeException("featured product \"$code\" not found in content");
    }

    /** photo(product, i): the i-th image source; throws when missing (like the Node build). */
    private static function photo(array $product, mixed $i): string
    {
        $u = $product['images'][$i] ?? null;
        if (!ok($u)) {
            throw new \RuntimeException('product ' . Html::str($product['code'] ?? null) . ' has no image #' . Html::str($i));
        }
        return Html::str($u);
    }

    private function img(mixed $url, string $alt, ?string $sizes = null, bool $priority = false, ?string $cls = null): string
    {
        return $this->images->tag($url, cls: $cls, sizes: $sizes, priority: $priority, alt: $alt);
    }

    /** Decorative photo on the right of a section banner (desktop only, hidden on narrower screens). */
    private function bannerPhoto(array $products, array $b): string
    {
        $p = self::byCode($products, $b['code']);
        return '<div class="bv" aria-hidden="true">' . $this->images->tag(self::photo($p, $b['image']), sizes: Images::SIZES['banner']) . '</div>';
    }

    private static function altOf(array $p): string
    {
        return Html::str($p['code'] ?? null) . ' ' . Html::displayTitle($p['title'] ?? null);
    }

    public function orderedProducts(array $products): array
    {
        $order = $this->ctx->f('CATALOGUE_ORDER');
        $rank = static function ($p) use ($order): int {
            $i = array_search($p['code'] ?? null, $order, true);
            return $i === false ? 99 : (int) $i;
        };
        $list = array_values($products);
        usort($list, static fn ($a, $b) => $rank($a) <=> $rank($b));
        return $list;
    }

    private function familyOf(array $p): mixed
    {
        return ($p['code'] ?? null) === 'IT.CC' ? 'cc' : ($p['group'] ?? null);
    }

    private function card(array $p, string $lang, string $sizes, bool $priority = false): string
    {
        return '<a class="pc" href="' . Routes::productUrl($p, $lang) . '"><div class="ph">' . $this->img(self::photo($p, 0), self::altOf($p), $sizes, $priority) . '</div><small>' . e($p['code'] ?? null) . '</small><h3>' . e(Html::displayTitle($p['title'] ?? null)) . '</h3></a>';
    }

    // ------------------------------------------------------------------------------------------------ home

    private function homeBody(array $content, string $lang): string
    {
        $pages = $content['pages'];
        $products = $content['products'];
        $services = $content['services'];
        $site = $content['site'];
        $t = $this->ctx->T[$lang];
        $home = self::findPage($pages, 'home') ?? [];
        $about = self::findPage($pages, 'about') ?? [];
        $taglines = [];
        foreach (self::section($home, 0)['blocks'] ?? [] as $b) {
            if (($b['type'] ?? null) === 'p') {
                $taglines[] = $b['text'] ?? null;
            }
        }
        $slides = [];
        foreach ($this->ctx->f('HERO_SLIDES') as $s) {
            $p = self::byCode($products, $s['code']);
            $slides[] = ['p' => $p, 'src' => $s['file'] ?? self::photo($p, $s['image'] ?? null), 'cat' => $s['cat'] ?? null];
        }
        $aboutIntro = self::section($about, 0);

        // The category row follows the mockup order (IT.CC, IT.GT, IT.AF, IT.GMS), which is not the slide order.
        $cats = '';
        foreach ($this->ctx->f('MENU_PRODUCTS') as $code) {
            $s = null;
            foreach ($slides as $x) {
                if ($x['p']['code'] === $code) {
                    $s = $x;
                    break;
                }
            }
            if ($s === null) {
                throw new \RuntimeException("menu product \"$code\" is not a hero slide");
            }
            $cats .= '<li><a href="' . Routes::productUrl($s['p'], $lang) . '">' . $this->catIcon((string) $s['cat']) . '<span>' . e($t['cats'][$s['cat']] ?? null) . '</span><b>' . e($s['p']['code']) . '</b></a></li>';
        }
        $stage = '';
        $dots = '';
        foreach ($slides as $i => $s) {
            $stage .= '<div class="m' . ($i ? '' : ' on') . '"' . ($i ? ' aria-hidden="true"' : '') . '>' . $this->img($s['src'], self::altOf($s['p']), Images::SIZES['hero'], $i === 0) . '</div>';
            $dots .= '<button type="button"' . ($i ? '' : ' class="on" aria-current="true"') . ' aria-label="' . e(Html::str($t['cats'][$s['cat']] ?? $t['filters'][$s['cat']] ?? null) . ' ' . $s['p']['code']) . '"></button>';
        }
        $pc = Routes::pageUrl('products', $lang);
        $hero = '<section class="hero" aria-roledescription="carousel" aria-label="' . e($t['machines'] ?? null) . '"><div class="hbg" aria-hidden="true"></div><div class="w hbody"><div class="htx"><p class="kick"><i aria-hidden="true"></i><span lang="' . Html::str($t['heroKickerLang'] ?? null) . '">' . e($t['heroKicker'] ?? null) . '</span></p><h1>' . e($t['heroTitle'] ?? null) . '</h1><p class="sub">' . e($t['heroSub'] ?? null) . '</p><div class="hb"><a class="btn b1" href="' . $pc . '">' . e($t['discoverProducts'] ?? null) . Icons::icon('arrow', 'ic ar') . '</a></div></div>'
            . '<div class="stage">' . $stage . '</div></div>'
            . '<ul class="w cats">' . $cats . '</ul><div class="dots" role="group" aria-label="' . e($t['dots'] ?? null) . '">' . $dots . '</div></section>';

        $tg = '<section class="tg"><div class="w" style="--n:' . count($taglines) . '">' . implode('', array_map(static fn ($x) => '<div>' . e($x) . '</div>', $taglines)) . '</div></section>';

        $railCards = implode('', array_map(fn ($p) => $this->card($p, $lang, Images::SIZES['rail']), $this->orderedProducts($products)));
        $rail = '<section class="sc"><div class="w"><div class="hd"><div><div class="ey">' . e($t['catalogue'] ?? null) . '</div><h2>' . e(self::section($home, 1)['heading'] ?? null) . '</h2></div><a class="btn b2" href="' . $pc . '">' . e(Strings::allSystems($t, count($products))) . '</a></div><div class="rail">' . $railCards . '</div></div></section>';

        $svcPhotos = $this->ctx->f('SERVICE_PHOTOS');
        $svcItems = '';
        foreach ($services as $s) {
            $ph = $svcPhotos[$s['slug'] ?? ''] ?? null;
            $im = $ph ? $this->img(self::photo(self::byCode($products, $ph['code']), $ph['image'] ?? null), '', Images::SIZES['service']) : '';
            $first = explode("\n", Html::str(ok($s['body'] ?? null) ? $s['body'] : ''))[0];
            $svcItems .= '<a href="' . Routes::serviceUrl($s, $lang) . '"><div class="im">' . $im . '</div><h3>' . e($s['title'] ?? null) . '</h3><p>' . e($first) . '</p></a>';
        }
        $svc = '<section class="sc flush"><div class="w"><div class="hd"><div><div class="ey">' . e($t['whatWeDo'] ?? null) . '</div><h2>' . e(self::section($home, 2)['heading'] ?? null) . '</h2></div></div><div class="svt">' . $svcItems . '</div></div></section>';

        $aboutPs = '';
        foreach ($aboutIntro['blocks'] ?? [] as $b) {
            if (($b['type'] ?? null) === 'p') {
                $aboutPs .= '<p class="lead" style="max-width:62ch;font-size:18px;color:var(--body)">' . e($b['text'] ?? null) . '</p>';
            }
        }
        $abt = '<section class="sc flush"><div class="w"><div class="hd"><div><div class="ey">' . e($aboutIntro['kicker'] ?? null) . '</div><h2>' . e($aboutIntro['heading'] ?? null) . '</h2></div><a class="btn b2" href="' . Routes::pageUrl('about', $lang) . '">' . e($t['readMore'] ?? null) . '</a></div>' . $aboutPs . '</div></section>';

        $bandSec = self::section($home, 3);
        $phones = array_values($site['phones'] ?? []);
        $band = '<section class="sc flush"><div class="w"><div class="band"><div><div class="ey">' . e($t['contactUs'] ?? null) . '</div><h2>' . e($bandSec['heading'] ?? null) . '</h2></div><div class="k"><a href="' . Layout::tel($phones[0] ?? null) . '"><div><span>' . e($t['phone'] ?? null) . '</span>' . e($phones[0] ?? null) . '</div>→</a><a href="mailto:' . e($site['email'] ?? null) . '"><div><span>' . e($t['email'] ?? null) . '</span>' . e($site['email'] ?? null) . '</div>→</a></div></div></div></section>';

        return implode("\n", [$hero, $tg, $rail, $svc, $abt, $band]);
    }

    // ------------------------------------------------------------------------------------------------ catalogue

    private static function check(string $name, mixed $value, mixed $label, int $n): string
    {
        return '<label class="ck"><input type="checkbox" name="' . $name . '" value="' . e($value) . '"><i aria-hidden="true"></i><span>' . e($label) . '</span><em>' . $n . '</em></label>';
    }

    private function catalogueBody(array $content, string $lang): string
    {
        $products = $content['products'];
        $t = $this->ctx->T[$lang];
        $c = $t['cat'] ?? [];
        $list = $this->orderedProducts($products);
        $groupCount = fn ($g) => count(array_filter($products, fn ($p) => $this->familyOf($p) === $g));
        $checks = '';
        foreach ($this->ctx->f('FAMILIES') as $g) {
            $checks .= self::check('g', $g, $t['filters'][$g] ?? null, $groupCount($g));
        }
        $filters = '<details class="cf" open><summary>' . e($c['filter'] ?? null) . Icons::icon('down', 'ic dn') . '</summary><div class="cb">'
            . '<fieldset><legend>' . e($c['process'] ?? null) . '</legend>' . $checks . '</fieldset>'
            . '<button class="btn b2 ap" type="button">' . e($c['apply'] ?? null) . '</button><button class="rs" type="button" hidden>' . e($c['reset'] ?? null) . '</button></div></details>';
        $cards = '';
        foreach ($list as $i => $p) {
            $cards .= '<div class="cc" data-g="' . e($this->familyOf($p)) . '" data-r="' . $i . '" data-code="' . e($p['code'] ?? null) . '">' . $this->card($p, $lang, Images::SIZES['card'], $i === 0) . '</div>';
        }
        $one = Html::replaceFirst(Strings::found($t, 1), '1', '{n}');
        $many = Html::replaceFirst(Strings::found($t, 2), '2', '{n}');
        return '<section class="cat-h"><div class="w"><p class="kick"><i aria-hidden="true"></i><span>' . e($c['kicker'] ?? null) . '</span></p><h1>' . e($c['title'] ?? null) . '</h1><p class="sub">' . e($c['sub'] ?? null) . '</p></div>' . $this->bannerPhoto($products, self::BANNER_CAT) . "</section>\n"
            . '<section class="cat-b"><div class="w cl">' . $filters . '<div class="cr"><h2 class="vh">' . e($t['catalogue'] ?? null) . '</h2><div class="cbar"><p class="cnt" role="status" aria-live="polite" data-one="' . e($one) . '" data-many="' . e($many) . '">' . e(Strings::found($t, count($list))) . '</p><label class="so"><span>' . e($c['sort'] ?? null) . '</span><select aria-label="' . e($c['sort'] ?? null) . '"><option value="r">' . e($c['sortRel'] ?? null) . '</option><option value="c">' . e($c['sortCode'] ?? null) . '</option></select></label></div><div class="gr3 cg" id="pgrid" aria-label="' . e($c['list'] ?? null) . '">' . $cards . '</div><p class="cno" hidden>' . e($c['none'] ?? null) . '</p></div></div></section>';
    }

    // ------------------------------------------------------------------------------------------------ about

    /** About page (approved mockup, variant B): hero, strip of four reasons, "Chi siamo", three solution cards. */
    private function aboutBody(array $content, string $lang): string
    {
        $pages = $content['pages'];
        $products = $content['products'];
        $t = $this->ctx->T[$lang];
        $a = $t['ab'] ?? [];
        $page = self::findPage($pages, 'about') ?? [];
        $intro = self::section($page, 0);
        $solutions = [self::section($page, 1), self::section($page, 2), self::section($page, 3)];
        $why = self::section($page, 4);
        $whyP = null;
        $whyL = null;
        foreach ($why['blocks'] ?? [] as $b) {
            if ($whyP === null && ($b['type'] ?? null) === 'p') {
                $whyP = $b;
            }
            if ($whyL === null && ($b['type'] ?? null) === 'list') {
                $whyL = $b;
            }
        }
        $heroRef = $this->ctx->featured['ABOUT_HERO'] ?? [];
        $teamRef = $this->ctx->featured['ABOUT_TEAM'] ?? [];
        $heroP = self::byCode($products, (string) ($heroRef['code'] ?? ''));
        $teamP = self::byCode($products, (string) ($teamRef['code'] ?? ''));
        $hero = '<section class="ab-h"><div class="w abg"><div class="abt"><p class="kick"><i aria-hidden="true"></i><span>' . e($a['kicker'] ?? null) . '</span></p><h1>' . e($a['title'] ?? null) . '</h1><p class="sub">' . e($a['sub'] ?? null) . '</p></div><div class="abv">' . $this->img(self::photo($heroP, $heroRef['image'] ?? null), self::altOf($heroP), Images::SIZES['about'], true) . '</div></div></section>';
        $items = '';
        foreach (array_values($whyL['items'] ?? []) as $i => $x) {
            $items .= '<li>' . Icons::icon(self::WHY_ICONS[$i % count(self::WHY_ICONS)]) . '<span>' . e($x) . '</span></li>';
        }
        $strip = '<section class="ab-s" aria-labelledby="why-h"><div class="w"><h2 class="vh" id="why-h">' . e($why['heading'] ?? null) . '</h2><ul class="abs">' . $items . '</ul></div></section>';
        $introPs = '';
        foreach ($intro['blocks'] ?? [] as $b) {
            $introPs .= '<p>' . e($b['text'] ?? null) . '</p>';
        }
        $who = '<section class="ab-w"><div class="w abw"><div class="abi">' . $this->img(self::photo($teamP, $teamRef['image'] ?? null), self::altOf($teamP), Images::SIZES['about']) . '</div><div class="abx"><h2>' . e($a['who'] ?? null) . '</h2><h3>' . e($intro['heading'] ?? null) . '</h3><p>' . e($page['lead'] ?? null) . '</p>' . $introPs . '</div></div></section>';
        $aboutPhotos = $this->ctx->f('ABOUT_PHOTOS');
        $cards = '';
        foreach ($solutions as $i => $s) {
            $ph = $aboutPhotos[$i] ?? null;
            if ($ph === null) {
                throw new \RuntimeException("no ABOUT_PHOTOS entry #$i");
            }
            $prod = self::byCode($products, $ph['code']);
            $blocks = implode('', array_map(fn ($b) => $this->layout->renderBlock($b), array_values($s['blocks'] ?? [])));
            $cards .= '<article class="acd"><div class="im' . (ok($ph['contain'] ?? null) ? ' c' : '') . '">' . $this->img(self::photo($prod, $ph['image'] ?? null), self::altOf($prod), Images::SIZES['card']) . '</div><div class="tx"><span class="ci">' . Icons::icon(self::SOLUTION_ICONS[$i % count(self::SOLUTION_ICONS)]) . '</span><h3>' . e($s['heading'] ?? null) . '</h3>' . $blocks . '</div></article>';
        }
        $sols = '<section class="ab-c"><div class="w"><h2>' . e($solutions[0]['kicker'] ?? null) . '</h2><div class="abc">' . $cards . '</div>' . ($whyP ? '<p class="abz">' . e($whyP['text'] ?? null) . '</p>' : '') . '</div></section>';
        return $hero . "\n" . $strip . "\n" . $who . "\n" . $sols;
    }

    // ------------------------------------------------------------------------------------------------ service

    /** Contact page with the service already indicated (read by contact.js). */
    private static function serviceContact(array $service, string $lang): string
    {
        return Routes::pageUrl('contact', $lang) . '?service=' . Html::encodeURIComponent(Html::str($service['slug'] ?? null));
    }

    private function serviceBody(array $service, array $content, string $lang): string
    {
        $t = $this->ctx->T[$lang];
        $productsUrl = Routes::pageUrl('products', $lang);
        $productsPage = self::findPage($content['pages'], 'products');
        $blocks = implode('', array_map(fn ($b) => $this->layout->renderBlock($b), array_values($service['blocks'] ?? [])));
        return '<section class="pgh"><div class="w">' . $this->crumbs($lang, [['name' => $productsPage['title'] ?? $t['products'] ?? null, 'url' => $productsUrl], ['name' => $service['title'] ?? null]]) . '<p class="kick"><i aria-hidden="true"></i><span>' . e($t['services'] ?? null) . '</span></p><h1>' . e($service['title'] ?? null) . '</h1></div></section>' . "\n"
            . '<section class="prose"><div class="w">' . $blocks . '<p><a class="btn b1" href="' . self::serviceContact($service, $lang) . '">' . e($t['contactUs'] ?? null) . Icons::icon('arrow', 'ic ar') . '</a></p></div></section>';
    }

    // ------------------------------------------------------------------------------------------------ product

    private function specCell(mixed $v, array $t): string
    {
        return $v === '—' ? '<td><span role="img" aria-label="' . e($t['notAvailable'] ?? null) . '">—</span></td>' : '<td>' . self::br($v) . '</td>';
    }

    private function specTable(array $p, array $t): string
    {
        $columns = array_values($p['specs']['columns'] ?? []);
        $rows = array_values($p['specs']['rows'] ?? []);
        if (!$rows) {
            return '';
        }
        $th = implode('', array_map(static fn ($c) => '<th scope="col">' . e($c) . '</th>', $columns));
        $body = '';
        foreach ($rows as $r) {
            $cells = implode('', array_map(fn ($v) => $this->specCell($v, $t), array_values($r['values'] ?? [])));
            $body .= '<tr><th scope="row">' . self::br($r['label'] ?? null) . '</th>' . $cells . '</tr>';
        }
        return '<div class="spec"><div class="spec-w"><table' . (ok($p['table_title'] ?? null) ? ' aria-label="' . e($p['table_title']) . '"' : '') . '><thead><tr><td></td>' . $th . '</tr></thead><tbody>' . $body . '</tbody></table></div></div>';
    }

    /** @return array{big:string, imgs:list<string>} images of a product that have optimized variants */
    private function gallery(array $p): array
    {
        $imgs = array_values(array_filter(array_values($p['images'] ?? []), fn ($u) => $this->images->has($u)));
        $big = '';
        foreach ($imgs as $i => $u) {
            $alt = $i ? self::altOf($p) . ' (' . ($i + 1) . ')' : self::altOf($p);
            $big .= $this->img($u, $alt, Images::SIZES['gallery'], $i === 0, $i ? null : 'on');
        }
        return ['big' => $big, 'imgs' => $imgs];
    }

    private static function description(mixed $short): string
    {
        $paras = self::lines($short);
        if (!$paras) {
            return '';
        }
        $lead = '';
        if (str_ends_with($paras[0], ':')) {
            $lead = '<b>' . e(array_shift($paras)) . '</b>';
        }
        return '<div class="desc">' . $lead . implode('', array_map(static fn ($x) => '<p>' . e($x) . '</p>', $paras)) . '</div>';
    }

    /** The three other products shown at the bottom: same group first. */
    private function related(array $p, array $products): array
    {
        $others = array_values(array_filter($this->orderedProducts($products), static fn ($x) => ($x['slug'] ?? null) !== ($p['slug'] ?? null)));
        $same = array_values(array_filter($others, static fn ($x) => ($x['group'] ?? null) === ($p['group'] ?? null)));
        $diff = array_values(array_filter($others, static fn ($x) => ($x['group'] ?? null) !== ($p['group'] ?? null)));
        return array_slice([...$same, ...$diff], 0, 3);
    }

    /** Intro shown beside the gallery: the first real paragraph. A short first line ending in ":" is a heading, so the next line is used. */
    private static function intro(mixed $short): string
    {
        $paras = self::lines($short);
        if (!$paras) {
            return '';
        }
        $first = str_ends_with($paras[0], ':') && Html::len($paras[0]) < 80 && count($paras) > 1 ? $paras[1] : $paras[0];
        return (string) preg_replace('/:\z/', '.', $first, 1);
    }

    public function productBody(array $p, array $content, string $lang): string
    {
        $t = $this->ctx->T[$lang];
        $pd = $t['pd'] ?? [];
        $productsPage = self::findPage($content['pages'], 'products');
        $g = $this->gallery($p);
        $imgs = $g['imgs'];
        $gal = '<div class="gal">' . ($imgs ? '<div class="big">' . $g['big'] . '</div>' : '');
        if (count($imgs) > 1) {
            $gal .= '<div class="th" aria-label="' . e($t['gallery'] ?? null) . '">';
            foreach ($imgs as $i => $u) {
                $gal .= '<button type="button"' . ($i ? '' : ' class="on" aria-current="true"') . ' aria-label="' . e(Strings::imageN($t, $i + 1)) . '">' . $this->img($u, '', Images::SIZES['thumb']) . '</button>';
            }
            $gal .= '</div>';
        }
        $gal .= '</div>';
        $slug = Html::str($p['slug'] ?? null);
        $docUrl = '/assets/docs/' . $slug . '.pdf';
        $hasPdf = ok($p['pdf'] ?? null) && $this->ctx->assets->exists(substr($docUrl, 1));
        $pdfLabel = self::sentence(ok($p['download_label'] ?? null) ? $p['download_label'] : ($pd['docTitle'] ?? null)); // original label, shown in sentence case
        $pdfBtn = $hasPdf ? '<a class="btn b3" href="' . $docUrl . '" target="_blank" rel="noopener">' . Icons::icon('download') . e($pdfLabel) . '</a>' : '';
        $benefits = $this->ctx->benefits[$slug][$lang] ?? null;
        $ben = '';
        if (is_array($benefits) && $benefits) {
            $ben = '<ul class="ben">' . implode('', array_map(static fn ($b) => '<li>' . Icons::icon('check') . '<span>' . e($b) . '</span></li>', array_values($benefits))) . '</ul>';
        }
        $spec = $this->specTable($p, $t);
        $metaLines = array_filter(preg_split('/\r?\n/', Html::str($p['meta'] ?? null)), static fn ($l) => !preg_match('/^Category[' . Html::WS . ']*:[' . Html::WS . ']*Ital-?therm[' . Html::WS . ']*\z/iu', Html::trim($l)));
        $metaText = implode("\n", $metaLines);
        $meta = $metaText !== '' ? '<p class="meta">' . self::br($metaText) . '</p>' : '';
        $tabsLabels = array_values($pd['tabs'] ?? []);
        $panels = [];
        $descHtml = self::description($p['short'] ?? null);
        if ($descHtml !== '') {
            $panels[] = ['id' => 'desc', 'label' => $tabsLabels[0] ?? null, 'html' => $descHtml];
        }
        if ($spec !== '') {
            $panels[] = ['id' => 'spec', 'label' => $tabsLabels[1] ?? null, 'html' => $spec];
        }
        if ($hasPdf || $meta !== '') {
            $docs = ($hasPdf ? '<div class="dc"><div>' . Icons::icon('doc') . '<b>' . e($pd['docTitle'] ?? null) . '</b><span>' . e($pd['docText'] ?? null) . '</span></div><a class="btn b1" href="' . $docUrl . '" target="_blank" rel="noopener">' . Icons::icon('download') . e($pdfLabel) . '</a></div>' : '') . $meta;
            $panels[] = ['id' => 'docs', 'label' => $tabsLabels[2] ?? null, 'html' => $docs];
        }
        $panels = array_values(array_filter($panels, static fn ($x) => $x['html'] !== ''));
        $tabs = '';
        if ($panels) {
            $first = $panels[0];
            foreach ($panels as $x) {
                if ($x['id'] === 'spec') {
                    $first = $x;
                    break;
                }
            }
            $tl = '';
            $tp = '';
            foreach ($panels as $x) {
                $isFirst = $x['id'] === $first['id'];
                $tl .= '<button type="button" role="tab" id="t-' . $x['id'] . '" aria-controls="p-' . $x['id'] . '" aria-selected="' . ($isFirst ? 'true' : 'false') . '" tabindex="' . ($isFirst ? 0 : -1) . '">' . e($x['label']) . '</button>';
                $tp .= '<div class="tp" role="tabpanel" id="p-' . $x['id'] . '" aria-labelledby="t-' . $x['id'] . '"' . ($isFirst ? '' : ' data-off') . '><h2 class="tph">' . e($x['label']) . '</h2>' . $x['html'] . '</div>';
            }
            $tabs = '<div class="ptab" data-first="' . $first['id'] . '"><div class="tl" role="tablist" aria-label="' . e($pd['tabList'] ?? null) . '">' . $tl . '</div>' . $tp . '</div>';
        }
        $related = implode('', array_map(fn ($x) => $this->card($x, $lang, Images::SIZES['card']), $this->related($p, $content['products'])));
        $fam = $this->familyOf($p);
        return '<section class="pdh"><div class="w">' . $this->crumbs($lang, [['name' => $productsPage['title'] ?? $t['products'] ?? null, 'url' => Routes::pageUrl('products', $lang)], ['name' => $p['code'] ?? null]]) . '</div></section>' . "\n"
            . '<section class="pdm"><div class="w pdg">' . $gal . '<div class="pi"><p class="kick"><i aria-hidden="true"></i><span>' . e($t['filters'][$fam] ?? $t['products'] ?? null) . '</span></p><h1><span class="pcode">' . e($p['code'] ?? null) . '</span><span class="ptitle">' . e(Html::displayTitle($p['title'] ?? null)) . '</span></h1><p class="intro">' . e(self::intro($p['short'] ?? null)) . '</p>' . $ben . '<div class="act"><a class="btn b1" href="#request">' . e($t['quote'] ?? null) . Icons::icon('arrow', 'ic ar') . '</a>' . $pdfBtn . '</div></div></div></section>' . "\n"
            . '<section class="pdt"><div class="w">' . $tabs . '</div></section>' . "\n"
            . '<section class="pr-s" id="request"><div class="w prg"><div class="pri"><h2>' . e(Html::replaceFirst(self::PRODUCT_FORM[$lang]['title'], '{code}', Html::str($p['code'] ?? null))) . '</h2><p>' . e(self::PRODUCT_FORM[$lang]['text']) . '</p><div class="row"><a class="btn b2" href="' . Layout::tel(array_values($content['site']['phones'] ?? [])[0] ?? null) . '">' . Icons::icon('phone') . e($t['ct']['call'] ?? null) . '</a><a class="btn b2" href="' . self::waUrl($content['site']) . '" rel="noopener">' . e($t['ct']['whatsapp'] ?? null) . '</a></div></div><div class="fcard">' . $this->requestForm($content, $lang, $p) . '</div></div></section>' . "\n"
            . '<section class="sc"><div class="w"><div class="hd"><h2>' . e($t['otherFurnaces'] ?? null) . '</h2><a class="btn b2" href="' . Routes::pageUrl('products', $lang) . '">' . e($t['allProducts'] ?? null) . '</a></div><div class="gr3">' . $related . '</div></div></section>';
    }

    // ------------------------------------------------------------------------------------------------ contact

    /** Map link: a plain Google Maps search (nothing is loaded from a third party until the visitor follows it). */
    private static function mapQuery(array $site): string
    {
        return (string) preg_replace('/[' . Html::WS . ']*Italy\z/iu', '', Html::str($site['address'] ?? null), 1);
    }

    private static function mapLink(array $site): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . Html::encodeURIComponent(self::mapQuery($site));
    }

    private static function mapEmbed(array $site, string $lang): string
    {
        return 'https://www.google.com/maps?q=' . Html::encodeURIComponent(self::mapQuery($site)) . '&hl=' . $lang . '&z=16&output=embed';
    }

    /** Request form inside a product page (same texts as PRODUCT_FORM in src/lib/views.mjs). */
    private const PRODUCT_FORM = [
        'en' => ['title' => 'Request information about {code}', 'text' => 'Fill in the form for technical information or a quote: your request will already refer to this product.'],
        'it' => ['title' => 'Richiedi informazioni su {code}', 'text' => 'Compila il modulo per informazioni tecniche o un preventivo: la richiesta sarà già riferita a questo prodotto.'],
    ];

    private static function waUrl(array $site): string
    {
        return 'https://wa.me/' . preg_replace('/\D/', '', Html::str(array_values($site['phones'] ?? [])[1] ?? null));
    }

    /**
     * The request form (posts to /contact.php). Contact page: with the product select, and ?product= / ?service= prefilled by contact.js.
     * Product page ($product given): no select, the product travels in a hidden field. `page` is the path of the page that holds the form.
     */
    private function requestForm(array $content, string $lang, ?array $product = null): string
    {
        $t = $this->ctx->T[$lang];
        $c = $t['ct'] ?? [];
        $page = self::findPage($content['pages'], 'contact') ?? [];
        $form = array_values($page['form'] ?? []);
        $L = self::FORM_LABELS[$lang];
        $at = static function (string $label) use ($form, $lang): int {
            $i = array_search($label, $form, true);
            if ($i === false) {
                throw new \RuntimeException("contact form label \"$label\" not found in $lang content");
            }
            return (int) $i;
        };
        $required = $form[$at($L['first']) - 1] ?? ($form[1] ?? null); // "(Required)" / "(Obbligatorio)" marker that precedes the name fields
        $gi = $at($L['gdpr']);
        $sentence = $form[$gi + 2] ?? null;
        $lead = $form[$at($L['link']) - 1] ?? null;
        $prodMap = [];
        foreach ($content['products'] as $p) {
            $prodMap[Html::str($p['slug'] ?? null)] = $p['code'] ?? null;
        }
        $req = '<span class="rq" aria-hidden="true">*</span><span class="vh"> ' . e($required) . '</span>';
        $fld = static function (string $id, string $name, mixed $label, string $type = 'text', ?string $ac = null, bool $mark = true, mixed $ph = null, ?int $max = null) use ($req): string {
            return '<div class="fld"><label for="' . $id . '">' . e($label) . ($mark ? $req : '') . '</label><input class="inp" id="' . $id . '" name="' . $name . '" type="' . $type . '"' . ($ac ? ' autocomplete="' . $ac . '"' : '') . (ok($ph) ? ' placeholder="' . e($ph) . '"' : '') . ($mark ? ' required' : '') . ($max ? ' maxlength="' . $max . '"' : '') . '></div>';
        };
        // Company: optional on both forms (the approved mockup has no required marker; the handler accepts it on both).
        $companyLabel = isset($L['company']) && in_array($L['company'], $form, true) ? $L['company'] : ($c['company'] ?? null);
        $company = $fld('f-company', 'company', $companyLabel, 'text', 'organization', false, null, 120);
        $options = '';
        foreach ($this->orderedProducts($content['products']) as $p) {
            $options .= '<option value="' . e($p['slug'] ?? null) . '">' . e($p['code'] ?? null) . ' – ' . e(Html::displayTitle($p['title'] ?? null)) . '</option>';
        }
        $services = [];
        foreach ($content['services'] ?? [] as $s) {
            $services[Html::str($s['slug'] ?? null)] = $s['title'] ?? null;
        }
        $attrJson = static fn (array $v): string => str_replace('&quot;', '"', e(Html::json($v ?: new \stdClass())));
        $productSel = $product ? '<input type="hidden" name="product" value="' . e($product['slug'] ?? null) . '">' : '<div class="fld"><label for="f-product">' . e($c['product'] ?? null) . '</label><select class="inp" id="f-product" name="product"><option value="">' . e($c['productPh'] ?? null) . '</option>' . $options . '</select></div>';
        return '<form class="fl" action="/contact.php" method="post" data-ok="' . e($t['sentOk'] ?? null) . '" data-err="' . e($t['sentErr'] ?? null) . '" data-sending="' . e($t['sending'] ?? null) . '" data-about="' . e($t['about'] ?? null) . '"' . ($product ? '' : ' data-products=\'' . $attrJson($prodMap) . '\' data-services=\'' . $attrJson($services) . '\'') . '>'
            . '<fieldset class="nm"><legend>' . e($form[$at($L['group'])] ?? null) . $req . '</legend><div class="row2">' . $fld('f-first', 'first_name', $form[$at($L['first'])] ?? null, 'text', 'given-name', true, null, 80) . $fld('f-last', 'last_name', $form[$at($L['last'])] ?? null, 'text', 'family-name', true, null, 80) . '</div></fieldset>'
            . '<div class="row2">' . $fld('f-email', 'email', $form[$at($L['email'])] ?? null, 'email', 'email', true, $form[$at($L['enter'])] ?? null, 254) . $fld('f-confirm', 'email_confirm', $form[$at($L['confirm'])] ?? null, 'email', 'email', true, $form[$at($L['confirm'])] ?? null, 254) . '</div>'
            . '<div class="row2">' . $company . $fld('f-phone', 'phone', $c['phone'] ?? null, 'tel', 'tel', false, null, 30) . '</div>'
            . $productSel
            . '<div class="fld"><label for="f-msg">' . e($form[$at($L['req'])] ?? null) . $req . '</label><textarea class="inp" id="f-msg" name="message" rows="6" minlength="10" maxlength="5000" required></textarea></div>'
            . '<div class="hp" aria-hidden="true"><label for="f-web">Website</label><input id="f-web" type="text" name="website" tabindex="-1" autocomplete="off" value=""></div>'
            . '<input type="hidden" name="lang" value="' . e($lang) . '">'
            . '<input type="hidden" name="page" value="' . e($product ? Routes::productUrl($product, $lang) : Routes::pageUrl('contact', $lang)) . '">'
            . ($product ? '<p class="about">' . e($t['about'] ?? null) . ' ' . e($product['code'] ?? null) . '</p>' : '<input type="hidden" name="service" value=""><p class="about" hidden></p>')
            . '<label class="ck gdpr"><input type="checkbox" name="consent" value="1" required><i aria-hidden="true"></i><span><b>' . e($form[$gi] ?? null) . '</b> ' . e($form[$gi + 1] ?? null) . ' · <strong>' . e(self::CONSENT_ASK[$lang]) . '</strong> ' . e(preg_replace('/\.?\z/', '.', Html::str($sentence), 1)) . ' ' . e($lead) . ' <a href="' . Routes::pageUrl('privacy', $lang) . '">' . e($form[$at($L['link'])] ?? null) . '</a>.</span></label>'
            . '<button class="btn b1" type="submit">' . e($t['send'] ?? null) . Icons::icon('arrow', 'ic ar') . '</button>'
            . '<div class="fmsg" role="status" aria-live="polite" aria-label="' . e($t['status'] ?? null) . '"></div>'
            . '<p class="st ok" id="st-ok">' . e($t['sentOk'] ?? null) . '</p><p class="st bad" id="st-err">' . e($t['sentErr'] ?? null) . '</p></form>';
    }

    /** Express acceptance next to the mandatory checkbox (same text in src/lib/views.mjs). */
    private const CONSENT_ASK = [
        'it' => 'Ho letto e accetto l’informativa privacy e autorizzo il trattamento dei miei dati per rispondere alla richiesta.',
        'en' => 'I have read and accept the privacy notice and authorise the processing of my data to answer my request.',
    ];

    /** Contact page (approved mockup): banner, company card with map link, form card. The form keeps the /contact.php contract. */
    private function contactBody(array $content, string $lang): string
    {
        $t = $this->ctx->T[$lang];
        $c = $t['ct'] ?? [];
        $site = $content['site'];
        $phones = array_values($site['phones'] ?? []);
        $page = self::findPage($content['pages'], 'contact') ?? [];
        $formHtml = $this->requestForm($content, $lang);
        // Left column: the original blocks, verbatim; each heading starts a card. Phone and email become links; the second phone is added.
        $cards = [];
        foreach ($page['sections'] ?? [] as $s) {
            foreach ($s['blocks'] ?? [] as $b) {
                $type = $b['type'] ?? null;
                if ($type === 'h') {
                    $cards[] = ['h' => $b['text'] ?? null, 'ps' => []];
                } elseif ($type === 'p' && $cards) {
                    $cards[count($cards) - 1]['ps'][] = $b['text'] ?? null;
                }
            }
        }
        $linkify = static function (mixed $text) use ($phones, $site): string {
            $out = self::br($text);
            foreach ($phones as $p) {
                $out = Html::replaceFirst($out, e($p), '<a href="' . Layout::tel($p) . '">' . e($p) . '</a>');
            }
            return Html::replaceFirst($out, e($site['email'] ?? null), '<a href="mailto:' . e($site['email'] ?? null) . '">' . e($site['email'] ?? null) . '</a>');
        };
        $icons = ['phone', 'pin', 'mail'];
        $side = '';
        foreach ($cards as $i => $cd) {
            $extra = '';
            if ($i === 0) {
                $wa = self::waUrl($site);
                $extra = '<p><a href="' . Layout::tel($phones[1] ?? null) . '">' . e($phones[1] ?? null) . '</a></p><div class="row"><a class="btn b1" href="' . Layout::tel($phones[0] ?? null) . '">' . Icons::icon('phone') . e($c['call'] ?? null) . '</a><a class="btn b2" href="' . $wa . '" rel="noopener">' . e($c['whatsapp'] ?? null) . '</a></div>';
            }
            $side .= '<div class="card"><div class="cl">' . Icons::icon($icons[$i % 3]) . '<h2>' . e($cd['h']) . '</h2></div>' . implode('', array_map(static fn ($x) => '<p>' . $linkify($x) . '</p>', $cd['ps'])) . $extra . '</div>';
        }
        $map = '<div class="map" data-embed="' . e(self::mapEmbed($site, $lang)) . '" data-title="' . e(Html::str($c['mapTitle'] ?? null) . ': ' . Html::str($site['address'] ?? null)) . '"><div class="mp">' . Icons::icon('pin') . '<address>' . e($site['name'] ?? null) . '<br>' . e($site['address'] ?? null) . '</address><div class="row"><button class="btn b1 mlb" type="button" hidden>' . e($c['mapLoad'] ?? null) . '</button><a class="btn b2" href="' . e(self::mapLink($site)) . '" target="_blank" rel="noopener">' . e($c['map'] ?? null) . '</a></div><p class="mn">' . e($c['mapNote'] ?? null) . '</p></div></div>';
        $lead2 = '';
        if (ok($page['lead'] ?? null)) {
            $joined = implode("\n", array_filter([$page['intro'] ?? null, $page['lead']], static fn ($x) => ok($x)));
            $lead2 = '<p class="fl-lead">' . str_replace("\n", '<br>', e($joined)) . '</p>';
        }
        $tags = implode('<i aria-hidden="true"></i>', array_map(static fn ($x) => e($x), array_values($c['tags'] ?? [])));
        return '<section class="ct-h"><div class="w"><p class="kick"><i aria-hidden="true"></i><span>' . e($page['title'] ?? null) . '</span></p><h1>' . e($c['title'] ?? null) . '</h1><p class="sub">' . e($c['sub'] ?? null) . '</p></div>' . $this->bannerPhoto($content['products'], self::BANNER_CONTACT) . "</section>\n"
            . '<section class="ct-b"><div class="w"><div class="cw"><div class="side">' . $side . $map . '</div><div class="fcard"><h2>' . e($c['formTitle'] ?? null) . '</h2>' . $lead2 . $formHtml . '</div></div><p class="ct-t">' . $tags . '</p></div></section>';
    }

    // ------------------------------------------------------------------------------------------------ privacy / cookies

    /** Privacy notice and cookie policy share one layout. `[[privacy]]` links to the privacy notice. */
    private function privacyBody(string $lang, array $site, string $which): string
    {
        $t = $this->ctx->T[$lang];
        $P = $this->ctx->legal[$lang][$which] ?? [];
        $privacyTitle = $this->ctx->legal[$lang]['privacy']['title'] ?? null;
        $sub = static function (mixed $s) use ($lang, $site, $privacyTitle): string {
            $o = e($s);
            $o = Html::replaceFirst($o, '[[privacy]]', '<a href="' . Routes::pageUrl('privacy', $lang) . '">' . e(mb_strtolower(Html::str($privacyTitle), 'UTF-8')) . '</a>');
            $o = Html::replaceFirst($o, '[[mail]]', '<a href="mailto:' . e($site['email'] ?? null) . '">' . e($site['email'] ?? null) . '</a>');
            return Html::replaceFirst($o, '[[garante]]', '<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>');
        };
        $sections = '';
        foreach ($P['sections'] ?? [] as $s) {
            $sections .= '<h2>' . e($s['h'] ?? null) . '</h2>' . implode('', array_map(static fn ($x) => '<p>' . $sub($x) . '</p>', array_values($s['p'] ?? [])));
            if (isset($s['ul']) && is_array($s['ul'])) {
                $sections .= '<ul>' . implode('', array_map(static fn ($x) => '<li>' . e($x) . '</li>', array_values($s['ul']))) . '</ul>';
            }
            $sections .= implode('', array_map(static fn ($x) => '<p>' . $sub($x) . '</p>', array_values($s['after'] ?? [])));
        }
        $kicker = $which === 'cookies' ? ($t['cookies'] ?? null) : 'Privacy';
        return '<section class="pgh"><div class="w">' . $this->crumbs($lang, [['name' => $P['title'] ?? null]]) . '<p class="kick"><i aria-hidden="true"></i><span>' . e($kicker) . '</span></p><h1>' . e($P['title'] ?? null) . '</h1><p class="sub">' . e($P['lead'] ?? null) . '</p></div></section>' . "\n"
            . '<section class="prose prv"><div class="w">' . $sections . '<p class="upd">' . e(Strings::updated($P, $this->ctx->now->format('Y'))) . '</p></div></section>';
    }

    // ------------------------------------------------------------------------------------------------ SEO inputs

    /** First photo of a product that has optimized variants, as a site path. */
    private function mainPhoto(array $p): ?string
    {
        foreach ($p['images'] ?? [] as $u) {
            if ($this->images->has($u)) {
                return $this->images->url($u);
            }
        }
        return null;
    }

    /** Per-page SEO inputs: [title, description, seo => [url,type,image,images,crumbs,product]]. Descriptions are excerpts of existing content. */
    private function seoFor(array $page, array $content): array
    {
        $lang = $page['lang'];
        $t = $this->ctx->T[$lang];
        $products = $content['products'];
        $pages = $content['pages'];
        $src = self::findPage($pages, $page['key']);
        $meta = Seo::usableMeta($src['meta_description'] ?? null) ? [$src['meta_description']] : [];
        $slides = $this->ctx->f('HERO_SLIDES');
        $s0 = $slides[0] ?? [];
        $homePhoto = $this->images->url($s0['file'] ?? self::photo(self::byCode($products, (string) ($s0['code'] ?? '')), $s0['image'] ?? null));
        $home = ['name' => $t['home'] ?? null, 'url' => Routes::pageUrl('home', $lang)];
        $productsPage = self::findPage($pages, 'products');
        $productsCrumb = ['name' => $productsPage['title'] ?? $t['products'] ?? null, 'url' => Routes::pageUrl('products', $lang)];
        $base = ['url' => $page['url'], 'type' => $page['type'], 'image' => $homePhoto];
        $self = ['name' => $page['title'], 'url' => $page['url']];
        switch ($page['type']) {
            case 'home':
                return ['title' => self::HOME_TITLE[$lang], 'description' => Seo::makeDescription([$src['lead'] ?? null, ...$meta]), 'seo' => $base];
            case 'about': {
                $ph = $this->ctx->f('ABOUT_PHOTOS')[0] ?? [];
                $image = $this->images->url(self::photo(self::byCode($products, (string) ($ph['code'] ?? '')), $ph['image'] ?? null));
                return ['title' => Routes::NAV_LABELS[$lang]['about'], 'description' => Seo::makeDescription([...$meta, $src['lead'] ?? null]), 'seo' => ['image' => $image, 'crumbs' => [$home, $self]] + $base];
            }
            case 'products': {
                // No text of its own: excerpt of the About page intro (real content), unique because About describes itself with its lead.
                $about = self::findPage($pages, 'about');
                $intro = [];
                foreach ($about['sections'][0]['blocks'] ?? [] as $b) {
                    if (($b['type'] ?? null) === 'p') {
                        $intro[] = $b['text'] ?? null;
                    }
                }
                $image = $this->mainPhoto($this->orderedProducts($products)[0] ?? []) ?? $homePhoto;
                return ['title' => $page['title'], 'description' => Seo::makeDescription([...$meta, $src['lead'] ?? null, ...$intro]), 'seo' => ['image' => $image, 'crumbs' => [$home, $self]] + $base];
            }
            case 'contact':
                return ['title' => $page['title'], 'description' => Seo::makeDescription([...$meta, ...self::lines($src['lead'] ?? null)]), 'seo' => ['crumbs' => [$home, $self]] + $base];
            case 'cookies': {
                $d = $this->ctx->legal[$lang]['cookies'] ?? [];
                return ['title' => $page['title'], 'description' => Seo::makeDescription([$d['lead'] ?? null, $d['sections'][1]['p'][0] ?? null]), 'seo' => ['crumbs' => [$home, $self]] + $base];
            }
            case 'privacy': {
                $d = $this->ctx->legal[$lang]['privacy'] ?? [];
                $first = preg_replace('/\[\[[A-Za-z0-9_]+\]\]/', '', Html::str($d['sections'][0]['p'][0] ?? null));
                return ['title' => $page['title'], 'description' => Seo::makeDescription([$d['lead'] ?? null, $first]), 'seo' => ['crumbs' => [$home, $self]] + $base];
            }
            case 'page': {
                // Custom page: seo.description if the editor wrote one, otherwise the meta description, the lead and the first paragraphs.
                $seoDesc = Html::trim(Html::str($src['seo']['description'] ?? null));
                $texts = [];
                foreach ($src['sections'] ?? [] as $sec) {
                    foreach ($sec['blocks'] ?? [] as $b) {
                        if (($b['type'] ?? null) === 'p') {
                            $texts[] = $b['text'] ?? null;
                        }
                    }
                }
                $description = $seoDesc !== '' ? Seo::makeDescription([$seoDesc]) : Seo::makeDescription([$src['meta_description'] ?? null, $src['lead'] ?? null, ...$texts]);
                return ['title' => $page['title'], 'description' => $description, 'seo' => ['crumbs' => [$home, $self]] + $base];
            }
            case 'service': {
                $s = null;
                foreach ($content['services'] as $x) {
                    if (($x['slug'] ?? null) === $page['key']) {
                        $s = $x;
                        break;
                    }
                }
                $ph = $this->ctx->f('SERVICE_PHOTOS')[$s['slug']] ?? null;
                $image = $ph ? $this->images->url(self::photo(self::byCode($products, $ph['code']), $ph['image'] ?? null)) : $homePhoto;
                $texts = [];
                foreach ($s['blocks'] ?? [] as $b) {
                    if (($b['type'] ?? null) === 'p') {
                        $texts[] = $b['text'] ?? null;
                    }
                }
                return ['title' => $s['title'] ?? null, 'description' => Seo::makeDescription($texts), 'seo' => ['image' => $image, 'crumbs' => [$home, $productsCrumb, ['name' => $s['title'] ?? null, 'url' => $page['url']]]] + $base];
            }
            case 'product': {
                $pi = null;
                foreach ($products as $i => $x) {
                    if (($x['slug'] ?? null) === $page['key']) {
                        $pi = $i;
                        break;
                    }
                }
                $p = $products[$pi];
                $images = array_values(array_map(fn ($u) => $this->images->url($u), array_filter(array_values($p['images'] ?? []), fn ($u) => $this->images->has($u))));
                // Products that open with the same paragraph (the two grain systems) describe themselves from their next paragraph, so descriptions stay unique.
                $paras = self::lines($p['short'] ?? null);
                $shared = false;
                foreach ($products as $i => $o) {
                    if ($i !== $pi && (self::lines($o['short'] ?? null)[0] ?? null) === ($paras[0] ?? null)) {
                        $shared = true;
                        break;
                    }
                }
                // The standalone word "Model"/"Mod" is dropped from the <title> to stay near 60 characters; the code stays.
                $title = (string) preg_replace('/[' . Html::WS . ']+(Model|Mod)(?=[' . Html::WS . '])/u', '', Html::str($page['title']), 1);
                $desc = Seo::makeDescription($shared && count($paras) > 1 ? [...array_slice($paras, 1), $paras[0]] : $paras);
                return ['title' => $title, 'description' => $desc, 'seo' => ['image' => $images[0] ?? $homePhoto, 'images' => $images, 'product' => $p, 'crumbs' => [$home, $productsCrumb, $self]] + $base];
            }
        }
        throw new \RuntimeException('no SEO rules for page type "' . Html::str($page['type']) . '"');
    }

    // ------------------------------------------------------------------------------------------------ entry points

    /** Renders a built page. `$page` comes from SitePages::build(). */
    public function renderSitePage(array $page): string
    {
        $lang = $page['lang'];
        $content = $this->ctx->contents[$lang];
        $switchUrls = [];
        foreach ($page['alternates'] as $a) {
            $switchUrls[$a['lang']] = $a['url'];
        }
        foreach (Routes::LANGS as $l) {
            $switchUrls[$l] ??= Routes::pageUrl('home', $l); // a custom page that exists in one language only: the switch goes to the other home
        }
        $common = ['lang' => $lang, 'site' => $content['site'], 'products' => $content['products'], 'switchUrls' => $switchUrls, 'alternates' => $page['alternates'], 'menuPages' => SitePages::menuPages($content)];
        $src = self::findPage($content['pages'], $page['key']);
        $s = $this->seoFor($page, $content);
        // The LCP image (first hero slide / first gallery image) is preloaded with the same srcset/sizes as its <img>.
        $preload = '';
        if ($page['type'] === 'home') {
            $s0 = $this->ctx->f('HERO_SLIDES')[0] ?? [];
            $preload = $this->images->preload($s0['file'] ?? self::photo(self::byCode($content['products'], (string) ($s0['code'] ?? '')), $s0['image'] ?? null), Images::SIZES['hero']);
        }
        if ($page['type'] === 'product') {
            foreach ($content['products'] as $x) {
                if (($x['slug'] ?? null) === $page['key']) {
                    foreach ($x['images'] ?? [] as $u) {
                        if ($this->images->has($u)) {
                            $preload = $this->images->preload($u, Images::SIZES['gallery']);
                            break;
                        }
                    }
                    break;
                }
            }
        }
        $withSeo = $common + ['title' => $s['title'], 'description' => $s['description'], 'seo' => $s['seo'], 'preload' => $preload, 'head' => $src['seo']['head'] ?? null];
        switch ($page['type']) {
            case 'home':
                return $this->layout->layout(['slug' => 'home', 'cta' => false, 'body' => $this->homeBody($content, $lang)] + $withSeo);
            case 'about':
                return $this->layout->layout(['slug' => 'about', 'styles' => ['/assets/css/about.css'], 'body' => $this->aboutBody($content, $lang)] + $withSeo);
            case 'products':
                return $this->layout->layout(['slug' => 'products', 'styles' => ['/assets/css/catalogue.css'], 'scripts' => ['/assets/js/catalogue.js'], 'body' => $this->catalogueBody($content, $lang)] + $withSeo);
            case 'contact':
                return $this->layout->layout(['slug' => 'contact', 'cta' => false, 'styles' => ['/assets/css/form.css', '/assets/css/contact.css'], 'scripts' => ['/assets/js/contact.js'], 'body' => $this->contactBody($content, $lang)] + $withSeo);
            case 'privacy':
                return $this->layout->layout(['slug' => 'privacy', 'head' => null, 'body' => $this->privacyBody($lang, $content['site'], 'privacy')] + $withSeo);
            case 'cookies':
                return $this->layout->layout(['slug' => 'cookies', 'head' => null, 'body' => $this->privacyBody($lang, $content['site'], 'cookies')] + $withSeo);
            case 'page':
                return $this->layout->layout(['slug' => $page['key'], 'body' => $this->layout->pageBody($src, true)] + $withSeo);
            case 'service':
                foreach ($content['services'] as $x) {
                    if (($x['slug'] ?? null) === $page['key']) {
                        return $this->layout->layout(['slug' => 'services/' . $x['slug'], 'navKey' => 'products', 'cta' => self::serviceContact($x, $lang), 'head' => null, 'body' => $this->serviceBody($x, $content, $lang)] + $withSeo);
                    }
                }
                throw new \RuntimeException("service \"{$page['key']}\" not found");
            case 'product':
                foreach ($content['products'] as $x) {
                    if (($x['slug'] ?? null) === $page['key']) {
                        return $this->layout->layout(['slug' => 'products/' . $x['slug'], 'navKey' => 'products', 'cta' => '#request', 'head' => null, 'styles' => ['/assets/css/form.css', '/assets/css/product.css'], 'scripts' => ['/assets/js/product.js', '/assets/js/contact.js'], 'body' => $this->productBody($x, $content, $lang)] + $withSeo);
                    }
                }
                throw new \RuntimeException("product \"{$page['key']}\" not found");
        }
        throw new \RuntimeException('no renderer for page type "' . Html::str($page['type']) . '"');
    }

    /** The bilingual /404.html (also served for 410 Gone). noindex, not part of the sitemap. */
    public function renderNotFound(): string
    {
        $en = self::NOT_FOUND['en'];
        $it = self::NOT_FOUND['it'];
        $links = static fn (string $l, array $n) => '<p class="acts"><a class="btn b1" href="' . Routes::pageUrl('home', $l) . '">' . e($n['home']) . '</a> <a class="btn b2" href="' . Routes::pageUrl('products', $l) . '">' . e($n['products']) . '</a> <a class="btn b2" href="' . Routes::pageUrl('contact', $l) . '">' . e($n['contact']) . '</a></p>';
        $body = '<section class="pgh"><div class="w"><p class="kick"><i aria-hidden="true"></i><span>404</span></p><h1>' . e($en['h']) . '</h1><p class="sub">' . e($en['p']) . '</p><div class="prose-links">' . $links('en', $en) . '</div></div></section>' . "\n"
            . '<section class="prose" lang="it"><div class="w"><h2>' . e($it['h']) . '</h2><p>' . e($it['p']) . '</p>' . $links('it', $it) . '</div></section>';
        $c = $this->ctx->contents['en'];
        return $this->layout->layout(['lang' => 'en', 'slug' => '404', 'title' => $en['h'] . ' / ' . $it['h'], 'description' => $en['p'] . ' ' . $it['p'], 'body' => $body, 'site' => $c['site'], 'products' => $c['products'], 'switchUrls' => ['en' => '/en/', 'it' => '/it/'], 'seo' => ['type' => 'notfound']]);
    }
}
