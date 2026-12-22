import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { esc, displayTitle } from './html.mjs';
import { pageUrl, productUrl, NAV_KEYS, MENU_LABELS, canonicalKey } from './routes.mjs';
import { seoHead } from './seo.mjs';
import { assetUrl } from './assets.mjs';
import { icon } from './icons.mjs';
import { imgTag, hasImage, SIZES } from './images.mjs';
import { T } from './strings.mjs';
import { MENU_PRODUCTS, MENU_LIST, HERO_SLIDES, CATALOGUE_ORDER } from './featured.mjs';

export { esc, displayTitle, pageUrl, seoHead };

const TPL = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../templates');
const partial = (name) => readFileSync(path.join(TPL, name), 'utf8').trim();
const HEAD = partial('head.html');

// Official logo: assets/img/italtherm.svg (the supplied ItalTherm.svg, only the viewBox cropped to the artwork). 724x183 -> 3.96:1.
const LOGO_H = 44;
const logo = (cls = 'lgo', lazy = false) => `<img class="${cls}" src="/assets/img/italtherm.svg" width="${Math.round(LOGO_H * 724 / 183)}" height="${LOGO_H}" alt="ItalTherm" decoding="async"${lazy ? ' loading="lazy"' : ''}>`;

const UI = {
  en: { notice2: {"title": "Privacy and cookies", "intro": "This site uses a single technical cookie and no analytics, tracking or advertising cookies, so your consent is not required. If you write to us through the form, we use your data only to answer you.", "sum": "How we handle your data", "items": [["Cookies", "only “it_notice”, a first-party technical cookie: it remembers that you closed this notice (180 days). When a page opens we load no third-party scripts, fonts or embedded content."], ["Contact form", "first name, last name, email, company, phone (optional) and message; for security also your IP address and browser. We use them only to answer your request (Art. 6(1)(b) GDPR); only authorized staff see them, we do not sell them or use them for advertising. Retention and recipients are in the privacy notice."], ["Map", "the map on the Contact page contacts Google Maps only if you press “Load the map”."], ["Your rights", "access, rectification, erasure, restriction, portability and objection, by writing to the controller (contact details in the notice); you may lodge a complaint with the Italian data protection authority (garanteprivacy.it)."]], "ok": "OK, understood", "aria": "Privacy and cookies"}, main: 'Main', menu: 'Open menu', close: 'Close menu', contact: 'Contact', privacy: 'Privacy', home: 'Italtherm home', lang: 'Language', notice: 'Notice', noticeText: 'This site does not use tracking or advertising cookies.', noticeLink: 'Full privacy notice', noticeCookies: 'Cookie policy', sub: 'Open the products menu' },
  it: { notice2: {"title": "Privacy e cookie", "intro": "Questo sito usa un solo cookie tecnico e nessun cookie di analisi, tracciamento o pubblicitario: per questo non serve il tuo consenso. Se ci scrivi dal modulo, usiamo i tuoi dati solo per risponderti.", "sum": "Come trattiamo i tuoi dati", "items": [["Cookie", "solo «it_notice», tecnico e di prima parte: ricorda che hai chiuso questo avviso (180 giorni). All’apertura della pagina non carichiamo script, font o contenuti di terzi."], ["Modulo di contatto", "nome, cognome, email, azienda, telefono (facoltativo) e messaggio; per sicurezza anche indirizzo IP e browser. Li usiamo solo per rispondere alla tua richiesta (art. 6.1.b GDPR), li vede solo il personale autorizzato, non li vendiamo e non li usiamo per pubblicità. Conservazione e destinatari sono nell’informativa."], ["Mappa", "la mappa della pagina Contatti contatta Google Maps solo se premi «Carica la mappa»."], ["I tuoi diritti", "accesso, rettifica, cancellazione, limitazione, portabilità e opposizione, scrivendo al titolare (contatti nell’informativa); puoi presentare reclamo al Garante (garanteprivacy.it)."]], "ok": "OK, ho capito", "aria": "Privacy e cookie"}, main: 'Principale', menu: 'Apri menu', close: 'Chiudi menu', contact: 'Contatti', privacy: 'Privacy', home: 'Italtherm home', lang: 'Lingua', notice: 'Avviso', noticeText: 'Questo sito non usa cookie di tracciamento o pubblicitari.', noticeLink: 'Informativa privacy completa', noticeCookies: 'Cookie policy', sub: 'Apri il menu prodotti' },
};

const tel = (p) => `tel:${p.replace(/[^+\d]/g, '')}`;
const byCode = (products, code) => products.find((x) => x.code === code);
const shortTitle = (p) => displayTitle(p.title);

/** Main navigation links. Products becomes a mega-menu trigger (`mega`) in the header and a drill-down button in the drawer. */
/** Menu entries: the four fixed pages, with the custom pages that have a `menu_label` ([{slug, label}]) between Products and Contact. */
function navItems(lang, menuPages = []) {
  const items = NAV_KEYS.map((k) => ({ k, label: MENU_LABELS[lang][k] }));
  const at = items.findIndex((x) => x.k === 'contact');
  items.splice(at < 0 ? items.length : at, 0, ...menuPages.map((m) => ({ k: m.slug, label: m.label })));
  return items;
}

function nav(lang, slug, { cls = '', products = [], mega = false, drawer = false, menuPages = [] } = {}) {
  const cur = canonicalKey(slug);
  const t = T[lang];
  return navItems(lang, menuPages).map(({ k, label: raw }) => {
    const c = cls ? ` class="${cls}"` : '';
    const label = esc(raw);
    const attrs = `href="${pageUrl(k, lang)}" data-n="${k}"${k === cur ? ' aria-current="page"' : ''}`;
    if (k === 'products' && mega && products.length) {
      return `<div class="hm"><a${c} ${attrs} aria-haspopup="true" aria-expanded="false" aria-controls="mega">${label}${icon('down', 'ic dn')}</a>${megaMenu(lang, products, t)}</div>`;
    }
    if (k === 'products' && drawer) return `<a${c} ${attrs} data-sub>${label}${icon('chevron', 'ic ch')}</a>`;
    return `<a${c} ${attrs}>${label}</a>`;
  }).join('');
}

function catIcon(cat) {
  return icon({ cc: 'conveyor', melt: 'crucible', heat: 'heat', grains: 'grains' }[cat]);
}

/** Mega menu (approved mockup): list of families on the left, one card per featured product on the right. */
function megaMenu(lang, products, t) {
  const rep = (code) => byCode(products, code);
  const list = MENU_LIST.map(({ cat, g }) => `<a href="${pageUrl('products', lang)}?g=${g}">${esc(t.menuCats[cat])}${icon('chevron', 'ic ch')}</a>`).join('');
  const cards = CATALOGUE_ORDER.filter((code) => products.some((x) => x.code === code)).map((code) => {
    const p = rep(code);
    return `<a class="mc" href="${productUrl(p, lang)}"><div class="ph">${imgTag(p.images[0], { alt: '', sizes: SIZES.menu })}</div><div class="tx"><b>${esc(p.code)}</b><span>${esc(shortTitle(p))}</span></div></a>`;
  }).join('');
  return `<div class="mega" id="mega"><div class="mi"><div class="ml"><a class="all" href="${pageUrl('products', lang)}">${esc(t.allProductsMenu)}${icon('arrow', 'ic ar')}</a>${list}</div><div class="mr">${cards}</div></div></div>`;
}

function langSwitch(lang, slug, switchUrls) {
  const item = (l) => (l === lang
    ? `<span aria-current="true">${l.toUpperCase()}</span>`
    : `<a href="${switchUrls?.[l] ?? pageUrl(slug, l)}" hreflang="${l}" lang="${l}">${l.toUpperCase()}</a>`);
  return `<span class="lang" aria-label="${esc(UI[lang].lang)}">${item('it')}<i aria-hidden="true"></i>${item('en')}</span>`;
}

function header(lang, slug, site, switchUrls, navKey, products, menuPages) {
  const ui = UI[lang];
  const t = T[lang];
  const key = navKey ?? slug;
  const phones = site.phones.map((p) => `<a href="${tel(p)}">${esc(p)}</a>`).join(' · ');
  const subList = (products.length ? MENU_LIST : []).map(({ cat, g }) => `<a class="l" href="${pageUrl('products', lang)}?g=${g}">${catIcon(cat)}<span>${esc(t.menuCats[cat])}</span>${icon('chevron', 'ic ch')}</a>`).join('');
  const prodList = (products.length ? CATALOGUE_ORDER.filter((code) => products.some((x) => x.code === code)) : []).map((code) => { const p = byCode(products, code); return `<a class="l pl" href="${productUrl(p, lang)}"><b>${esc(p.code)}</b><span>${esc(shortTitle(p))}</span>${icon('chevron', 'ic ch')}</a>`; }).join('');
  return `<header class="hdr"><div class="w"><a class="brand" href="${pageUrl('home', lang)}" aria-label="${esc(ui.home)}">${logo()}</a><nav aria-label="${esc(ui.main)}">${nav(lang, key, { products, mega: true, menuPages })}</nav><div class="rt"><button class="sb" type="button" aria-label="${esc(t.search)}" aria-haspopup="dialog" data-js="${assetUrl('/assets/js/search.js')}" data-css="${assetUrl('/assets/css/search.css')}" data-index="/assets/search-${lang}.json" data-ph="${esc(t.searchPlaceholder)}" data-none="${esc(t.searchNone)}" data-close="${esc(t.searchClose)}" data-types="${esc(JSON.stringify(t.searchTypes))}">${icon('search')}</button>${langSwitch(lang, slug, switchUrls)}<button class="bur" type="button" aria-label="${esc(ui.menu)}" aria-expanded="false" aria-controls="drawer">${icon('menu')}</button></div></div></header>
<div class="drw" id="drawer"><div class="dp pm"><div class="top"><a class="brand" href="${pageUrl('home', lang)}" aria-label="${esc(ui.home)}">${logo()}</a><button class="x" type="button" aria-label="${esc(ui.close)}">${icon('close')}</button></div>${nav(lang, key, { cls: 'l', drawer: true, menuPages })}<div class="info"><div class="lg">${icon('globe')}${langSwitch(lang, slug, switchUrls)}</div><b>${esc(site.name)}</b><br>${esc(site.address)}<br>${phones}<br><a href="mailto:${esc(site.email)}">${esc(site.email)}</a></div></div><div class="dp ps" aria-hidden="true"><div class="top"><button class="bk" type="button">${icon('back')}<span>${esc(t.productsMenu)}</span></button><button class="x" type="button" aria-label="${esc(ui.close)}">${icon('close')}</button></div>${subList}${prodList ? `<p class="gh">${esc(t.allMachines)}</p>${prodList}` : ''}<a class="l all" href="${pageUrl('products', lang)}"><span>${esc(t.allProductsMenu)}</span>${icon('arrow', 'ic ar')}</a></div></div>`;
}

/** Call-to-action strip above the footer (approved component "Hai un progetto da realizzare?"). `url`: the form of the current product or service. */
export function ctaStrip(lang, url = pageUrl('contact', lang)) {
  const t = T[lang];
  return `<section class="cta-s"><div class="w"><div class="cs"><h2>${esc(t.ctaTitle)}</h2><p>${esc(t.ctaText)}</p><a class="btn b1" href="${esc(url)}">${esc(t.ctaButton)}${icon('arrow', 'ic ar')}</a></div></div></section>`;
}

function footer(lang, slug, site, products, cta, menuPages) {
  const ui = UI[lang];
  const t = T[lang];
  const year = new Date().getFullYear();
  const pages = navItems(lang, menuPages).map(({ k, label }) => `<a href="${pageUrl(k, lang)}">${icon('chevron', 'ic ch')}${esc(label)}</a>`).join('');
  const prods = (products.length ? CATALOGUE_ORDER.filter((code) => products.some((x) => x.code === code)) : []).map((code) => { const p = byCode(products, code); return `<a href="${productUrl(p, lang)}">${icon('chevron', 'ic ch')}<span><b>${esc(code)}</b> ${esc(shortTitle(p))}</span></a>`; }).join('');
  const phones = site.phones.map((p) => `<a class="ci" href="${tel(p)}">${icon('phone')}<span>${esc(p)}</span></a>`).join('');
  return `${cta ? ctaStrip(lang, cta === true ? undefined : cta) : ''}<footer class="ft"><div class="w"><div class="fc"><div class="fb"><a class="brand" href="${pageUrl('home', lang)}" aria-label="${esc(ui.home)}">${logo('lgo', true)}</a><p>${esc(t.footTagline)}</p><i class="bar" aria-hidden="true"></i></div><details class="fd" open><summary>${esc(t.footNav)}${icon('down', 'ic dn')}</summary><div class="fl">${pages}</div></details><details class="fd" open><summary>${esc(t.footProducts)}${icon('down', 'ic dn')}</summary><div class="fl">${prods}</div></details><details class="fd" open><summary>${esc(t.footContacts)}${icon('down', 'ic dn')}</summary><div class="fl"><b>${esc(site.name)}</b><address class="ci">${icon('pin')}<span>${esc(site.address)}</span></address><a class="ci" href="mailto:${esc(site.email)}">${icon('mail')}<span>${esc(site.email)}</span></a>${phones}</div></details></div><div class="bt"><span>© <span data-year>${year}</span> ${esc(site.name)} · P.IVA ${esc(site.vat)} · REA ${esc(site.rea)}</span><span class="lg"><a href="${pageUrl('privacy', lang)}">${esc(ui.privacy)}</a><a href="${pageUrl('cookies', lang)}">${esc(t.cookies)}</a></span><a class="up" href="#main" aria-label="${esc(t.toTop)}">${icon('up')}</a></div></div></footer>`;
}

/** Cookie notice: markup is `hidden`; site.js reveals it until the visitor presses OK (cookie it_notice). */
function notice(lang) {
  const ui = UI[lang];
  const n = ui.notice2;
  const items = n.items.map(([k, v]) => `<li><b>${esc(k)}:</b> ${esc(v)}</li>`).join('');
  return `<div class="nb" role="region" aria-label="${esc(n.aria)}" hidden><p><b>${esc(n.title)}.</b> ${esc(n.intro)}</p><details><summary>${esc(n.sum)}</summary><ul>${items}</ul></details><p class="nl"><a href="${pageUrl('privacy', lang)}">${esc(ui.noticeLink)}</a> · <a href="${pageUrl('cookies', lang)}">${esc(ui.noticeCookies)}</a></p><button type="button">${esc(n.ok)}</button></div>`;
}

/**
 * Reusable shell. `body` is trusted, pre-rendered HTML (must contain the page's single <h1>).
 * `alternates` ([{lang, url}]) and `seo` ({url, type, image, images, crumbs, product}) feed the SEO head; `head` overrides it entirely.
 * `styles` / `scripts` ([asset paths]) add page-specific CSS and deferred JS (catalogue only);
 * `products` feeds the mega menu and footer; `cta: false` omits the CTA strip above the footer (home and contact have their own), a string is the target of its button.
 */
/** `switchUrls` ({en, it}) overrides the language-switch targets and `navKey` the highlighted nav item, for pages whose url is not derived from `slug` (services, products). */
export function layout({ lang, slug, title, description, body, site, products = [], cta = true, styles = [], scripts = [], alternates = [], head, preload = '', bodyClass = '', switchUrls, navKey, menuPages = [], seo: seoExtra = {} }) {
  const seo = head ?? seoHead({ title, description, alternates, ...seoExtra }, lang, { site });
  return `<!doctype html>
<html lang="${esc(lang)}">
<head>
${HEAD.replace('{{seo}}', () => seo).replace('{{preload}}', () => preload).replace('{{css}}', () => assetUrl('/assets/css/site.css'))}
${styles.map((u) => `<link rel="stylesheet" href="${assetUrl(u)}">`).join('\n')}${styles.length ? '\n' : ''}</head>
<body${bodyClass ? ` class="${bodyClass}"` : ''}>
${header(lang, slug, site, switchUrls, navKey, products, menuPages)}
<main id="main">
${body}
</main>
${footer(lang, slug, site, products, cta, menuPages)}
${notice(lang)}
<script src="${assetUrl('/assets/js/site.js')}" defer></script>
${scripts.map((u) => `<script src="${assetUrl(u)}" defer></script>`).join('\n')}${scripts.length ? '\n' : ''}</body>
</html>
`;
}

const text = (v) => String(v ?? '').trim();
/** Only same-site paths and https links are accepted for CTA buttons. */
const safeUrl = (u) => /^\/(?!\/)/.test(u) || /^https:\/\//.test(u);
const cell = (v) => esc(v).replace(/\r?\n/g, '<br>');

/**
 * One content block. p / h / list as always; image, table, cta and quote are the blocks the back office can add.
 * Unknown or incomplete blocks (image not in the manifest, cta without a safe url...) render nothing.
 * `opts.levels`: honour `level` 2-5 of an `h` block (custom pages); otherwise every `h` is an h3, as in the existing pages.
 */
export function renderBlock(b, opts) {
  if (!b || typeof b !== 'object') return '';
  if (b.type === 'p') return `<p>${esc(b.text)}</p>`;
  if (b.type === 'h') {
    const lv = opts?.levels === true && [2, 3, 4, 5].includes(Number(b.level)) ? Number(b.level) : 3;
    return lv === 3 ? `<h3>${esc(b.text)}</h3>` : `<h${lv} class="blk-h">${esc(b.text)}</h${lv}>`;
  }
  if (b.type === 'list') return `<ul>${(b.items || []).map((i) => `<li>${esc(i)}</li>`).join('')}</ul>`;
  if (b.type === 'image') {
    if (!text(b.file) || !hasImage(b.file)) return '';
    const cap = text(b.caption);
    return `<figure class="blk-img">${imgTag(text(b.file), { alt: String(b.alt ?? ''), sizes: SIZES.block })}${cap ? `<figcaption>${esc(cap)}</figcaption>` : ''}</figure>`;
  }
  if (b.type === 'table') {
    const cols = Array.isArray(b.columns) ? b.columns : [];
    const rows = Array.isArray(b.rows) ? b.rows.filter(Array.isArray) : [];
    if (!cols.length && !rows.length) return '';
    const cap = text(b.caption);
    return `<div class="blk-tbl"><table>${cap ? `<caption>${esc(cap)}</caption>` : ''}${cols.length ? `<thead><tr>${cols.map((c) => `<th scope="col">${cell(c)}</th>`).join('')}</tr></thead>` : ''}<tbody>${rows.map((r) => `<tr>${r.map((c) => `<td>${cell(c)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
  }
  if (b.type === 'cta') {
    const url = text(b.url);
    if (!text(b.label) || !safeUrl(url)) return '';
    return `<aside class="blk-cta">${text(b.text) ? `<p>${esc(text(b.text))}</p>` : ''}<a class="btn b1" href="${esc(url)}">${esc(text(b.label))}${icon('arrow', 'ic ar')}</a></aside>`;
  }
  if (b.type === 'quote') {
    if (!text(b.text)) return '';
    return `<blockquote class="blk-q"><p>${esc(text(b.text))}</p>${text(b.cite) ? `<footer>${esc(text(b.cite))}</footer>` : ''}</blockquote>`;
  }
  return '';
}

/** Generic page body: title as the single h1, lead, sections. `opts.levels` is passed on to renderBlock. */
export function pageBody(page, opts) {
  const sections = (page.sections || []).map((s) => `<section class="prose"><div class="w">${s.kicker ? `<small>${esc(s.kicker)}</small>` : ''}${s.heading ? `<h2>${esc(s.heading)}</h2>` : ''}${(s.blocks || []).map((b) => renderBlock(b, opts)).join('')}</div></section>`).join('\n');
  return `<section class="pgh"><div class="w"><h1>${esc(page.title)}</h1>${page.lead ? `<p class="sub">${esc(page.lead)}</p>` : ''}</div></section>\n${sections}`;
}

export function renderPage(page, lang, site) {
  return layout({ lang, slug: page.slug, title: page.seo?.title ?? page.title, description: page.seo?.description ?? page.meta_description, body: pageBody(page), site, head: page.seo?.head });
}
