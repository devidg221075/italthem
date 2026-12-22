// Editorial selections (home hero, mega menu, catalogue order, photo picks). Source of truth: content/featured.json
// (editable from the back office). `image` is the index in product.images; a slide can also name a source file directly with `file`.
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const F = JSON.parse(readFileSync(path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../content/featured.json'), 'utf8'));

export const { HERO_SLIDES, MENU_PRODUCTS, MENU_LIST, SERVICE_PHOTOS, ABOUT_HERO, ABOUT_TEAM, ABOUT_PHOTOS, CATALOGUE_ORDER, FAMILIES } = F;

/** Catalogue family: the three real product groups, with continuous casting (IT.CC) shown as its own family as in the approved mockups. */
export const familyOf = (p) => (p.code === 'IT.CC' ? 'cc' : p.group);
