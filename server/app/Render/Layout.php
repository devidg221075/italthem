<?php
// Port of src/lib/render.mjs: the page shell (header, mega menu, drawer, footer, cookie notice).
//
// TEMPLATES: the PHP app is self-contained. server/app/templates/head.html and htaccess.tpl are COPIES of
// templates/head.html and server/.htaccess.tpl (used by the Node build). When you change one, copy it over the other:
//   cp templates/head.html server/app/templates/head.html && cp server/.htaccess.tpl server/app/templates/htaccess.tpl
// tests/php-render.test.mjs fails if they drift apart.
declare(strict_types=1);

namespace Italtherm\Render;

final class Layout
{
    private const LOGO_H = 44;

    private const UI = [
        'en' => ['notice2' => ['title' => 'Privacy and cookies', 'intro' => 'This site uses a single technical cookie and no analytics, tracking or advertising cookies, so your consent is not required. If you write to us through the form, we use your data only to answer you.', 'sum' => 'How we handle your data', 'items' => [['Cookies', 'only “it_notice”, a first-party technical cookie: it remembers that you closed this notice (180 days). When a page opens we load no third-party scripts, fonts or embedded content.'],['Contact form', 'first name, last name, email, company, phone (optional) and message; for security also your IP address and browser. We use them only to answer your request (Art. 6(1)(b) GDPR); only authorized staff see them, we do not sell them or use them for advertising. Retention and recipients are in the privacy notice.'],['Map', 'the map on the Contact page contacts Google Maps only if you press “Load the map”.'],['Your rights', 'access, rectification, erasure, restriction, portability and objection, by writing to the controller (contact details in the notice); you may lodge a complaint with the Italian data protection authority (garanteprivacy.it).']], 'ok' => 'OK, understood', 'aria' => 'Privacy and cookies'], 'main' => 'Main', 'menu' => 'Open menu', 'close' => 'Close menu', 'contact' => 'Contact', 'privacy' => 'Privacy', 'home' => 'Italtherm home', 'lang' => 'Language', 'notice' => 'Notice', 'noticeText' => 'This site does not use tracking or advertising cookies.', 'noticeLink' => 'Full privacy notice', 'noticeCookies' => 'Cookie policy', 'sub' => 'Open the products menu'],
        'it' => ['notice2' => ['title' => 'Privacy e cookie', 'intro' => 'Questo sito usa un solo cookie tecnico e nessun cookie di analisi, tracciamento o pubblicitario: per questo non serve il tuo consenso. Se ci scrivi dal modulo, usiamo i tuoi dati solo per risponderti.', 'sum' => 'Come trattiamo i tuoi dati', 'items' => [['Cookie', 'solo «it_notice», tecnico e di prima parte: ricorda che hai chiuso questo avviso (180 giorni). All’apertura della pagina non carichiamo script, font o contenuti di terzi.'],['Modulo di contatto', 'nome, cognome, email, azienda, telefono (facoltativo) e messaggio; per sicurezza anche indirizzo IP e browser. Li usiamo solo per rispondere alla tua richiesta (art. 6.1.b GDPR), li vede solo il personale autorizzato, non li vendiamo e non li usiamo per pubblicità. Conservazione e destinatari sono nell’informativa.'],['Mappa', 'la mappa della pagina Contatti contatta Google Maps solo se premi «Carica la mappa».'],['I tuoi diritti', 'accesso, rettifica, cancellazione, limitazione, portabilità e opposizione, scrivendo al titolare (contatti nell’informativa); puoi presentare reclamo al Garante (garanteprivacy.it).']], 'ok' => 'OK, ho capito', 'aria' => 'Privacy e cookie'], 'main' => 'Principale', 'menu' => 'Apri menu', 'close' => 'Chiudi menu', 'contact' => 'Contatti', 'privacy' => 'Privacy', 'home' => 'Italtherm home', 'lang' => 'Lingua', 'notice' => 'Avviso', 'noticeText' => 'Questo sito non usa cookie di tracciamento o pubblicitari.', 'noticeLink' => 'Informativa privacy completa', 'noticeCookies' => 'Cookie policy', 'sub' => 'Apri il menu prodotti'],
    ];

    public function __construct(private Context $ctx)
    {
    }

    // Official logo: assets/img/italtherm.svg, 724x183 -> 3.96:1.
    private function logo(string $cls = 'lgo', bool $lazy = false): string
    {
        $w = (int) floor(self::LOGO_H * 724 / 183 + 0.5);
        return '<img class="' . $cls . '" src="/assets/img/italtherm.svg" width="' . $w . '" height="' . self::LOGO_H . '" alt="ItalTherm" decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '>';
    }

    public static function tel(mixed $p): string
    {
        return 'tel:' . preg_replace('/[^+0-9]/', '', Html::str($p));
    }

    private static function byCode(array $products, string $code): ?array
    {
        foreach ($products as $x) {
            if (($x['code'] ?? null) === $code) {
                return $x;
            }
        }
        return null;
    }

    /** CATALOGUE_ORDER codes that exist in `$products`. */
    private function orderedCodes(array $products): array
    {
        $have = [];
        foreach ($products as $x) {
            $have[Html::str($x['code'] ?? null)] = true;
        }
        return array_values(array_filter($this->ctx->f('CATALOGUE_ORDER'), static fn ($code) => isset($have[$code])));
    }

    private function catIcon(string $cat): string
    {
        return Icons::icon(['cc' => 'conveyor', 'melt' => 'crucible', 'heat' => 'heat', 'grains' => 'grains'][$cat] ?? null);
    }

    /** Main navigation links. Products becomes a mega-menu trigger (`mega`) in the header and a drill-down button in the drawer. */
    /**
     * Menu entries: the four fixed pages, with the custom pages that have a `menu_label` between Products and Contact.
     *
     * @return list<array{k:string,label:string}>
     */
    private function navItems(string $lang, array $menuPages): array
    {
        $items = [];
        foreach (Routes::NAV_KEYS as $k) {
            $items[] = ['k' => $k, 'label' => Routes::MENU_LABELS[$lang][$k]];
        }
        $extra = array_map(static fn ($m) => ['k' => $m['slug'], 'label' => $m['label']], array_values($menuPages));
        $at = count($items);
        foreach ($items as $i => $x) {
            if ($x['k'] === 'contact') {
                $at = $i;
                break;
            }
        }
        array_splice($items, $at, 0, $extra);
        return $items;
    }

    private function nav(string $lang, string $slug, string $cls = '', array $products = [], bool $mega = false, bool $drawer = false, array $menuPages = []): string
    {
        $cur = Routes::canonicalKey($slug);
        $t = $this->ctx->T[$lang];
        $out = '';
        foreach ($this->navItems($lang, $menuPages) as $item) {
            $k = $item['k'];
            $c = $cls !== '' ? ' class="' . $cls . '"' : '';
            $label = e($item['label']);
            $attrs = 'href="' . Routes::pageUrl($k, $lang) . '" data-n="' . $k . '"' . ($k === $cur ? ' aria-current="page"' : '');
            if ($k === 'products' && $mega && $products) {
                $out .= '<div class="hm"><a' . $c . ' ' . $attrs . ' aria-haspopup="true" aria-expanded="false" aria-controls="mega">' . $label . Icons::icon('down', 'ic dn') . '</a>' . $this->megaMenu($lang, $products, $t) . '</div>';
            } elseif ($k === 'products' && $drawer) {
                $out .= '<a' . $c . ' ' . $attrs . ' data-sub>' . $label . Icons::icon('chevron', 'ic ch') . '</a>';
            } else {
                $out .= '<a' . $c . ' ' . $attrs . '>' . $label . '</a>';
            }
        }
        return $out;
    }

    /** Mega menu (approved mockup): list of families on the left, one card per featured product on the right. */
    private function megaMenu(string $lang, array $products, array $t): string
    {
        $list = '';
        foreach ($this->ctx->f('MENU_LIST') as $m) {
            $list .= '<a href="' . Routes::pageUrl('products', $lang) . '?g=' . Html::str($m['g'] ?? null) . '">' . e($t['menuCats'][$m['cat']] ?? null) . Icons::icon('chevron', 'ic ch') . '</a>';
        }
        $cards = '';
        foreach ($this->orderedCodes($products) as $code) {
            $p = self::byCode($products, $code);
            $cards .= '<a class="mc" href="' . Routes::productUrl($p, $lang) . '"><div class="ph">' . $this->ctx->images->tag($this->firstImage($p), sizes: Images::SIZES['menu']) . '</div><div class="tx"><b>' . e($p['code']) . '</b><span>' . e(Html::displayTitle($p['title'] ?? null)) . '</span></div></a>';
        }
        return '<div class="mega" id="mega"><div class="mi"><div class="ml"><a class="all" href="' . Routes::pageUrl('products', $lang) . '">' . e($t['allProductsMenu'] ?? null) . Icons::icon('arrow', 'ic ar') . '</a>' . $list . '</div><div class="mr">' . $cards . '</div></div></div>';
    }

    /** `p.images[0]` (undefined -> the image lookup fails like in Node). */
    private function firstImage(array $p): mixed
    {
        return $p['images'][0] ?? 'undefined';
    }

    private function langSwitch(string $lang, string $slug, ?array $switchUrls): string
    {
        $item = function (string $l) use ($lang, $slug, $switchUrls): string {
            if ($l === $lang) {
                return '<span aria-current="true">' . strtoupper($l) . '</span>';
            }
            return '<a href="' . ($switchUrls[$l] ?? Routes::pageUrl($slug, $l)) . '" hreflang="' . $l . '" lang="' . $l . '">' . strtoupper($l) . '</a>';
        };
        return '<span class="lang" aria-label="' . e(self::UI[$lang]['lang']) . '">' . $item('it') . '<i aria-hidden="true"></i>' . $item('en') . '</span>';
    }

    private function header(string $lang, string $slug, array $site, ?array $switchUrls, ?string $navKey, array $products, array $menuPages): string
    {
        $ui = self::UI[$lang];
        $t = $this->ctx->T[$lang];
        $a = $this->ctx->assets;
        $key = $navKey ?? $slug;
        $phonesArr = array_values($site['phones'] ?? []);
        $phones = implode(' · ', array_map(static fn ($p) => '<a href="' . self::tel($p) . '">' . e($p) . '</a>', $phonesArr));
        $subList = '';
        if ($products) {
            foreach ($this->ctx->f('MENU_LIST') as $m) {
                $subList .= '<a class="l" href="' . Routes::pageUrl('products', $lang) . '?g=' . Html::str($m['g'] ?? null) . '">' . $this->catIcon((string) $m['cat']) . '<span>' . e($t['menuCats'][$m['cat']] ?? null) . '</span>' . Icons::icon('chevron', 'ic ch') . '</a>';
            }
        }
        $prodList = '';
        if ($products) {
            foreach ($this->orderedCodes($products) as $code) {
                $p = self::byCode($products, $code);
                $prodList .= '<a class="l pl" href="' . Routes::productUrl($p, $lang) . '"><b>' . e($p['code']) . '</b><span>' . e(Html::displayTitle($p['title'] ?? null)) . '</span>' . Icons::icon('chevron', 'ic ch') . '</a>';
            }
        }
        $home = Routes::pageUrl('home', $lang);
        $logo = $this->logo();
        $ls = $this->langSwitch($lang, $slug, $switchUrls);
        $email = e($site['email'] ?? null);
        return '<header class="hdr"><div class="w"><a class="brand" href="' . $home . '" aria-label="' . e($ui['home']) . '">' . $logo . '</a><nav aria-label="' . e($ui['main']) . '">' . $this->nav($lang, $key, '', $products, true, false, $menuPages) . '</nav><div class="rt"><button class="sb" type="button" aria-label="' . e($t['search'] ?? null) . '" aria-haspopup="dialog" data-js="' . $a->url('/assets/js/search.js') . '" data-css="' . $a->url('/assets/css/search.css') . '" data-index="/assets/search-' . $lang . '.json" data-ph="' . e($t['searchPlaceholder'] ?? null) . '" data-none="' . e($t['searchNone'] ?? null) . '" data-close="' . e($t['searchClose'] ?? null) . '" data-types="' . e(isset($t['searchTypes']) ? Html::json($t['searchTypes']) : '') . '">' . Icons::icon('search') . '</button>' . $ls . '<button class="bur" type="button" aria-label="' . e($ui['menu']) . '" aria-expanded="false" aria-controls="drawer">' . Icons::icon('menu') . '</button></div></div></header>' . "\n"
            . '<div class="drw" id="drawer"><div class="dp pm"><div class="top"><a class="brand" href="' . $home . '" aria-label="' . e($ui['home']) . '">' . $logo . '</a><button class="x" type="button" aria-label="' . e($ui['close']) . '">' . Icons::icon('close') . '</button></div>' . $this->nav($lang, $key, 'l', [], false, true, $menuPages) . '<div class="info"><div class="lg">' . Icons::icon('globe') . $ls . '</div><b>' . e($site['name'] ?? null) . '</b><br>' . e($site['address'] ?? null) . '<br>' . $phones . '<br><a href="mailto:' . $email . '">' . $email . '</a></div></div><div class="dp ps" aria-hidden="true"><div class="top"><button class="bk" type="button">' . Icons::icon('back') . '<span>' . e($t['productsMenu'] ?? null) . '</span></button><button class="x" type="button" aria-label="' . e($ui['close']) . '">' . Icons::icon('close') . '</button></div>' . $subList . ($prodList !== '' ? '<p class="gh">' . e($t['allMachines'] ?? null) . '</p>' . $prodList : '') . '<a class="l all" href="' . Routes::pageUrl('products', $lang) . '"><span>' . e($t['allProductsMenu'] ?? null) . '</span>' . Icons::icon('arrow', 'ic ar') . '</a></div></div>';
    }

    /** Call-to-action strip above the footer (approved component "Hai un progetto da realizzare?"). $url: the form of the current product or service. */
    public function ctaStrip(string $lang, ?string $url = null): string
    {
        $t = $this->ctx->T[$lang];
        return '<section class="cta-s"><div class="w"><div class="cs"><h2>' . e($t['ctaTitle'] ?? null) . '</h2><p>' . e($t['ctaText'] ?? null) . '</p><a class="btn b1" href="' . e($url ?? Routes::pageUrl('contact', $lang)) . '">' . e($t['ctaButton'] ?? null) . Icons::icon('arrow', 'ic ar') . '</a></div></div></section>';
    }

    private function footer(string $lang, string $slug, array $site, array $products, bool|string $cta, array $menuPages): string
    {
        $ui = self::UI[$lang];
        $t = $this->ctx->T[$lang];
        $year = $this->ctx->now->format('Y');
        $pages = '';
        foreach ($this->navItems($lang, $menuPages) as $item) {
            $pages .= '<a href="' . Routes::pageUrl($item['k'], $lang) . '">' . Icons::icon('chevron', 'ic ch') . e($item['label']) . '</a>';
        }
        $prods = '';
        if ($products) {
            foreach ($this->orderedCodes($products) as $code) {
                $p = self::byCode($products, $code);
                $prods .= '<a href="' . Routes::productUrl($p, $lang) . '">' . Icons::icon('chevron', 'ic ch') . '<span><b>' . e($code) . '</b> ' . e(Html::displayTitle($p['title'] ?? null)) . '</span></a>';
            }
        }
        $phones = '';
        foreach (array_values($site['phones'] ?? []) as $p) {
            $phones .= '<a class="ci" href="' . self::tel($p) . '">' . Icons::icon('phone') . '<span>' . e($p) . '</span></a>';
        }
        return ($cta ? $this->ctaStrip($lang, $cta === true ? null : $cta) : '') . '<footer class="ft"><div class="w"><div class="fc"><div class="fb"><a class="brand" href="' . Routes::pageUrl('home', $lang) . '" aria-label="' . e($ui['home']) . '">' . $this->logo('lgo', true) . '</a><p>' . e($t['footTagline'] ?? null) . '</p><i class="bar" aria-hidden="true"></i></div><details class="fd" open><summary>' . e($t['footNav'] ?? null) . Icons::icon('down', 'ic dn') . '</summary><div class="fl">' . $pages . '</div></details><details class="fd" open><summary>' . e($t['footProducts'] ?? null) . Icons::icon('down', 'ic dn') . '</summary><div class="fl">' . $prods . '</div></details><details class="fd" open><summary>' . e($t['footContacts'] ?? null) . Icons::icon('down', 'ic dn') . '</summary><div class="fl"><b>' . e($site['name'] ?? null) . '</b><address class="ci">' . Icons::icon('pin') . '<span>' . e($site['address'] ?? null) . '</span></address><a class="ci" href="mailto:' . e($site['email'] ?? null) . '">' . Icons::icon('mail') . '<span>' . e($site['email'] ?? null) . '</span></a>' . $phones . '</div></details></div><div class="bt"><span>© <span data-year>' . $year . '</span> ' . e($site['name'] ?? null) . ' · P.IVA ' . e($site['vat'] ?? null) . ' · REA ' . e($site['rea'] ?? null) . '</span><span class="lg"><a href="' . Routes::pageUrl('privacy', $lang) . '">' . e($ui['privacy']) . '</a><a href="' . Routes::pageUrl('cookies', $lang) . '">' . e($t['cookies'] ?? null) . '</a>' . ($this->ctx->stats ? '<button type="button" class="cpref">' . e(self::CONSENT[$lang]['pref']) . '</button>' : '') . '</span><a class="up" href="#main" aria-label="' . e($t['toTop'] ?? null) . '">' . Icons::icon('up') . '</a></div></div></footer>';
    }

    /** Notice while the statistics are on: Reject and Accept have the same look (assets/js/hit.js). */
    private const CONSENT = [
        'en' => ['title' => 'Privacy and cookies', 'text' => 'We count visits anonymously, without cookies. With your consent we also record the path of your visit (pages, duration, device) to improve the site. No advertising, no third parties.', 'no' => 'Reject', 'yes' => 'Accept', 'pref' => 'Cookie preferences'],
        'it' => ['title' => 'Privacy e cookie', 'text' => 'Contiamo le visite in forma anonima, senza cookie. Con il tuo consenso registriamo anche il percorso della tua visita (pagine, durata, dispositivo) per migliorare il sito. Nessuna pubblicità, nessun servizio di terzi.', 'no' => 'Rifiuta', 'yes' => 'Accetta', 'pref' => 'Preferenze cookie'],
    ];

    private function consent(string $lang): string
    {
        $c = self::CONSENT[$lang];
        $ui = self::UI[$lang];
        return '<div class="nb" data-consent role="region" aria-label="' . e($c['title']) . '" hidden><p><b>' . e($c['title']) . '.</b> ' . e($c['text']) . '</p><p class="nl"><a href="' . Routes::pageUrl('privacy', $lang) . '">' . e($ui['noticeLink']) . '</a> · <a href="' . Routes::pageUrl('cookies', $lang) . '">' . e($ui['noticeCookies']) . '</a></p><div class="nc"><button type="button" data-c="no">' . e($c['no']) . '</button><button type="button" data-c="yes">' . e($c['yes']) . '</button></div></div>';
    }

    /** Cookie notice: markup is `hidden`; site.js reveals it until the visitor presses OK (cookie it_notice). */
    private function notice(string $lang): string
    {
        $ui = self::UI[$lang];
        $n = $ui['notice2'];
        $items = '';
        foreach ($n['items'] as [$k, $v]) {
            $items .= '<li><b>' . e($k) . ':</b> ' . e($v) . '</li>';
        }
        return '<div class="nb" role="region" aria-label="' . e($n['aria']) . '" hidden><p><b>' . e($n['title']) . '.</b> ' . e($n['intro']) . '</p><details><summary>' . e($n['sum']) . '</summary><ul>' . $items . '</ul></details><p class="nl"><a href="' . Routes::pageUrl('privacy', $lang) . '">' . e($ui['noticeLink']) . '</a> · <a href="' . Routes::pageUrl('cookies', $lang) . '">' . e($ui['noticeCookies']) . '</a></p><button type="button">' . e($n['ok']) . '</button></div>';
    }

    /**
     * Reusable shell. `body` is trusted, pre-rendered HTML (must contain the page's single <h1>).
     * Options (same names as the JS version): lang, slug, title, description, body, site, products=[], cta=true, styles=[], scripts=[],
     * alternates=[], head (overrides the SEO head entirely), preload='', bodyClass='', switchUrls, navKey, seo=[] (url,type,image,images,crumbs,product).
     */
    public function layout(array $o): string
    {
        $lang = $o['lang'];
        $slug = (string) ($o['slug'] ?? '');
        $site = $o['site'] ?? [];
        $products = $o['products'] ?? [];
        $styles = $o['styles'] ?? [];
        $scripts = $o['scripts'] ?? [];
        $a = $this->ctx->assets;
        $seo = $o['head'] ?? Seo::seoHead(['title' => $o['title'] ?? null, 'description' => $o['description'] ?? null, 'alternates' => $o['alternates'] ?? []] + ($o['seo'] ?? []), $lang, ['site' => $site]);
        // HEAD.replace('{{seo}}').replace('{{preload}}').replace('{{css}}'): first occurrence each, in this order
        $head = Html::replaceFirst($this->ctx->head, '{{seo}}', $seo);
        $head = Html::replaceFirst($head, '{{preload}}', (string) ($o['preload'] ?? ''));
        $head = Html::replaceFirst($head, '{{css}}', $a->url('/assets/css/site.css'));
        $bodyClass = (string) ($o['bodyClass'] ?? '');
        $stylesHtml = implode("\n", array_map(static fn ($u) => '<link rel="stylesheet" href="' . $a->url($u) . '">', $styles));
        $scriptsHtml = implode("\n", array_map(static fn ($u) => '<script src="' . $a->url($u) . '" defer></script>', $scripts));
        return "<!doctype html>\n<html lang=\"" . e($lang) . "\">\n<head>\n"
            . $head . "\n"
            . $stylesHtml . ($styles ? "\n" : '') . "</head>\n"
            . '<body' . ($bodyClass !== '' ? ' class="' . $bodyClass . '"' : '') . ">\n"
            . $this->header($lang, $slug, $site, $o['switchUrls'] ?? null, $o['navKey'] ?? null, $products, $o['menuPages'] ?? []) . "\n"
            . "<main id=\"main\">\n" . $o['body'] . "\n</main>\n"
            . $this->footer($lang, $slug, $site, $products, $o['cta'] ?? true, $o['menuPages'] ?? []) . "\n"
            . ($this->ctx->stats ? $this->consent($lang) : $this->notice($lang)) . "\n"
            . '<script src="' . $a->url('/assets/js/site.js') . "\" defer></script>\n"
            . $scriptsHtml . ($scripts ? "\n" : '') . ($this->ctx->stats ? '<script src="' . $a->url('/assets/js/hit.js') . "\" defer></script>\n" : '') . "</body>\n</html>\n";
    }

    private static function text(mixed $v): string
    {
        return Html::trim(Html::str($v));
    }

    /** Only same-site paths and https links are accepted for CTA buttons. */
    private static function safeUrl(string $u): bool
    {
        return (bool) preg_match('~^/(?!/)~', $u) || (bool) preg_match('~^https://~', $u);
    }

    private static function cell(mixed $v): string
    {
        return (string) preg_replace('/\r?\n/', '<br>', e($v));
    }

    /**
     * One content block. p / h / list as always; image, table, cta and quote are the blocks the back office can add.
     * Unknown or incomplete blocks (image not in the manifest, cta without a safe url...) render nothing.
     * `$levels`: honour `level` 2-5 of an `h` block (custom pages); otherwise every `h` is an h3, as in the existing pages.
     */
    public function renderBlock(mixed $b, bool $levels = false): string
    {
        if (!is_array($b)) {
            return '';
        }
        $type = $b['type'] ?? null;
        if ($type === 'p') {
            return '<p>' . e($b['text'] ?? null) . '</p>';
        }
        if ($type === 'h') {
            $lv = $b['level'] ?? null;
            $lv = $levels && is_numeric($lv) && in_array((int) $lv, [2, 3, 4, 5], true) && (float) $lv == (int) $lv ? (int) $lv : 3;
            return $lv === 3 ? '<h3>' . e($b['text'] ?? null) . '</h3>' : "<h$lv class=\"blk-h\">" . e($b['text'] ?? null) . "</h$lv>";
        }
        if ($type === 'list') {
            return '<ul>' . implode('', array_map(static fn ($i) => '<li>' . e($i) . '</li>', array_values($b['items'] ?? []))) . '</ul>';
        }
        if ($type === 'image') {
            $file = self::text($b['file'] ?? null);
            if ($file === '' || !$this->ctx->images->has($file)) {
                return '';
            }
            $cap = self::text($b['caption'] ?? null);
            return '<figure class="blk-img">' . $this->ctx->images->tag($file, sizes: Images::SIZES['block'], alt: Html::str($b['alt'] ?? null)) . ($cap !== '' ? '<figcaption>' . e($cap) . '</figcaption>' : '') . '</figure>';
        }
        if ($type === 'table') {
            $cols = is_array($b['columns'] ?? null) ? array_values($b['columns']) : [];
            $rows = is_array($b['rows'] ?? null) ? array_values(array_filter($b['rows'], 'is_array')) : [];
            if (!$cols && !$rows) {
                return '';
            }
            $cap = self::text($b['caption'] ?? null);
            $head = $cols ? '<thead><tr>' . implode('', array_map(static fn ($c) => '<th scope="col">' . self::cell($c) . '</th>', $cols)) . '</tr></thead>' : '';
            $body = implode('', array_map(static fn ($r) => '<tr>' . implode('', array_map(static fn ($c) => '<td>' . self::cell($c) . '</td>', array_values($r))) . '</tr>', $rows));
            return '<div class="blk-tbl"><table>' . ($cap !== '' ? '<caption>' . e($cap) . '</caption>' : '') . $head . '<tbody>' . $body . '</tbody></table></div>';
        }
        if ($type === 'cta') {
            $url = self::text($b['url'] ?? null);
            $label = self::text($b['label'] ?? null);
            if ($label === '' || !self::safeUrl($url)) {
                return '';
            }
            $txt = self::text($b['text'] ?? null);
            return '<aside class="blk-cta">' . ($txt !== '' ? '<p>' . e($txt) . '</p>' : '') . '<a class="btn b1" href="' . e($url) . '">' . e($label) . Icons::icon('arrow', 'ic ar') . '</a></aside>';
        }
        if ($type === 'quote') {
            $txt = self::text($b['text'] ?? null);
            if ($txt === '') {
                return '';
            }
            $cite = self::text($b['cite'] ?? null);
            return '<blockquote class="blk-q"><p>' . e($txt) . '</p>' . ($cite !== '' ? '<footer>' . e($cite) . '</footer>' : '') . '</blockquote>';
        }
        return '';
    }

    /** Generic page body: title as the single h1, lead, sections. `$levels` is passed on to renderBlock. */
    public function pageBody(array $page, bool $levels = false): string
    {
        $sections = [];
        foreach ($page['sections'] ?? [] as $s) {
            $blocks = implode('', array_map(fn ($b) => $this->renderBlock($b, $levels), array_values($s['blocks'] ?? [])));
            $sections[] = '<section class="prose"><div class="w">' . (ok($s['kicker'] ?? null) ? '<small>' . e($s['kicker']) . '</small>' : '') . (ok($s['heading'] ?? null) ? '<h2>' . e($s['heading']) . '</h2>' : '') . $blocks . '</div></section>';
        }
        return '<section class="pgh"><div class="w"><h1>' . e($page['title'] ?? null) . '</h1>' . (ok($page['lead'] ?? null) ? '<p class="sub">' . e($page['lead']) . '</p>' : '') . "</div></section>\n" . implode("\n", $sections);
    }

    public function renderPage(array $page, string $lang, array $site): string
    {
        return $this->layout(['lang' => $lang, 'slug' => $page['slug'], 'title' => $page['seo']['title'] ?? $page['title'] ?? null, 'description' => $page['seo']['description'] ?? $page['meta_description'] ?? null, 'body' => $this->pageBody($page), 'site' => $site, 'head' => $page['seo']['head'] ?? null]);
    }
}
