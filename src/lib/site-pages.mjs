import { displayTitle } from './html.mjs';
import { PRIVACY, COOKIES } from './privacy.mjs';
import { LANGS, pageUrl, serviceUrl, productUrl, isCustomSlug, validateCustomSlug } from './routes.mjs';

const fileFor = (url) => `${url.replace(/^\//, '')}index.html`;

/**
 * buildPages({en, it}) -> Page[]: {lang, slug, key, url, type, title, file, alternates:[{lang,url}]}.
 * `file` is relative to dist/. Task 6 appends product pages here; Task 8 reads this list for sitemaps/hreflang.
 */
export function buildPages(contents) {
  const pages = [];
  const add = (type, key, entries, extra = {}) => {
    const langs = LANGS.filter((l) => entries[l]); // a custom page may exist in one language only
    const alternates = langs.map((l) => ({ lang: l, url: entries[l].url }));
    for (const l of langs) {
      const { url, title } = entries[l];
      pages.push({ lang: l, slug: key, key, url, type, title, file: fileFor(url), alternates, ...extra });
    }
  };
  const find = (l, slug) => contents[l].pages.find((p) => p.slug === slug);
  for (const key of ['home', 'about', 'products', 'contact', 'privacy', 'cookies']) {
    const e = {};
    for (const l of LANGS) e[l] = { url: pageUrl(key, l), title: key === 'privacy' ? PRIVACY[l].title : key === 'cookies' ? COOKIES[l].title : (find(l, key).seo?.title ?? find(l, key).title) };
    add(key, key, e);
  }
  for (const s of contents.en.services) {
    const e = {};
    for (const l of LANGS) {
      const sl = contents[l].services.find((x) => x.slug === s.slug);
      if (!sl) throw new Error(`service "${s.slug}" missing in ${l}`);
      e[l] = { url: serviceUrl(sl, l), title: sl.title };
    }
    add('service', s.slug, e);
  }
  for (const p of contents.en.products) {
    const e = {};
    for (const l of LANGS) {
      const pl = contents[l].products.find((x) => x.slug === p.slug);
      if (!pl) throw new Error(`product "${p.slug}" missing in ${l}`);
      const t = displayTitle(pl.title);
      e[l] = { url: productUrl(pl, l), title: t.includes(pl.code) ? t : `${t} ${pl.code}` };
    }
    add('product', p.slug, e, { group: p.group, code: p.code });
  }
  // Custom pages (created in the back office): every slug of pages.json that is not a fixed page, one 'page' per slug, only in the languages that have it.
  const custom = [];
  for (const l of LANGS) for (const p of contents[l].pages) if (isCustomSlug(p.slug) && !custom.includes(p.slug)) custom.push(p.slug);
  for (const slug of custom) {
    validateCustomSlug(slug);
    const e = {};
    for (const l of LANGS) {
      const p = find(l, slug);
      if (p) e[l] = { url: pageUrl(slug, l), title: p.seo?.title ?? p.title };
    }
    add('page', slug, e);
  }
  return pages;
}

/** Custom pages that ask for a menu entry (`menu_label`): [{slug, label}] in pages.json order, shown between Products and Contact. */
export function menuPages(content) {
  return (content.pages ?? [])
    .filter((p) => isCustomSlug(p.slug) && typeof p.menu_label === 'string' && p.menu_label.trim())
    .map((p) => ({ slug: validateCustomSlug(p.slug), label: p.menu_label.trim() }));
}
