// Static build: renders every page for both languages into dist/ and copies assets/.
import { rm, mkdir, writeFile, cp, copyFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadContent } from './src/lib/content.mjs';
import { buildPages } from './src/lib/site-pages.mjs';
import { renderSitePage, renderNotFound } from './src/lib/views.mjs';
import { buildSitemaps, robotsTxt, SITE_URL, THEME_COLOR } from './src/lib/seo.mjs';
import { buildRedirects, buildHtaccess } from './src/lib/redirects.mjs';
import { esc } from './src/lib/html.mjs';
import { buildSearchIndex } from './src/lib/search-index.mjs';

const ROOT = path.dirname(fileURLToPath(import.meta.url));
const DIST = path.join(ROOT, 'dist');

/** Fallback for `/` when the server's own 301 to /en/ is not active (static hosts, file://): opens the English site at once, no language choice. */
export function rootPage() {
  return `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ITALTHERM</title>
<meta http-equiv="refresh" content="0; url=en/">
<script>location.replace("en/")</script>
<meta name="theme-color" content="${THEME_COLOR}">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/assets/img/icon-192.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/assets/img/apple-touch-icon.png">
<link rel="canonical" href="${SITE_URL}/en/">
<link rel="alternate" hreflang="en" href="${SITE_URL}/en/">
<link rel="alternate" hreflang="it" href="${SITE_URL}/it/">
<link rel="alternate" hreflang="x-default" href="${SITE_URL}/en/">
</head>
<body>
<h1><a href="en/" hreflang="en">ITALTHERM</a></h1>
</body>
</html>
`;
}

/** `outDir` defaults to dist/ (tests build into a temp dir). `options.patch(contents)` may edit the loaded content first (tests only). */
export async function build(outDir = DIST, options = {}) {
  const contents = { en: await loadContent('en'), it: await loadContent('it') };
  options.patch?.(contents);
  const pages = buildPages(contents);
  await rm(outDir, { recursive: true, force: true });
  await mkdir(outDir, { recursive: true });
  for (const page of pages) {
    const file = path.join(outDir, page.file);
    await mkdir(path.dirname(file), { recursive: true });
    await writeFile(file, renderSitePage(page, contents));
  }
  await writeFile(path.join(outDir, 'index.html'), rootPage());
  await writeFile(path.join(outDir, '404.html'), renderNotFound(contents));
  for (const [name, xml] of Object.entries(buildSitemaps(pages))) await writeFile(path.join(outDir, name), xml);
  await writeFile(path.join(outDir, 'robots.txt'), robotsTxt());
  await writeFile(path.join(outDir, '.htaccess'), buildHtaccess(buildRedirects(contents)));
  // assets/img/src (the 3 MB originals) stays in the repo only; dist ships the optimized assets/img/opt.
  const SRC_IMG = path.join(ROOT, 'assets/img/src');
  await cp(path.join(ROOT, 'assets'), path.join(outDir, 'assets'), { recursive: true, filter: (f) => f !== SRC_IMG });
  for (const l of ['en', 'it']) await writeFile(path.join(outDir, `assets/search-${l}.json`), JSON.stringify(buildSearchIndex(contents[l], l)));
  await copyFile(path.join(ROOT, 'assets/img/favicon.ico'), path.join(outDir, 'favicon.ico'));
  for (const f of ['contact.php', 'contact-lib.php']) await copyFile(path.join(ROOT, 'server', f), path.join(outDir, f));
  return pages;
}

if (import.meta.url === `file://${process.argv[1]}`) {
  const pages = await build();
  console.log(`built ${pages.length} pages -> dist/`);
}
