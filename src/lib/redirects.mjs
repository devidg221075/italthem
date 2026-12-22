// Old WordPress URLs -> new URLs, and the Apache .htaccess built from them.
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { NOINDEX } from './seo.mjs';

// Redirect targets are built from the requested host, so no domain is ever written into .htaccess.
const HOST_URL = 'https://%{ENV:ITHOST}';
import { pageUrl, productUrl, serviceUrl } from './routes.mjs';

const TPL = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../server/.htaccess.tpl');

/** Theme demo pages with no content of their own (docs/CHANGES.md "Pagine demo del tema da eliminare"): answered with 410 Gone. */
export const DEMO_GONE = ['blog-grid', 'faqs', 'projects-gird', 'pricing', 'cart', 'cart-2', 'checkout', 'checkout-2', 'my-account', 'testimonials', 'team-grid', 'services-gird', 'content-from-mizox'];

/** Demo pages that map to a real page instead: slug -> canonical page key. `home` was the theme's home copy; the continuous-casting draft duplicated "About us". */
export const DEMO_MOVED = { home: 'home', 'italtherm-continuous-casting-machine': 'about' };

/** Old WordPress product-tag slug -> product slug. */
export const PRODUCT_TAGS = {
  'automatic-bullion-bars-production-system-mod-it-kb': 'it-kb', 'continuous-casting-machines-it-cc': 'it-cc', 'annealing-furnaces': 'it-af',
  'controlled-atmosphere-belt-furnace-model-it-bf': 'it-bf', 'continuous-wire-annealing': 'it-cwa',
  'gear-driven-tilting-metal-melting-furnace-model-it-gt': 'it-gt', 'grains-production-system-it-gms': 'it-gms',
  'grains-production-system-model-it-gmb': 'it-gmb', 'manual-tiltingit-mt': 'it-mt', 'static-metal-melting-furnace-it-sm': 'it-sm',
  'vacuum-flake-production-system-it-fm': 'it-fm',
};

/** The shop renamed the English URL of IT.CWA after the content was captured ("anealing" -> "annealing"): both must redirect. */
export const EXTRA_MOVED = [{ from: '/product/continuous-wire-annealing/', slug: 'it-cwa' }];

const norm = (p) => (p === '/' ? p : p.replace(/\/+$/, ''));

/**
 * buildRedirects(contents) -> Redirect[] ({from, to?, status}). Every content `old_path` that is not already its own new URL is
 * redirected to the new page of the same language; demo pages get 410 (or a 301 for DEMO_MOVED). Query strings are dropped by the rules.
 */
export function buildRedirects(contents) {
  const out = new Map();
  const add = (from, to) => {
    if (norm(from) === '/' || (to && norm(from) === norm(to))) return; // `/` is the language chooser; `/it/...` paths that kept their URL stay
    if (out.has(norm(from))) throw new Error(`duplicate redirect source ${from}`);
    out.set(norm(from), to ? { from, to, status: 301 } : { from, status: 410 });
  };
  for (const lang of ['en', 'it']) {
    const c = contents[lang];
    for (const p of c.pages) if (p.old_path) add(p.old_path, pageUrl(p.slug, lang));
    for (const p of c.products) if (p.old_path) add(p.old_path, productUrl(p, lang));
    for (const s of c.services) if (s.old_path) add(s.old_path, serviceUrl(s, lang));
    const prefix = lang === 'en' ? '/' : '/it/';
    add(`${prefix}product-category/ital-therm/`, pageUrl('products', lang));
    // "tag" archives of the old shop: each one listed a single product (the AF tag is "annealing-furnaces")
    for (const [tag, slug] of Object.entries(PRODUCT_TAGS)) {
      const p = c.products.find((x) => x.slug === slug);
      add(`${prefix}product-tag/${tag}/`, p ? productUrl(p, lang) : pageUrl('products', lang));
    }
    for (const slug of DEMO_GONE) add(`${prefix}${slug}/`);
    for (const [slug, key] of Object.entries(DEMO_MOVED)) add(`${prefix}${slug}/`, pageUrl(key, lang));
  }
  for (const x of EXTRA_MOVED) add(x.from, productUrl(contents.en.products.find((p) => p.slug === x.slug), 'en'));
  // The old data-sheet PDFs (wp-content/uploads/...) now live in /assets/docs/<product>.pdf
  for (const p of contents.en.products) {
    if (!p.pdf) continue;
    const from = decodeURIComponent(new URL(p.pdf).pathname);
    if (!out.has(norm(from))) out.set(norm(from), { from, to: `/assets/docs/${p.slug}.pdf`, status: 301 });
  }
  return [...out.values()];
}

const escRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

function rule(r) {
  const pdf = /\.pdf$/i.test(r.from);
  // a space inside a RewriteRule pattern needs escaping: `.` matches it just as well
  const body = escRe(r.from.replace(/^\/+/, '').replace(/\/+$/, '')).replace(/ /g, '.');
  const re = pdf ? `^${body}$` : `^${body}/?$`;
  // Absolute https targets: any scheme or host reaches the final canonical URL in one hop, and a TLS-terminating proxy cannot downgrade it.
  return r.status === 410 ? `RewriteRule ${re} - [G,L]` : `RewriteRule ${re} ${HOST_URL}${r.to}? [R=301,L]`;
}

/** buildHtaccess(map) -> the server/.htaccess.tpl template with the redirect section filled in. */
export function buildHtaccess(map) {
  const moved = map.filter((r) => r.status === 301).map(rule);
  const gone = map.filter((r) => r.status === 410).map(rule);
  const section = [
    '# --- 301: old WordPress URLs -> new pages (with or without trailing slash; the trailing "?" drops the query string) ---',
    ...moved,
    '',
    '# --- 410 Gone: demo pages of the old theme, never real content ---',
    ...gone,
  ].join('\n');
  return readFileSync(TPL, 'utf8')
    .replace('# {{REDIRECTS}}', () => section)
    .replaceAll('{{SITE_URL}}', HOST_URL)
    .replace('# {{NOINDEX}}', () => (NOINDEX ? 'Header always set X-Robots-Tag "noindex, nofollow"' : '# (production: indexing allowed)'));
}
