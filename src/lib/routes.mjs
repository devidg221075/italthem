export const LANGS = ['en', 'it'];

// canonical key -> url slug per language ('' = language root)
const SLUGS = {
  home: { en: '', it: '' },
  about: { en: 'about-us', it: 'chi-siamo' },
  products: { en: 'products', it: 'prodotti' },
  contact: { en: 'contact', it: 'contatti' },
  privacy: { en: 'privacy', it: 'privacy' },
  cookies: { en: 'cookie-policy', it: 'cookie-policy' },
};
const ALIASES = { 'about-us': 'about', 'chi-siamo': 'about', prodotti: 'products', contatti: 'contact', contattaci: 'contact' };

/** Pages the site always has (their content comes from fixed templates). Any other slug in pages.json is a custom page: /<lang>/<slug>/. */
export const FIXED_SLUGS = ['home', 'about', 'products', 'contact', 'privacy', 'cookies'];
export const isCustomSlug = (slug) => !FIXED_SLUGS.includes(slug);
const RESERVED_SLUGS = new Set([...FIXED_SLUGS, ...Object.keys(ALIASES), 'products', 'prodotti', 'services', 'servizi', 'about-us', 'chi-siamo', 'contact', 'contatti', 'cookie-policy']);

/** A custom page slug is lowercase words joined by single hyphens and must not collide with a fixed route or section folder. */
export function validateCustomSlug(slug) {
  if (typeof slug !== 'string' || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)) throw new Error(`custom page slug "${slug}" is not valid (lowercase letters, digits and single hyphens)`);
  if (RESERVED_SLUGS.has(slug)) throw new Error(`custom page slug "${slug}" is reserved`);
  return slug;
}

export const NAV_KEYS = ['home', 'about', 'products', 'contact'];

export const NAV_LABELS = {
  en: { home: 'Home', about: 'About us', products: 'Products', contact: 'Contact us' },
  it: { home: 'Home', about: 'Chi siamo', products: 'Prodotti', contact: 'Contattaci' },
};

/** Header / footer / drawer labels (approved mockups: "Azienda"). NAV_LABELS above stays for page titles and SEO. */
export const MENU_LABELS = {
  en: { home: 'Home', about: 'Company', products: 'Products', contact: 'Contact' },
  it: { home: 'Home', about: 'Azienda', products: 'Prodotti', contact: 'Contatti' },
};

export function canonicalKey(slug) {
  const k = ALIASES[slug] || slug;
  return k === '' ? 'home' : k;
}

/** pageUrl('about', 'it') -> '/it/chi-siamo/'; unknown slugs are used verbatim. */
export function pageUrl(slug, lang) {
  if (!LANGS.includes(lang)) throw new Error(`unknown language "${lang}"`);
  const key = canonicalKey(slug);
  const s = SLUGS[key] ? SLUGS[key][lang] : slug;
  return s ? `/${lang}/${s}/` : `/${lang}/`;
}

export function otherLang(lang) {
  return lang === 'en' ? 'it' : 'en';
}

const SECTION = { products: { en: 'products', it: 'prodotti' }, services: { en: 'services', it: 'servizi' } };

/** productUrl({slug:'it-cc'}, 'it') -> '/it/prodotti/it-cc/'. Page built by Task 6. */
export function productUrl(product, lang) {
  if (!LANGS.includes(lang)) throw new Error(`unknown language "${lang}"`);
  return `/${lang}/${SECTION.products[lang]}/${product.slug}/`;
}

/** serviceUrl({slug:'x'}, 'it') -> '/it/servizi/x/'. */
export function serviceUrl(service, lang) {
  if (!LANGS.includes(lang)) throw new Error(`unknown language "${lang}"`);
  return `/${lang}/${SECTION.services[lang]}/${service.slug}/`;
}
