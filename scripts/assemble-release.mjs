// Assembles release/ = static site (dist) + back office (_app, admin, hit.php, defaults) ready to upload.
import { cpSync, rmSync, mkdirSync, writeFileSync, copyFileSync, existsSync, readdirSync, statSync } from 'node:fs';
import { randomBytes } from 'node:crypto';
import { join } from 'node:path';

const R = 'release';
const skip = (src) => !/(^|\/)(\.DS_Store|Thumbs\.db|config\.php|install-code\.txt|[^/]*\.(bak|sqlite))$/.test(src);

rmSync(R, { recursive: true, force: true });
cpSync('dist', R, { recursive: true, filter: skip });
cpSync('server/app', join(R, '_app'), { recursive: true, filter: skip });
cpSync('server/admin', join(R, 'admin'), { recursive: true, filter: skip });
copyFileSync('server/hit.php', join(R, 'hit.php'));

// Default content used by the install wizard to fill the database (no raw scrape, no audit notes).
const dc = join(R, '_app/defaults/content');
mkdirSync(dc, { recursive: true });
for (const f of readdirSync('content')) {
  if (f === 'original' || f === 'corrections.json') continue;
  cpSync(join('content', f), join(dc, f), { recursive: true });
}

// Uploads can never be executed as scripts, whatever their name.
writeFileSync(join(R, 'assets/.htaccess'), '<FilesMatch "\\.(php[0-9]?|phtml|phar)$">\n  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n</FilesMatch>\n');

// One-time install code (the wizard asks for it; it is deleted when the installation completes).
writeFileSync(join(R, '_app/install-code.txt'), randomBytes(6).toString('hex') + '\n');

cpSync('docs/release-readme.txt', join(R, 'LEGGIMI-CARICAMENTO.txt'));
if (existsSync('docs/BACKOFFICE.md')) copyFileSync('docs/BACKOFFICE.md', join(R, 'GUIDA-BACKOFFICE.md'));

let n = 0;
(function walk(d) { for (const f of readdirSync(d)) { const p = join(d, f); statSync(p).isDirectory() ? walk(p) : n++; } })(R);
console.log(`release/ pronta: ${n} file`);
