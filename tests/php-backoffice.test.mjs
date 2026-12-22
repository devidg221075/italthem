// Back office: every PHP file lints, and content -> database -> bundle is lossless (SQLite in memory).
import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { readdirSync, statSync } from 'node:fs';
import path from 'node:path';

const ROOT = new URL('..', import.meta.url).pathname;
const hasPhp = spawnSync('php', ['-v'], { encoding: 'utf8' }).status === 0;
const skip = !hasPhp && 'php is not installed';
const walk = (d) => readdirSync(d).flatMap((f) => { const p = path.join(d, f); return statSync(p).isDirectory() ? walk(p) : [p]; });

test('php -l on admin, app and public endpoints', { skip }, () => {
  const files = [...walk(path.join(ROOT, 'server')).filter((f) => f.endsWith('.php'))];
  for (const f of files) {
    const r = spawnSync('php', ['-l', f], { encoding: 'utf8' });
    assert.equal(r.status, 0, f + '\n' + r.stdout + r.stderr);
  }
});

test('import content/ into the database and export it back: identical', { skip: skip || (spawnSync('php', ['-r', 'exit(extension_loaded("pdo_sqlite")?0:1);']).status !== 0 && 'pdo_sqlite missing') }, () => {
  const r = spawnSync('php', ['tests/php/roundtrip.php'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(r.status, 0, r.stdout + r.stderr);
  assert.match(r.stdout, /OK roundtrip identical/);
});

test('statistics: anonymous totals, visits only with consent, privacy texts in step', { skip: skip || (spawnSync('php', ['-r', 'exit(extension_loaded("pdo_sqlite")?0:1);']).status !== 0 && 'pdo_sqlite missing') }, () => {
  const r = spawnSync('php', ['tests/php/stats.php'], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(r.status, 0, r.stdout + r.stderr);
  assert.match(r.stdout, /OK statistics/);
});
