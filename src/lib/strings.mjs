// Interface strings for page chrome (buttons, labels, filter chips). Source of truth: content/<lang>/strings.json
// (editable from the back office). `{n}` placeholders are turned back into the functions the views expect.
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../content');
const fill = (tpl) => (n) => tpl.replace('{n}', n);

function load(lang) {
  const t = JSON.parse(readFileSync(path.join(ROOT, lang, 'strings.json'), 'utf8'));
  const one = fill(t.cat.found_one);
  const many = fill(t.cat.found_many);
  t.cat.found = (n) => (n === 1 ? one(n) : many(n));
  delete t.cat.found_one;
  delete t.cat.found_many;
  t.allSystems = fill(t.allSystems);
  t.imageN = fill(t.imageN);
  return t;
}

export const T = { en: load('en'), it: load('it') };
