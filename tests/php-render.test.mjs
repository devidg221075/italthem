// The PHP port of the renderer (server/app/Render) must reproduce the Node build byte for byte.
import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { build } from '../build.mjs';

const ROOT = new URL('..', import.meta.url).pathname;
const hasPhp = spawnSync('php', ['-v'], { encoding: 'utf8' }).status === 0;

test('PHP templates are in sync with the Node ones', () => {
  const same = (a, b) => readFileSync(path.join(ROOT, a), 'utf8') === readFileSync(path.join(ROOT, b), 'utf8');
  assert.ok(same('templates/head.html', 'server/app/templates/head.html'), 'copy templates/head.html to server/app/templates/head.html');
  assert.ok(same('server/.htaccess.tpl', 'server/app/templates/htaccess.tpl'), 'copy server/.htaccess.tpl to server/app/templates/htaccess.tpl');
});

test('php -l on every renderer file', { skip: !hasPhp && 'php is not installed' }, () => {
  for (const f of ['bootstrap', 'load-from-files', 'Html', 'Routes', 'Assets', 'Icons', 'Images', 'Strings', 'Seo', 'SitePages', 'SearchIndex', 'Redirects', 'Context', 'Layout', 'Views', 'Site']) {
    const r = spawnSync('php', ['-l', `server/app/Render/${f}.php`], { cwd: ROOT, encoding: 'utf8' });
    assert.equal(r.status, 0, r.stdout + r.stderr);
  }
});

test('PHP renderer output equals the Node build (golden test, 0 differences)', { skip: !hasPhp && 'php is not installed' }, async () => {
  const dir = mkdtempSync(path.join(tmpdir(), 'italtherm-php-'));
  const out = path.join(dir, 'dist');
  try {
    await build(out);
    const r = spawnSync('php', ['-d', 'error_reporting=-1', '-d', 'display_errors=1', 'tests/php/golden.php', out], { cwd: ROOT, encoding: 'utf8' });
    assert.equal(r.status, 0, `${r.stdout}\n${r.stderr}`);
    assert.match(r.stdout, / 0 differences/);
    assert.equal(r.stderr, '');
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
});

test('PHP renderer equals the Node build with custom pages and every new block (fixture golden)', { skip: !hasPhp && 'php is not installed' }, async () => {
  const fx = JSON.parse(readFileSync(path.join(ROOT, 'tests/php/fixtures/custom-pages.json'), 'utf8'));
  const dir = mkdtempSync(path.join(tmpdir(), 'italtherm-php-fx-'));
  const out = path.join(dir, 'dist');
  try {
    await build(out, {
      patch(c) {
        for (const l of ['en', 'it']) {
          c[l].pages.push(...(fx.pages[l] ?? []));
          c[l].services[0].blocks.push(...(fx.service_blocks[l] ?? []));
        }
      },
    });
    const r = spawnSync('php', ['-d', 'error_reporting=-1', '-d', 'display_errors=1', 'tests/php/golden.php', out, '--extra=tests/php/fixtures/custom-pages.json'], { cwd: ROOT, encoding: 'utf8' });
    assert.equal(r.status, 0, `${r.stdout}\n${r.stderr}`);
    assert.match(r.stdout, /56 files compared.* 0 differences/);
    assert.equal(r.stderr, '');
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
});
