// Privacy notice and cookie policy (DRAFTS, to be validated by the owner / a privacy consultant; see docs/CHANGES.md).
// Source of truth: content/<lang>/legal.json (editable from the back office). Placeholders: [[mail]], [[garante]], {y} (year).
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../content');

function load(key) {
  const out = {};
  for (const lang of ['en', 'it']) {
    const d = JSON.parse(readFileSync(path.join(ROOT, lang, 'legal.json'), 'utf8'))[key];
    const tpl = d.updated;
    out[lang] = { ...d, updated: (y) => tpl.replace('{y}', y) };
  }
  return out;
}

export const PRIVACY = load('privacy');
export const COOKIES = load('cookies');
