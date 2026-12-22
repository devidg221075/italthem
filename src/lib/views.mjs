// Page bodies for home, about, catalogue and service pages. Text comes from content/<lang>; only chrome strings are in strings.mjs.
import { esc, displayTitle, layout, renderBlock, pageBody } from './render.mjs';
import { menuPages } from './site-pages.mjs';
import { icon } from './icons.mjs';
import { pageUrl, productUrl, serviceUrl, NAV_LABELS } from './routes.mjs';
import { imageUrl, imgTag, hasImage, preloadLink, SIZES } from './images.mjs';
import { T } from './strings.mjs';
import { existsSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { docUrl } from './docs.mjs';
import { PRIVACY, COOKIES } from './privacy.mjs';
import { makeDescription, usableMeta } from './seo.mjs';
import { HERO_SLIDES, MENU_PRODUCTS, familyOf, FAMILIES, SERVICE_PHOTOS, ABOUT_PHOTOS, ABOUT_HERO, ABOUT_TEAM, CATALOGUE_ORDER } from './featured.mjs';

const catIcon = (cat) => icon({ cc: 'conveyor', melt: 'crucible', heat: 'heat', grains: 'grains' }[cat]);
// Hand-written benefit points per product (content/benefits.json); products without an entry show no list.
const BENEFITS = JSON.parse(readFileSync(path.join(path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..'), 'content/benefits.json'), 'utf8'));
const sentence = (s) => { const t = String(s ?? '').trim().toLowerCase(); return t.charAt(0).toUpperCase() + t.slice(1); };
/** Breadcrumb as in the master board: house icon, chevrons, current page in blue. `trail` = [{name, url?}], the last one is the current page. */
const crumbs = (lang, trail) => `<div class="crumb"><a href="${pageUrl('home', lang)}">${icon('home')}<span>${esc(T[lang].home)}</span></a>${trail.map((x, i) => ` <span aria-hidden="true">›</span> ${i === trail.length - 1 ? `<b>${esc(x.name)}</b>` : `<a href="${x.url}">${esc(x.name)}</a>`}`).join('')}</div>`;
const tel = (p) => `tel:${p.replace(/[^+\d]/g, '')}`;
const section = (page, i) => page.sections?.[i] ?? {};
const byCode = (products, code) => {
  const p = products.find((x) => x.code === code);
  if (!p) throw new Error(`featured product "${code}" not found in content`);
  return p;
};
const photo = (product, i) => {
  const u = product.images?.[i];
  if (!u) throw new Error(`product ${product.code} has no image #${i}`);
  return u;
};
const img = (url, alt, opts) => imgTag(url, { alt, ...opts });
/** Preview mode (`PLACEHOLDERS=1 node build.mjs`): neutral "photo coming" blocks instead of the temporary photos in the hero and the section banners. Never on by default. */
const PH = process.env.PLACEHOLDERS === '1';
const phBlock = (label, w, h) => `<svg class="ph" style="position:absolute;inset:0;width:100%;height:100%" viewBox="0 0 ${w} ${h}" role="img" aria-label="${esc(label)}" preserveAspectRatio="xMidYMid slice"><defs><linearGradient id="phg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#EEF2F8"/><stop offset="1" stop-color="#D9DEE7"/></linearGradient></defs><rect width="${w}" height="${h}" rx="24" fill="url(#phg)"/><g fill="none" stroke="#9AA9C2" stroke-width="3" stroke-linejoin="round"><rect x="${w * 0.3}" y="${h * 0.22}" width="${w * 0.4}" height="${h * 0.5}" rx="10"/><path d="M${w * 0.3} ${h * 0.4}h${w * 0.4}M${w * 0.4} ${h * 0.22}v${-h * 0.07}h${w * 0.2}v${h * 0.07}"/><circle cx="${w * 0.5}" cy="${h * 0.56}" r="${Math.min(w, h) * 0.07}"/></g><text x="${w / 2}" y="${h * 0.86}" text-anchor="middle" font-family="Inter,sans-serif" font-size="${Math.max(16, Math.round(h * 0.045))}" font-weight="600" fill="#6B7A96">${esc(label)}</text></svg>`;
const phBleed = (label) => `<svg class="ph" style="position:absolute;inset:0;width:100%;height:100%" viewBox="0 0 1600 700" preserveAspectRatio="xMidYMid slice" role="img" aria-label="${esc(label)}"><defs><linearGradient id="phb" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F4F6FA"/><stop offset="1" stop-color="#CBD3E1"/></linearGradient></defs><rect width="1600" height="700" fill="url(#phb)"/><text x="800" y="690" text-anchor="middle" font-family="Inter,sans-serif" font-size="20" font-weight="600" fill="#6B7A96">${esc(label)}</text></svg>`;
const BANNER_CAT = { code: 'IT.CC', image: 1 };
const BANNER_CONTACT = { code: 'IT.MT', image: 2 };
/** Decorative photo on the right of a section banner (desktop only, hidden on narrower screens). */
const bannerPhoto = (products, b) => { const p = byCode(products, b.code); if (PH) return `<div class="bv" aria-hidden="true">${phBlock('Foto banner in arrivo', 1000, 500)}</div>`; return `<div class="bv" aria-hidden="true">${imgTag(photo(p, b.image), { alt: '', sizes: SIZES.banner })}</div>`; };
const altOf = (p) => `${p.code} ${displayTitle(p.title)}`;
const clip = (s, n = 160) => (s.length <= n ? s : `${s.slice(0, n - 1).replace(/\s+\S*$/, '')}…`);

export function orderedProducts(products) {
  const rank = (p) => { const i = CATALOGUE_ORDER.indexOf(p.code); return i < 0 ? 99 : i; };
  return [...products].sort((a, b) => rank(a) - rank(b));
}

function card(p, lang, sizes = SIZES.card, priority = false) {
  return `<a class="pc" href="${productUrl(p, lang)}"><div class="ph">${img(photo(p, 0), altOf(p), { sizes, priority })}</div><small>${esc(p.code)}</small><h3>${esc(displayTitle(p.title))}</h3></a>`;
}

function homeBody(content, lang) {
  const { pages, products, services, site } = content;
  const t = T[lang];
  const home = pages.find((p) => p.slug === 'home');
  const about = pages.find((p) => p.slug === 'about');
  const taglines = section(home, 0).blocks.filter((b) => b.type === 'p').map((b) => b.text);
  const slides = HERO_SLIDES.map((s) => { const p = byCode(products, s.code); return { p, src: s.file ?? photo(p, s.image), cat: s.cat }; });
  const aboutIntro = section(about, 0);

  // The category row follows the mockup order (IT.CC, IT.GT, IT.AF, IT.GMS), which is not the slide order.
  const cats = MENU_PRODUCTS.map((code) => slides.find((s) => s.p.code === code)).map((s) => `<li><a href="${productUrl(s.p, lang)}">${catIcon(s.cat)}<span>${esc(t.cats[s.cat])}</span><b>${esc(s.p.code)}</b></a></li>`).join('');
  const hero = `<section class="hero${PH ? ' bleed' : ''}" aria-roledescription="carousel" aria-label="${esc(t.machines)}"><div class="hbg" aria-hidden="true">${PH ? phBleed('Foto hero a tutto schermo in arrivo') : ''}</div><div class="w hbody"><div class="htx"><p class="kick"><i aria-hidden="true"></i><span lang="${t.heroKickerLang}">${esc(t.heroKicker)}</span></p><h1>${esc(t.heroTitle)}</h1><p class="sub">${esc(t.heroSub)}</p><div class="hb"><a class="btn b1" href="${pageUrl('products', lang)}">${esc(t.discoverProducts)}${icon('arrow', 'ic ar')}</a></div></div>`
    + `<div class="stage">${slides.map((s, i) => `<div class="m${i ? '' : ' on'}"${i ? ' aria-hidden="true"' : ''}>${PH ? phBlock(`Foto in arrivo · ${s.p.code}`, 600, 500) : img(s.src, altOf(s.p), { sizes: SIZES.hero, priority: i === 0 })}</div>`).join('')}</div></div>`
    + `<ul class="w cats">${cats}</ul><div class="dots" role="group" aria-label="${esc(t.dots)}">${slides.map((s, i) => `<button type="button"${i ? '' : ' class="on" aria-current="true"'} aria-label="${esc(`${t.cats[s.cat] ?? t.filters[s.cat]} ${s.p.code}`)}"></button>`).join('')}</div></section>`;

  const tg = `<section class="tg"><div class="w" style="--n:${taglines.length}">${taglines.map((x) => `<div>${esc(x)}</div>`).join('')}</div></section>`;

  const rail = `<section class="sc"><div class="w"><div class="hd"><div><div class="ey">${esc(t.catalogue)}</div><h2>${esc(section(home, 1).heading)}</h2></div><a class="btn b2" href="${pageUrl('products', lang)}">${esc(t.allSystems(products.length))}</a></div><div class="rail">${orderedProducts(products).map((p) => card(p, lang, SIZES.rail)).join('')}</div></div></section>`;

  const svc = `<section class="sc flush"><div class="w"><div class="hd"><div><div class="ey">${esc(t.whatWeDo)}</div><h2>${esc(section(home, 2).heading)}</h2></div></div><div class="svt">${services.map((s) => {
    const ph = SERVICE_PHOTOS[s.slug];
    return `<a href="${serviceUrl(s, lang)}"><div class="im">${ph ? img(photo(byCode(products, ph.code), ph.image), '', { sizes: SIZES.service }) : ''}</div><h3>${esc(s.title)}</h3><p>${esc((s.body || '').split('\n')[0])}</p></a>`;
  }).join('')}</div></div></section>`;

  const abt = `<section class="sc flush"><div class="w"><div class="hd"><div><div class="ey">${esc(aboutIntro.kicker)}</div><h2>${esc(aboutIntro.heading)}</h2></div><a class="btn b2" href="${pageUrl('about', lang)}">${esc(t.readMore)}</a></div>${(aboutIntro.blocks || []).filter((b) => b.type === 'p').map((b) => `<p class="lead" style="max-width:62ch;font-size:18px;color:var(--body)">${esc(b.text)}</p>`).join('')}</div></section>`;

  const bandSec = section(home, 3);
  const band = `<section class="sc flush"><div class="w"><div class="band"><div><div class="ey">${esc(t.contactUs)}</div><h2>${esc(bandSec.heading)}</h2></div><div class="k"><a href="${tel(site.phones[0])}"><div><span>${esc(t.phone)}</span>${esc(site.phones[0])}</div>→</a><a href="mailto:${esc(site.email)}"><div><span>${esc(t.email)}</span>${esc(site.email)}</div>→</a></div></div></div></section>`;

  return [hero, tg, rail, svc, abt, band].join('\n');
}

const check = (name, value, label, n) => `<label class="ck"><input type="checkbox" name="${name}" value="${esc(value)}"><i aria-hidden="true"></i><span>${esc(label)}</span><em>${n}</em></label>`;

function catalogueBody(content, lang) {
  const { products } = content;
  const t = T[lang];
  const c = t.cat;
  const list = orderedProducts(products);
  const groupCount = (g) => products.filter((p) => familyOf(p) === g).length;
  const filters = `<details class="cf" open><summary>${esc(c.filter)}${icon('down', 'ic dn')}</summary><div class="cb">`
    + `<fieldset><legend>${esc(c.process)}</legend>${FAMILIES.map((g) => check('g', g, t.filters[g], groupCount(g))).join('')}</fieldset>`
    + `<button class="btn b2 ap" type="button">${esc(c.apply)}</button><button class="rs" type="button" hidden>${esc(c.reset)}</button></div></details>`;
  const cards = list.map((p, i) => `<div class="cc" data-g="${esc(familyOf(p))}" data-r="${i}" data-code="${esc(p.code)}">${card(p, lang, SIZES.card, i === 0)}</div>`).join('');
  return `<section class="cat-h"><div class="w"><p class="kick"><i aria-hidden="true"></i><span>${esc(c.kicker)}</span></p><h1>${esc(c.title)}</h1><p class="sub">${esc(c.sub)}</p></div>${bannerPhoto(content.products, BANNER_CAT)}</section>
<section class="cat-b"><div class="w cl">${filters}<div class="cr"><h2 class="vh">${esc(t.catalogue)}</h2><div class="cbar"><p class="cnt" role="status" aria-live="polite" data-one="${esc(c.found(1).replace('1', '{n}'))}" data-many="${esc(c.found(2).replace('2', '{n}'))}">${esc(c.found(list.length))}</p><label class="so"><span>${esc(c.sort)}</span><select aria-label="${esc(c.sort)}"><option value="r">${esc(c.sortRel)}</option><option value="c">${esc(c.sortCode)}</option></select></label></div><div class="gr3 cg" id="pgrid" aria-label="${esc(c.list)}">${cards}</div><p class="cno" hidden>${esc(c.none)}</p></div></div></section>`;
}

const WHY_ICONS = ['factory', 'layers', 'gear', 'handshake'];
const SOLUTION_ICONS = ['crucible', 'conveyor', 'heat'];

/** About page (approved mockup, variant B): hero, strip of four reasons, "Chi siamo", three solution cards. All text comes from content/<lang>. */
function aboutBody(content, lang) {
  const { pages, products } = content;
  const t = T[lang];
  const a = t.ab;
  const page = pages.find((p) => p.slug === 'about');
  const intro = section(page, 0);
  const solutions = [1, 2, 3].map((i) => section(page, i));
  const why = section(page, 4);
  const whyP = (why.blocks || []).find((b) => b.type === 'p');
  const whyL = (why.blocks || []).find((b) => b.type === 'list');
  const heroP = byCode(products, ABOUT_HERO.code);
  const teamP = byCode(products, ABOUT_TEAM.code);
  const hero = `<section class="ab-h"><div class="w abg"><div class="abt"><p class="kick"><i aria-hidden="true"></i><span>${esc(a.kicker)}</span></p><h1>${esc(a.title)}</h1><p class="sub">${esc(a.sub)}</p></div><div class="abv">${img(photo(heroP, ABOUT_HERO.image), altOf(heroP), { sizes: SIZES.about, priority: true })}</div></div></section>`;
  const strip = `<section class="ab-s" aria-labelledby="why-h"><div class="w"><h2 class="vh" id="why-h">${esc(why.heading)}</h2><ul class="abs">${(whyL?.items ?? []).map((x, i) => `<li>${icon(WHY_ICONS[i % WHY_ICONS.length])}<span>${esc(x)}</span></li>`).join('')}</ul></div></section>`;
  const who = `<section class="ab-w"><div class="w abw"><div class="abi">${img(photo(teamP, ABOUT_TEAM.image), altOf(teamP), { sizes: SIZES.about })}</div><div class="abx"><h2>${esc(a.who)}</h2><h3>${esc(intro.heading)}</h3><p>${esc(page.lead)}</p>${(intro.blocks || []).map((b) => `<p>${esc(b.text)}</p>`).join('')}</div></div></section>`;
  const cards = solutions.map((s, i) => {
    const ph = ABOUT_PHOTOS[i];
    const prod = byCode(products, ph.code);
    return `<article class="acd"><div class="im${ph.contain ? ' c' : ''}">${img(photo(prod, ph.image), altOf(prod), { sizes: SIZES.card })}</div><div class="tx"><span class="ci">${icon(SOLUTION_ICONS[i])}</span><h3>${esc(s.heading)}</h3>${(s.blocks || []).map(renderBlock).join('')}</div></article>`;
  }).join('');
  const sols = `<section class="ab-c"><div class="w"><h2>${esc(solutions[0].kicker)}</h2><div class="abc">${cards}</div>${whyP ? `<p class="abz">${esc(whyP.text)}</p>` : ''}</div></section>`;
  return `${hero}\n${strip}\n${who}\n${sols}`;
}

/** Contact page with the service already indicated (read by contact.js). */
const serviceContact = (service, lang) => `${pageUrl('contact', lang)}?service=${encodeURIComponent(service.slug)}`;

function serviceBody(service, content, lang) {
  const t = T[lang];
  const products = pageUrl('products', lang);
  return `<section class="pgh"><div class="w">${crumbs(lang, [{ name: content.pages.find((p) => p.slug === 'products').title, url: products }, { name: service.title }])}<p class="kick"><i aria-hidden="true"></i><span>${esc(t.services)}</span></p><h1>${esc(service.title)}</h1></div></section>
<section class="prose"><div class="w">${service.blocks.map(renderBlock).join('')}<p><a class="btn b1" href="${serviceContact(service, lang)}">${esc(t.contactUs)}${icon('arrow', 'ic ar')}</a></p></div></section>`;
}

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const hasFile = (rel) => existsSync(path.join(ROOT, rel));
const localImage = (u) => hasImage(u);
const br = (s) => esc(s).replace(/\r?\n/g, '<br>');

function specCell(v, t) {
  return v === '—' ? `<td><span role="img" aria-label="${esc(t.notAvailable)}">—</span></td>` : `<td>${br(v)}</td>`;
}

function specTable(p, t) {
  const { columns = [], rows = [] } = p.specs ?? {};
  if (!rows.length) return '';
  return `<div class="spec"><div class="spec-w"><table${p.table_title ? ` aria-label="${esc(p.table_title)}"` : ''}><thead><tr><td></td>${columns.map((c) => `<th scope="col">${esc(c)}</th>`).join('')}</tr></thead><tbody>${rows.map((r) => `<tr><th scope="row">${br(r.label)}</th>${r.values.map((v) => specCell(v, t)).join('')}</tr>`).join('')}</tbody></table></div></div>`;
}

function gallery(p) {
  const imgs = (p.images ?? []).filter(localImage);
  const alt = (i) => (i ? `${altOf(p)} (${i + 1})` : altOf(p));
  const big = imgs.map((u, i) => img(u, alt(i), { sizes: SIZES.gallery, priority: i === 0, cls: i ? undefined : 'on' })).join('');
  return { big, imgs };
}

function description(short) {
  const paras = String(short ?? '').split(/\r?\n/).map((x) => x.trim()).filter(Boolean);
  if (!paras.length) return '';
  const lead = paras[0].endsWith(':') ? `<b>${esc(paras.shift())}</b>` : '';
  return `<div class="desc">${lead}${paras.map((x) => `<p>${esc(x)}</p>`).join('')}</div>`;
}

function related(p, products) {
  const others = orderedProducts(products).filter((x) => x.slug !== p.slug);
  return [...others.filter((x) => x.group === p.group), ...others.filter((x) => x.group !== p.group)].slice(0, 3);
}

/** Intro shown beside the gallery: the first real paragraph. A short first line ending in ":" ("ItalTherm Macchina per colata continua:") is a heading, so the next line is used. */
function intro(short) {
  const paras = String(short ?? '').split(/\r?\n/).map((x) => x.trim()).filter(Boolean);
  if (!paras.length) return '';
  const first = paras[0].endsWith(':') && paras[0].length < 80 && paras.length > 1 ? paras[1] : paras[0];
  return first.replace(/:$/, '.');
}

export function productBody(p, content, lang) {
  const t = T[lang];
  const pd = t.pd;
  const productsPage = content.pages.find((x) => x.slug === 'products');
  const g = gallery(p);
  const gal = `<div class="gal">${g.imgs.length ? `<div class="big">${g.big}</div>` : ''}${g.imgs.length > 1 ? `<div class="th" aria-label="${esc(t.gallery)}">${g.imgs.map((u, i) => `<button type="button"${i ? '' : ' class="on" aria-current="true"'} aria-label="${esc(t.imageN(i + 1))}">${img(u, '', { sizes: SIZES.thumb })}</button>`).join('')}</div>` : ''}</div>`;
  const hasPdf = Boolean(p.pdf && hasFile(docUrl(p.slug).slice(1)));
  const pdfLabel = sentence(p.download_label || pd.docTitle); // original label ("SCARICA SPECIFICHE TECNICHE"), shown in sentence case
  const pdfBtn = hasPdf ? `<a class="btn b3" href="${docUrl(p.slug)}" target="_blank" rel="noopener">${icon('download')}${esc(pdfLabel)}</a>` : '';
  const benefits = BENEFITS[p.slug]?.[lang];
  const ben = benefits?.length ? `<ul class="ben">${benefits.map((b) => `<li>${icon('check')}<span>${esc(b)}</span></li>`).join('')}</ul>` : '';
  const spec = specTable(p, t);
  const metaText = String(p.meta ?? '').split(/\r?\n/).filter((l) => !/^Category\s*:\s*Ital-?therm\s*$/i.test(l.trim())).join('\n');
  const meta = metaText ? `<p class="meta">${br(metaText)}</p>` : '';
  const panels = [
    { id: 'desc', label: pd.tabs[0], html: description(p.short) },
    spec && { id: 'spec', label: pd.tabs[1], html: spec },
    (hasPdf || meta) && { id: 'docs', label: pd.tabs[2], html: `${hasPdf ? `<div class="dc"><div>${icon('doc')}<b>${esc(pd.docTitle)}</b><span>${esc(pd.docText)}</span></div><a class="btn b1" href="${docUrl(p.slug)}" target="_blank" rel="noopener">${icon('download')}${esc(pdfLabel)}</a></div>` : ''}${meta}` },
  ].filter((x) => x && x.html);
  const first = panels.find((x) => x.id === 'spec') ?? panels[0];
  const tabs = `<div class="ptab" data-first="${first.id}"><div class="tl" role="tablist" aria-label="${esc(pd.tabList)}">${panels.map((x) => `<button type="button" role="tab" id="t-${x.id}" aria-controls="p-${x.id}" aria-selected="${x === first}" tabindex="${x === first ? 0 : -1}">${esc(x.label)}</button>`).join('')}</div>${panels.map((x) => `<div class="tp" role="tabpanel" id="p-${x.id}" aria-labelledby="t-${x.id}"${x === first ? '' : ' data-off'}><h2 class="tph">${esc(x.label)}</h2>${x.html}</div>`).join('')}</div>`;
  return `<section class="pdh"><div class="w">${crumbs(lang, [{ name: productsPage?.title ?? t.products, url: pageUrl('products', lang) }, { name: p.code }])}</div></section>
<section class="pdm"><div class="w pdg">${gal}<div class="pi"><p class="kick"><i aria-hidden="true"></i><span>${esc(t.filters[familyOf(p)] ?? t.products)}</span></p><h1><span class="pcode">${esc(p.code)}</span><span class="ptitle">${esc(displayTitle(p.title))}</span></h1><p class="intro">${esc(intro(p.short))}</p>${ben}<div class="act"><a class="btn b1" href="#request">${esc(t.quote)}${icon('arrow', 'ic ar')}</a>${pdfBtn}</div></div></div></section>
<section class="pdt"><div class="w">${tabs}</div></section>
<section class="pr-s" id="request"><div class="w prg"><div class="pri"><h2>${esc(PRODUCT_FORM[lang].title.replace('{code}', () => p.code))}</h2><p>${esc(PRODUCT_FORM[lang].text)}</p><div class="row"><a class="btn b2" href="${tel(content.site.phones[0])}">${icon('phone')}${esc(t.ct.call)}</a><a class="btn b2" href="${waUrl(content.site)}" rel="noopener">${esc(t.ct.whatsapp)}</a></div></div><div class="fcard">${requestForm(content, lang, p)}</div></div></section>
<section class="sc"><div class="w"><div class="hd"><h2>${esc(t.otherFurnaces)}</h2><a class="btn b2" href="${pageUrl('products', lang)}">${esc(t.allProducts)}</a></div><div class="gr3">${related(p, content.products).map((x) => card(x, lang)).join('')}</div></div></section>`;
}

// Anchors into the original `form` label array of the contact page (per language); the build fails if one is missing.
const FORM_LABELS = {
  en: { group: 'First name and last name', first: 'First name', last: 'Last name', email: 'Your email', confirm: 'Confirm Email', req: 'Your request', gdpr: 'PRIVACY (GDPR)', link: 'privacy', enter: 'Enter Email' },
  it: { company: 'Azienda', group: 'Nome e cognome del contatto', first: 'Nome', last: 'Cognome', email: 'La tua Email', confirm: 'Conferma email', req: 'Descrivi la tua richiesta', gdpr: 'PRIVACY (GDPR)', link: 'privacy', enter: 'Inserisci email' },
};

/** Request form inside a product page. `{code}` is the product code. Kept in code (not in strings.json): the live database must not need a migration. */
const PRODUCT_FORM = {
  en: { title: 'Request information about {code}', text: 'Fill in the form for technical information or a quote: your request will already refer to this product.' },
  it: { title: 'Richiedi informazioni su {code}', text: 'Compila il modulo per informazioni tecniche o un preventivo: la richiesta sarà già riferita a questo prodotto.' },
};

// Map link: a plain OpenStreetMap search (no embed, nothing is loaded from a third party until the visitor follows it).
const mapQuery = (site) => site.address.replace(/\s*Italy$/i, '');
const mapLink = (site) => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(mapQuery(site))}`;
const mapEmbed = (site, lang) => `https://www.google.com/maps?q=${encodeURIComponent(mapQuery(site))}&hl=${lang}&z=16&output=embed`;
const waUrl = (site) => `https://wa.me/${site.phones[1].replace(/\D/g, '')}`;

/**
 * The request form (posts to /contact.php). Contact page: with the product select, and `?product=` / `?service=` prefilled by contact.js.
 * Product page (`product` given): no select, the product travels in a hidden field. `page` is the path of the page that holds the form.
 */
function requestForm(content, lang, product = null) {
  const t = T[lang];
  const c = t.ct;
  const page = content.pages.find((p) => p.slug === 'contact');
  const form = page.form ?? [];
  const L = FORM_LABELS[lang];
  const at = (label) => {
    const i = form.indexOf(label);
    if (i < 0) throw new Error(`contact form label "${label}" not found in ${lang} content`);
    return i;
  };
  const required = form[at(L.first) - 1] ?? form[1]; // "(Required)" / "(Obbligatorio)" marker that precedes the name fields
  const gi = at(L.gdpr);
  const sentence = form[gi + 2];
  const lead = form[at(L.link) - 1];
  const products = Object.fromEntries(content.products.map((p) => [p.slug, p.code]));
  const req = `<span class="rq" aria-hidden="true">*</span><span class="vh"> ${esc(required)}</span>`;
  const fld = (id, name, label, { type = 'text', ac, mark = true, ph, max } = {}) => `<div class="fld"><label for="${id}">${esc(label)}${mark ? req : ''}</label><input class="inp" id="${id}" name="${name}" type="${type}"${ac ? ` autocomplete="${ac}"` : ''}${ph ? ` placeholder="${esc(ph)}"` : ''}${mark ? ' required' : ''}${max ? ` maxlength="${max}"` : ''}></div>`;
  // Company: optional on both forms (the approved mockup has no required marker; the handler accepts it on both).
  const company = fld('f-company', 'company', L.company && form.includes(L.company) ? L.company : c.company, { ac: 'organization', mark: false, max: 120 });
  const services = Object.fromEntries(content.services.map((s) => [s.slug, s.title]));
  const attrJson = (v) => esc(JSON.stringify(v)).replace(/&quot;/g, '"');
  const productSel = product ? `<input type="hidden" name="product" value="${esc(product.slug)}">` : `<div class="fld"><label for="f-product">${esc(c.product)}</label><select class="inp" id="f-product" name="product"><option value="">${esc(c.productPh)}</option>${orderedProducts(content.products).map((p) => `<option value="${esc(p.slug)}">${esc(p.code)} – ${esc(displayTitle(p.title))}</option>`).join('')}</select></div>`;
  return `<form class="fl" action="/contact.php" method="post" data-ok="${esc(t.sentOk)}" data-err="${esc(t.sentErr)}" data-sending="${esc(t.sending)}" data-about="${esc(t.about)}"${product ? '' : ` data-products='${attrJson(products)}' data-services='${attrJson(services)}'`}>`
    + `<fieldset class="nm"><legend>${esc(form[at(L.group)])}${req}</legend><div class="row2">${fld('f-first', 'first_name', form[at(L.first)], { ac: 'given-name', max: 80 })}${fld('f-last', 'last_name', form[at(L.last)], { ac: 'family-name', max: 80 })}</div></fieldset>`
    + `<div class="row2">${fld('f-email', 'email', form[at(L.email)], { type: 'email', ac: 'email', ph: form[at(L.enter)], max: 254 })}${fld('f-confirm', 'email_confirm', form[at(L.confirm)], { type: 'email', ac: 'email', ph: form[at(L.confirm)], max: 254 })}</div>`
    + `<div class="row2">${company}${fld('f-phone', 'phone', c.phone, { type: 'tel', ac: 'tel', mark: false, max: 30 })}</div>`
    + productSel
    + `<div class="fld"><label for="f-msg">${esc(form[at(L.req)])}${req}</label><textarea class="inp" id="f-msg" name="message" rows="6" minlength="10" maxlength="5000" required></textarea></div>`
    + `<div class="hp" aria-hidden="true"><label for="f-web">Website</label><input id="f-web" type="text" name="website" tabindex="-1" autocomplete="off" value=""></div>`
    + `<input type="hidden" name="lang" value="${esc(lang)}">`
    + `<input type="hidden" name="page" value="${esc(product ? productUrl(product, lang) : pageUrl('contact', lang))}">`
    + (product ? `<p class="about">${esc(t.about)} ${esc(product.code)}</p>` : `<input type="hidden" name="service" value=""><p class="about" hidden></p>`)
    + `<label class="ck gdpr"><input type="checkbox" name="consent" value="1" required><i aria-hidden="true"></i><span><b>${esc(form[gi])}</b> ${esc(form[gi + 1])} · <strong>${esc(CONSENT_ASK[lang])}</strong> ${esc(sentence.replace(/\.?$/, '.'))} ${esc(lead)} <a href="${pageUrl('privacy', lang)}">${esc(form[at(L.link)])}</a>.</span></label>`
    + `<button class="btn b1" type="submit">${esc(t.send)}${icon('arrow', 'ic ar')}</button>`
    + `<div class="fmsg" role="status" aria-live="polite" aria-label="${esc(t.status)}"></div>`
    + `<p class="st ok" id="st-ok">${esc(t.sentOk)}</p><p class="st bad" id="st-err">${esc(t.sentErr)}</p></form>`;
}

/** Express acceptance next to the mandatory checkbox (same text in server/app/Render/Views.php). */
const CONSENT_ASK = {
  it: 'Ho letto e accetto l’informativa privacy e autorizzo il trattamento dei miei dati per rispondere alla richiesta.',
  en: 'I have read and accept the privacy notice and authorise the processing of my data to answer my request.',
};

/** Contact page (approved mockup): banner, company card with map link, form card. The form keeps the /contact.php contract. */
function contactBody(content, lang) {
  const t = T[lang];
  const c = t.ct;
  const { site } = content;
  const page = content.pages.find((p) => p.slug === 'contact');
  const formHtml = requestForm(content, lang);
  // Left column: the original blocks, verbatim; each heading starts a card. Phone and email become links; the second phone is added.
  const cards = [];
  for (const b of page.sections.flatMap((s) => s.blocks ?? [])) {
    if (b.type === 'h') cards.push({ h: b.text, ps: [] });
    else if (b.type === 'p' && cards.length) cards.at(-1).ps.push(b.text);
  }
  const linkify = (text) => {
    let out = br(text);
    for (const p of site.phones) out = out.replace(esc(p), `<a href="${tel(p)}">${esc(p)}</a>`);
    return out.replace(esc(site.email), `<a href="mailto:${esc(site.email)}">${esc(site.email)}</a>`);
  };
  const icons = ['phone', 'pin', 'mail'];
  const side = cards.map((cd, i) => {
    const extra = i === 0 ? `<p><a href="${tel(site.phones[1])}">${esc(site.phones[1])}</a></p><div class="row"><a class="btn b1" href="${tel(site.phones[0])}">${icon('phone')}${esc(c.call)}</a><a class="btn b2" href="${waUrl(site)}" rel="noopener">${esc(c.whatsapp)}</a></div>` : '';
    return `<div class="card"><div class="cl">${icon(icons[i % icons.length])}<h2>${esc(cd.h)}</h2></div>${cd.ps.map((x) => `<p>${linkify(x)}</p>`).join('')}${extra}</div>`;
  }).join('');
  const map = `<div class="map" data-embed="${esc(mapEmbed(site, lang))}" data-title="${esc(`${c.mapTitle}: ${site.address}`)}"><div class="mp">${icon('pin')}<address>${esc(site.name)}<br>${esc(site.address)}</address><div class="row"><button class="btn b1 mlb" type="button" hidden>${esc(c.mapLoad)}</button><a class="btn b2" href="${esc(mapLink(site))}" target="_blank" rel="noopener">${esc(c.map)}</a></div><p class="mn">${esc(c.mapNote)}</p></div></div>`;
  return `<section class="ct-h"><div class="w"><p class="kick"><i aria-hidden="true"></i><span>${esc(page.title)}</span></p><h1>${esc(c.title)}</h1><p class="sub">${esc(c.sub)}</p></div>${bannerPhoto(content.products, BANNER_CONTACT)}</section>
<section class="ct-b"><div class="w"><div class="cw"><div class="side">${side}${map}</div><div class="fcard"><h2>${esc(c.formTitle)}</h2>${page.lead ? `<p class="fl-lead">${esc([page.intro, page.lead].filter(Boolean).join('\n')).replace(/\n/g, '<br>')}</p>` : ''}${formHtml}</div></div><p class="ct-t">${c.tags.map((x) => esc(x)).join('<i aria-hidden="true"></i>')}</p></div></section>`;
}

/** Privacy notice and cookie policy share one layout. `[[privacy]]` links to the privacy notice. */
function privacyBody(lang, site, doc = PRIVACY) {
  const t = T[lang];
  const P = doc[lang];
  const sub = (s) => esc(s)
    .replace('[[privacy]]', `<a href="${pageUrl('privacy', lang)}">${esc(PRIVACY[lang].title.toLowerCase())}</a>`)
    .replace('[[mail]]', `<a href="mailto:${esc(site.email)}">${esc(site.email)}</a>`)
    .replace('[[garante]]', '<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>');
  const sections = P.sections.map((s) => `<h2>${esc(s.h)}</h2>${s.p.map((x) => `<p>${sub(x)}</p>`).join('')}${s.ul ? `<ul>${s.ul.map((x) => `<li>${esc(x)}</li>`).join('')}</ul>` : ''}${(s.after ?? []).map((x) => `<p>${sub(x)}</p>`).join('')}`).join('');
  const kicker = doc === COOKIES ? t.cookies : 'Privacy';
  return `<section class="pgh"><div class="w">${crumbs(lang, [{ name: P.title }])}<p class="kick"><i aria-hidden="true"></i><span>${esc(kicker)}</span></p><h1>${esc(P.title)}</h1><p class="sub">${esc(P.lead)}</p></div></section>
<section class="prose prv"><div class="w">${sections}<p class="upd">${esc(P.updated(new Date().getFullYear()))}</p></div></section>`;
}

const HOME_TITLE = { en: 'ITALTHERM – Industrial Furnaces for Precious Metals', it: 'ITALTHERM – Forni industriali per metalli preziosi' };

const paragraphs = (text) => String(text ?? '').split(/\r?\n/).map((x) => x.trim()).filter(Boolean);

/** First photo of a product that has optimized variants, as a site path. */
const mainPhoto = (p) => {
  const u = (p.images ?? []).find(localImage);
  return u ? imageUrl(u) : undefined;
};

/** Per-page SEO inputs: `{title, description, seo:{url,type,image,images,crumbs,product}}`. Descriptions are excerpts of existing content. */
function seoFor(page, content) {
  const { lang } = page;
  const t = T[lang];
  const { products, pages } = content;
  const src = pages.find((p) => p.slug === page.key);
  const meta = usableMeta(src?.meta_description) ? [src.meta_description] : [];
  const homePhoto = imageUrl(HERO_SLIDES[0].file ?? photo(byCode(products, HERO_SLIDES[0].code), HERO_SLIDES[0].image));
  const home = { name: t.home, url: pageUrl('home', lang) };
  const productsPage = pages.find((p) => p.slug === 'products');
  const productsCrumb = { name: productsPage?.title ?? t.products, url: pageUrl('products', lang) };
  const base = { url: page.url, type: page.type, image: homePhoto };
  switch (page.type) {
    case 'home':
      return { title: HOME_TITLE[lang], description: makeDescription([src.lead, ...meta]), seo: base };
    case 'about': {
      const ph = ABOUT_PHOTOS[0];
      return { title: NAV_LABELS[lang].about, description: makeDescription([...meta, src.lead]), seo: { ...base, image: imageUrl(photo(byCode(products, ph.code), ph.image)), crumbs: [home, { name: page.title, url: page.url }] } };
    }
    case 'products': {
      // No text of its own: excerpt of the About page intro (real content), unique because About describes itself with its lead.
      const about = pages.find((p) => p.slug === 'about');
      const intro = (about?.sections?.[0]?.blocks ?? []).filter((b) => b.type === 'p').map((b) => b.text);
      return { title: page.title, description: makeDescription([...meta, src.lead, ...intro]), seo: { ...base, image: mainPhoto(orderedProducts(products)[0]) ?? homePhoto, crumbs: [home, { name: page.title, url: page.url }] } };
    }
    case 'contact':
      return { title: page.title, description: makeDescription([...meta, ...paragraphs(src.lead)]), seo: { ...base, crumbs: [home, { name: page.title, url: page.url }] } };
    case 'cookies':
      return { title: page.title, description: makeDescription([COOKIES[lang].lead, COOKIES[lang].sections[1].p[0]]), seo: { ...base, crumbs: [home, { name: page.title, url: page.url }] } };
    case 'privacy':
      return { title: page.title, description: makeDescription([PRIVACY[lang].lead, PRIVACY[lang].sections[0].p[0].replace(/\[\[\w+\]\]/g, '')]), seo: { ...base, crumbs: [home, { name: page.title, url: page.url }] } };
    case 'page': {
      // Custom page: seo.description if the editor wrote one, otherwise the meta description, the lead and the first paragraphs.
      const seoDesc = String(src?.seo?.description ?? '').trim();
      const texts = (src?.sections ?? []).flatMap((s) => (s.blocks ?? []).filter((b) => b.type === 'p').map((b) => b.text));
      const description = seoDesc ? makeDescription([seoDesc]) : makeDescription([src?.meta_description, src?.lead, ...texts]);
      return { title: page.title, description, seo: { ...base, crumbs: [home, { name: page.title, url: page.url }] } };
    }
    case 'service': {
      const s = content.services.find((x) => x.slug === page.key);
      const ph = SERVICE_PHOTOS[s.slug];
      const image = ph ? imageUrl(photo(byCode(products, ph.code), ph.image)) : homePhoto;
      return { title: s.title, description: makeDescription(s.blocks.filter((b) => b.type === 'p').map((b) => b.text)), seo: { ...base, image, crumbs: [home, productsCrumb, { name: s.title, url: page.url }] } };
    }
    case 'product': {
      const p = products.find((x) => x.slug === page.key);
      const images = (p.images ?? []).filter(localImage).map(imageUrl);
      // Products that open with the same paragraph (the two grain systems) describe themselves from their next paragraph, so descriptions stay unique.
      const paras = paragraphs(p.short);
      const shared = products.some((o) => o !== p && paragraphs(o.short)[0] === paras[0]);
      // The standalone word "Model"/"Mod" is dropped from the <title> to stay near 60 characters; the code stays.
      return { title: page.title.replace(/\s+(Model|Mod)(?=\s)/, ''), description: makeDescription(shared && paras.length > 1 ? [...paras.slice(1), paras[0]] : paras), seo: { ...base, image: images[0] ?? homePhoto, images, product: p, crumbs: [home, productsCrumb, { name: page.title, url: page.url }] } };
    }
    default:
      throw new Error(`no SEO rules for page type "${page.type}"`);
  }
}

/** Renders a built page. `page` comes from buildPages(); `contents` is {en, it}. */
export function renderSitePage(page, contents) {
  const content = contents[page.lang];
  const { lang } = page;
  const switchUrls = Object.fromEntries(page.alternates.map((a) => [a.lang, a.url]));
  for (const l of ['en', 'it']) switchUrls[l] ??= pageUrl('home', l); // a custom page that exists in one language only: the switch goes to the other home
  const common = { lang, site: content.site, products: content.products, switchUrls, alternates: page.alternates, menuPages: menuPages(content) };
  const src = content.pages.find((p) => p.slug === page.key);
  const { title, description, seo } = seoFor(page, content);
  // The LCP image (first hero slide / first gallery image) is preloaded with the same srcset/sizes as its <img>.
  let preload;
  if (page.type === 'home' && !PH) preload = preloadLink(HERO_SLIDES[0].file ?? photo(byCode(content.products, HERO_SLIDES[0].code), HERO_SLIDES[0].image), { sizes: SIZES.hero });
  if (page.type === 'product') {
    const first = (content.products.find((x) => x.slug === page.key).images ?? []).find(localImage);
    if (first) preload = preloadLink(first, { sizes: SIZES.gallery });
  }
  const withSeo = { ...common, title, description, seo, preload, head: src?.seo?.head };
  switch (page.type) {
    case 'home':
      return layout({ ...withSeo, slug: 'home', cta: false, bodyClass: PH ? 'hb' : '', body: homeBody(content, lang) });
    case 'about':
      return layout({ ...withSeo, slug: 'about', styles: ['/assets/css/about.css'], body: aboutBody(content, lang) });
    case 'products':
      return layout({ ...withSeo, slug: 'products', styles: ['/assets/css/catalogue.css'], scripts: ['/assets/js/catalogue.js'], body: catalogueBody(content, lang) });
    case 'contact':
      return layout({ ...withSeo, slug: 'contact', cta: false, styles: ['/assets/css/form.css', '/assets/css/contact.css'], scripts: ['/assets/js/contact.js'], body: contactBody(content, lang) });
    case 'privacy':
      return layout({ ...withSeo, slug: 'privacy', head: undefined, body: privacyBody(lang, content.site) });
    case 'cookies':
      return layout({ ...withSeo, slug: 'cookies', head: undefined, body: privacyBody(lang, content.site, COOKIES) });
    case 'page':
      return layout({ ...withSeo, slug: page.key, body: pageBody(src, { levels: true }) });
    case 'service': {
      const s = content.services.find((x) => x.slug === page.key);
      return layout({ ...withSeo, slug: `services/${s.slug}`, navKey: 'products', cta: serviceContact(s, lang), head: undefined, body: serviceBody(s, content, lang) });
    }
    case 'product': {
      const p = content.products.find((x) => x.slug === page.key);
      return layout({ ...withSeo, slug: `products/${p.slug}`, navKey: 'products', cta: '#request', head: undefined, styles: ['/assets/css/form.css', '/assets/css/product.css'], scripts: ['/assets/js/product.js', '/assets/js/contact.js'], body: productBody(p, content, lang) });
    }
    default:
      throw new Error(`no renderer for page type "${page.type}"`);
  }
}

const NOT_FOUND = {
  en: { h: 'Page not found', p: 'The page you are looking for does not exist or has been removed.', home: 'Home', products: 'Products', contact: 'Contact us' },
  it: { h: 'Pagina non trovata', p: 'La pagina che cerchi non esiste o è stata rimossa.', home: 'Home', products: 'Prodotti', contact: 'Contattaci' },
};

/** The bilingual /404.html (also served for 410 Gone). noindex, not part of the sitemap. */
export function renderNotFound(contents) {
  const en = NOT_FOUND.en;
  const it = NOT_FOUND.it;
  const links = (l, n) => `<p class="acts"><a class="btn b1" href="${pageUrl('home', l)}">${esc(n.home)}</a> <a class="btn b2" href="${pageUrl('products', l)}">${esc(n.products)}</a> <a class="btn b2" href="${pageUrl('contact', l)}">${esc(n.contact)}</a></p>`;
  const body = `<section class="pgh"><div class="w"><p class="kick"><i aria-hidden="true"></i><span>404</span></p><h1>${esc(en.h)}</h1><p class="sub">${esc(en.p)}</p><div class="prose-links">${links('en', en)}</div></div></section>
<section class="prose" lang="it"><div class="w"><h2>${esc(it.h)}</h2><p>${esc(it.p)}</p>${links('it', it)}</div></section>`;
  return layout({ lang: 'en', slug: '404', title: `${en.h} / ${it.h}`, description: `${en.p} ${it.p}`, body, site: contents.en.site, products: contents.en.products, switchUrls: { en: '/en/', it: '/it/' }, seo: { type: 'notfound' } });
}
