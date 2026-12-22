// Custom pages, menu_label and the new content blocks (image, table, cta, quote).
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { loadContent } from '../src/lib/content.mjs';
import { buildPages } from '../src/lib/site-pages.mjs';
import { renderSitePage, renderNotFound } from '../src/lib/views.mjs';
import { renderBlock } from '../src/lib/render.mjs';
import { buildSitemaps } from '../src/lib/seo.mjs';
import { buildSearchIndex } from '../src/lib/search-index.mjs';

const FX = JSON.parse(readFileSync(new URL('./php/fixtures/custom-pages.json', import.meta.url), 'utf8'));
const IMG = 'AUTOMATIC-BULLION-BARS-PRODUCTION-SYSTEM-Mod-IT.jpg';

async function contents(extra = FX.pages) {
  const c = { en: await loadContent('en'), it: await loadContent('it') };
  for (const l of ['en', 'it']) c[l].pages.push(...(extra[l] ?? []));
  return c;
}
const page = (pages, lang, key) => pages.find((p) => p.lang === lang && p.key === key);

test('custom pages: one page per slug, only in the languages that have it, alternates follow', async () => {
  const c = await contents();
  const pages = buildPages(c);
  assert.equal(pages.length, 42 + 5);
  const q = page(pages, 'en', 'quality-certifications');
  assert.equal(q.type, 'page');
  assert.equal(q.url, '/en/quality-certifications/');
  assert.equal(q.file, 'en/quality-certifications/index.html');
  assert.deepEqual(q.alternates.map((a) => a.lang), ['en', 'it']);
  assert.ok(!page(pages, 'it', 'only-english'));
  assert.deepEqual(page(pages, 'en', 'only-english').alternates, [{ lang: 'en', url: '/en/only-english/' }]);
  assert.equal(page(pages, 'en', 'only-english').title, 'Custom SEO title');
  const sm = buildSitemaps(pages, new Date('2026-01-02T00:00:00Z'));
  assert.ok(sm['sitemap-en.xml'].includes('/en/only-english/'));
  assert.ok(!sm['sitemap-it.xml'].includes('only-english'));
  assert.ok(sm['sitemap-it.xml'].includes('/it/quality-certifications/'));
});

test('custom pages: invalid or reserved slugs are rejected', async () => {
  for (const slug of ['Bad Slug', 'a--b', 'prodotti', 'about-us', 'servizi']) {
    const c = await contents({ en: [{ slug, title: 'X' }] });
    assert.throws(() => buildPages(c), /slug/, slug);
  }
});

test('custom page: head, hreflang, breadcrumb, h1, language switch', async () => {
  const c = await contents();
  const pages = buildPages(c);
  const en = renderSitePage(page(pages, 'en', 'quality-certifications'), c);
  assert.match(en, /<title>Quality &amp; certifications \| ITALTHERM<\/title>/);
  assert.match(en, /hreflang="it" href="https:\/\/ital-therm\.it\/it\/quality-certifications\/"/);
  assert.match(en, /"@type":"BreadcrumbList"/);
  assert.equal([...en.matchAll(/<h1[ >]/g)].length, 1);
  assert.match(en, /<meta name="description" content="Our quality system/);
  const only = renderSitePage(page(pages, 'en', 'only-english'), c);
  assert.match(only, /<meta name="description" content="A custom SEO description written by the editor\.">/);
  assert.match(only, /href="\/it\/" hreflang="it"/, 'language switch of a one-language page goes to the other home');
  assert.ok(!/hreflang="it" href="https:\/\/ital-therm\.it\/it\/only/.test(only));
});

test('menu_label: custom page appears between Products and Contact in header, drawer and footer; no label, no entry', async () => {
  const c = await contents();
  const pages = buildPages(c);
  for (const [lang, label] of [['en', 'Quality'], ['it', 'Qualità']]) {
    const html = renderSitePage(page(pages, lang, 'home'), c);
    const order = [...html.matchAll(/data-n="([a-z-]+)"/g)].map((m) => m[1]);
    const want = lang === 'en' ? ['home', 'about', 'products', 'quality-certifications', 'only-english', 'contact'] : ['home', 'about', 'products', 'quality-certifications', 'contact'];
    assert.deepEqual(order.slice(0, want.length), want);
    assert.ok(html.includes(`>${label}</a>`));
    assert.ok(!html.includes('no-menu'));
    // footer link
    assert.ok(html.includes(`<a href="/${lang}/quality-certifications/"><svg`));
  }
  const cur = renderSitePage(page(pages, 'en', 'quality-certifications'), c);
  assert.match(cur, /href="\/en\/quality-certifications\/" data-n="quality-certifications" aria-current="page"/);
});

test('404 is not affected by custom pages', async () => {
  const base = { en: await loadContent('en'), it: await loadContent('it') };
  assert.equal(renderNotFound(await contents()), renderNotFound(base));
});

test('search index lists custom pages as type g', async () => {
  const c = await contents();
  const en = buildSearchIndex(c.en, 'en').items.filter((i) => i.u.includes('quality') || i.u.includes('only-english') || i.u.includes('no-menu'));
  assert.deepEqual(en.map((i) => i.t), ['g', 'g', 'g']);
  assert.ok(en[0].x.includes('Last paragraph'));
  assert.ok(!buildSearchIndex(c.it, 'it').items.some((i) => i.u.includes('only-english')));
});

test('blocks: image, table, cta, quote', () => {
  const img = renderBlock({ type: 'image', file: IMG, alt: 'A "b"', caption: 'Cap' });
  assert.match(img, /^<figure class="blk-img"><img [^>]*alt="A &quot;b&quot;"[^>]*><figcaption>Cap<\/figcaption><\/figure>$/);
  assert.equal(renderBlock({ type: 'image', file: 'nope.jpg', alt: 'x' }), '', 'image outside the manifest is skipped');
  assert.equal(renderBlock({ type: 'image', alt: 'x' }), '');
  const t = renderBlock({ type: 'table', caption: 'C', columns: ['A', 'B'], rows: [['1', '2<'], ['3']] });
  assert.match(t, /<caption>C<\/caption><thead><tr><th scope="col">A<\/th><th scope="col">B<\/th><\/tr><\/thead><tbody><tr><td>1<\/td><td>2&lt;<\/td><\/tr><tr><td>3<\/td><\/tr><\/tbody>/);
  assert.equal(renderBlock({ type: 'table', columns: [], rows: [] }), '');
  assert.match(renderBlock({ type: 'cta', text: 'T', label: 'Go', url: '/en/contact/' }), /<aside class="blk-cta"><p>T<\/p><a class="btn b1" href="\/en\/contact\/">Go/);
  assert.match(renderBlock({ type: 'cta', label: 'Go', url: 'https://example.com/?a=1&b=2' }), /href="https:\/\/example\.com\/\?a=1&amp;b=2"/);
  for (const url of ['javascript:alert(1)', 'http://example.com', '//evil.example', 'contact', '']) assert.equal(renderBlock({ type: 'cta', label: 'Go', url }), '', url);
  assert.equal(renderBlock({ type: 'cta', url: '/x/' }), '', 'cta needs a label');
  assert.equal(renderBlock({ type: 'quote', text: 'Q', cite: 'C' }), '<blockquote class="blk-q"><p>Q</p><footer>C</footer></blockquote>');
  assert.equal(renderBlock({ type: 'quote', text: 'Q' }), '<blockquote class="blk-q"><p>Q</p></blockquote>');
  assert.equal(renderBlock({ type: 'quote', text: ' ' }), '');
});

test('blocks: unknown types are ignored; h keeps h3 unless levels are enabled (custom pages)', () => {
  assert.equal(renderBlock({ type: 'video', src: 'x' }), '');
  assert.equal(renderBlock(null), '');
  assert.equal(renderBlock({ type: 'h', level: 5, text: 'H' }), '<h3>H</h3>');
  assert.equal(renderBlock({ type: 'h', level: 5, text: 'H' }, { levels: true }), '<h5 class="blk-h">H</h5>');
  assert.equal(renderBlock({ type: 'h', level: 3, text: 'H' }, { levels: true }), '<h3>H</h3>');
  assert.equal(renderBlock({ type: 'h', level: 9, text: 'H' }, { levels: true }), '<h3>H</h3>');
  assert.equal(renderBlock({ type: 'h', text: 'H' }, { levels: true }), '<h3>H</h3>');
});

test('new blocks also work in service pages', async () => {
  const c = await contents();
  c.en.services[0].blocks.push(...FX.service_blocks.en);
  const pages = buildPages(c);
  const html = renderSitePage(pages.find((p) => p.lang === 'en' && p.type === 'service'), c);
  assert.match(html, /<blockquote class="blk-q"><p>Service quote<\/p><footer>Customer<\/footer>/);
  assert.match(html, /<aside class="blk-cta">/);
  assert.ok(!html.includes('mystery'));
});
