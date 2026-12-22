import test from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';

const ROOT = new URL('..', import.meta.url).pathname;

function run(calls, extra = {}) {
  const r = spawnSync('php', ['tests/php/driver.php'], { cwd: ROOT, input: JSON.stringify({ calls, ...extra }), encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr || r.stdout);
  return JSON.parse(r.stdout);
}
const valid = () => ({
  company: 'ACME S.r.l.',
  first_name: 'Mario', last_name: 'Rossi', email: 'mario@example.com', email_confirm: 'Mario@Example.com',
  message: 'Vorrei un preventivo per un forno.', consent: '1', website: '', lang: 'en', product: '',
});
const qp = (b) => Buffer.from(b.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/g, (_, h) => String.fromCharCode(parseInt(h, 16))), 'latin1').toString('utf8');
// The emails are multipart: `body` is the text version, `html` the HTML one.
const part = (raw, type) => { const m = raw.match(new RegExp(`Content-Type: ${type}; charset=UTF-8\\r\\nContent-Transfer-Encoding: quoted-printable\\r\\n\\r\\n([\\s\\S]*?)\\r\\n--=_`)); assert.ok(m, type); return qp(m[1]); };
const one = (post, server, extra) => { const o = run([{ post, server }], extra); return { r: o.results[0], mails: o.mails.map((m) => ({ ...m, raw: m.body, body: part(m.body, 'text/plain'), html: part(m.body, 'text/html') })) }; };

test('php -l on both PHP files', () => {
  for (const f of ['server/contact-lib.php', 'server/contact.php']) {
    const r = spawnSync('php', ['-l', f], { cwd: ROOT, encoding: 'utf8' });
    assert.equal(r.status, 0, r.stdout + r.stderr);
  }
});

test('valid input: mailer called once, fixed recipient, Reply-To visitor', () => {
  const { r, mails } = one(valid());
  assert.deepEqual([r.status, r.ok], [200, true]);
  assert.equal(mails.length, 1);
  assert.equal(mails[0].to, 'info@ital-therm.it');
  const h = mails[0].headers.join('\n');
  assert.match(h, /^From: .*info@ital-therm\.it/m);
  assert.match(h, /^Reply-To: mario@example\.com$/m);
  assert.match(h, /^Content-Type: multipart\/alternative; boundary="=_alt_[0-9a-f]+"$/m);
  assert.equal(mails[0].subject, '[ItalTherm] Richiesta da Mario Rossi');
  assert.match(mails[0].body, /Vorrei un preventivo/);
  assert.match(mails[0].body, /203\.0\.113\.7/);
  assert.match(mails[0].body, /TestAgent\/1\.0/);
});

test('empty required fields report the offending field', () => {
  for (const f of ['first_name', 'last_name', 'email', 'message']) {
    const p = { ...valid(), [f]: '   ' };
    if (f === 'email') p.email_confirm = '';
    const { r, mails } = one(p);
    assert.equal(r.ok, false, f);
    assert.equal(r.status, 422, f);
    assert.equal(r.field, f);
    assert.ok(r.error);
    assert.equal(mails.length, 0);
  }
});

test('missing consent, mismatched or invalid emails are rejected', () => {
  let { r, mails } = one({ ...valid(), consent: '' });
  assert.deepEqual([r.ok, r.field, mails.length], [false, 'consent', 0]);
  ({ r, mails } = one({ ...valid(), email_confirm: 'other@example.com' }));
  assert.deepEqual([r.ok, r.field, mails.length], [false, 'email_confirm', 0]);
  ({ r, mails } = one({ ...valid(), email: 'not-an-email', email_confirm: 'not-an-email' }));
  assert.deepEqual([r.ok, r.field, mails.length], [false, 'email', 0]);
});

test('honeypot filled: pretends success and sends nothing', () => {
  const { r, mails } = one({ ...valid(), website: 'http://spam.example' });
  assert.deepEqual([r.status, r.ok], [200, true]);
  assert.equal(mails.length, 0);
});

test('CR/LF in name or email is rejected (header injection)', () => {
  for (const [f, v] of [['first_name', 'Mario\r\nBcc: x@evil.test'], ['last_name', 'Rossi\nBcc: x@evil.test'], ['email', 'a@example.com\r\nBcc: x@evil.test']]) {
    const p = { ...valid(), [f]: v };
    if (f === 'email') p.email_confirm = v;
    const { r, mails } = one(p);
    assert.equal(r.ok, false, f);
    assert.equal(r.field, f);
    assert.equal(mails.length, 0, f);
  }
});

test('message length limits', () => {
  let { r, mails } = one({ ...valid(), message: 'short' });
  assert.deepEqual([r.ok, r.field, mails.length], [false, 'message', 0]);
  ({ r, mails } = one({ ...valid(), message: 'x'.repeat(5001) }));
  assert.deepEqual([r.ok, r.field, mails.length], [false, 'message', 0]);
  ({ r } = one({ ...valid(), message: 'x'.repeat(5000) }));
  assert.equal(r.ok, true);
  ({ r } = one({ ...valid(), first_name: 'x'.repeat(81) }));
  assert.equal(r.field, 'first_name');
});

test('non-POST is rejected with 405; array values do not crash', () => {
  const { r, mails } = one(valid(), { REQUEST_METHOD: 'GET' });
  assert.deepEqual([r.status, r.ok, mails.length], [405, false, 0]);
  const o = one({ ...valid(), first_name: ['a'] });
  assert.deepEqual([o.r.ok, o.r.field], [false, 'first_name']);
});

test('4th accepted submission within an hour from the same IP gets 429; later hour is fine', () => {
  const t = 1800000000;
  const o = run([0, 1, 2, 3].map((i) => ({ post: valid(), now: t + i * 60 })).concat([{ post: valid(), now: t + 4000 }]));
  assert.deepEqual(o.results.map((x) => x.status), [200, 200, 200, 429, 200]);
  assert.equal(o.mails.length, 4);
  // other IP is unaffected
  const p = run([0, 1, 2].map(() => ({ post: valid() })).concat([{ post: valid(), server: { REMOTE_ADDR: '198.51.100.9' } }]));
  assert.equal(p.results[3].status, 200);
});

test('rejected submissions do not consume the rate limit', () => {
  const bad = { post: { ...valid(), consent: '' } };
  const o = run([bad, bad, bad, bad, { post: valid() }]);
  assert.equal(o.results[4].status, 200);
});

test('unknown product is ignored, known product appears in the subject', () => {
  let { mails } = one({ ...valid(), product: 'it-evil\r\nBcc: x@y.z' });
  assert.equal(mails[0].subject, '[ItalTherm] Richiesta da Mario Rossi');
  assert.ok(!mails[0].body.includes('evil'));
  ({ mails } = one({ ...valid(), product: 'it-cc' }));
  assert.match(mails[0].subject, /=\?UTF-8\?B\?/); // non-ASCII dash is MIME-encoded
  assert.match(mails[0].body, /IT\.CC/);
});

test('recipient cannot be overridden by the request', () => {
  const { mails } = one({ ...valid(), to: 'x@evil.test', email_to: 'y@evil.test', recipient: 'z@evil.test' });
  assert.equal(mails.length, 1);
  assert.equal(mails[0].to, 'info@ital-therm.it');
  assert.ok(!mails[0].headers.join('\n').includes('evil'));
  assert.ok(!mails[0].body.includes('evil'));
});

test('error text follows the visitor language and does not leak internals', () => {
  const { r } = one({ ...valid(), lang: 'it', consent: '' });
  assert.match(r.error, /consenso|privacy/i);
  const en = one({ ...valid(), consent: '' }).r;
  assert.notEqual(en.error, r.error);
  const bad = one({ ...valid(), lang: 'xx', consent: '' }).r;
  assert.equal(bad.error, en.error);
});

test('mailer failure returns a generic 500 and does not consume quota', () => {
  const o = run([{ post: valid() }, { post: valid() }, { post: valid() }, { post: valid() }], { mailerOk: false });
  assert.deepEqual(o.results.map((x) => x.status), [500, 500, 500, 500]);
  assert.ok(!/mail\(|sendmail|\/tmp|stack/i.test(o.results[0].error));
});

test('control characters are stripped from the message body', () => {
  const { mails } = one({ ...valid(), message: 'Hello\u0000 there\u0007, request.\r\nSecond line' });
  assert.ok(!/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/.test(mails[0].body));
  assert.match(mails[0].body, /Second line/);
});

test('company: optional on both forms (one line, at most 120 characters when given), appears in the body', () => {
  let { r, mails } = one({ ...valid(), lang: 'it', company: '  ' });
  assert.deepEqual([r.status, r.ok, mails.length], [200, true, 1]);
  assert.match(mails[0].body, /Azienda: -/);
  ({ r, mails } = one({ ...valid(), lang: 'it', company: 'x'.repeat(121) }));
  assert.deepEqual([r.ok, r.field, mails.length], [false, 'company', 0]);
  assert.match(r.error, /azienda/i);
  ({ r, mails } = one({ ...valid(), company: '' }));
  assert.equal(r.ok, true);
  assert.match(mails[0].body, /Azienda: -/);
  ({ r, mails } = one({ ...valid(), lang: 'it' }));
  assert.equal(r.ok, true);
  assert.match(mails[0].body, /Azienda: ACME S\.r\.l\./);
  ({ r } = one({ ...valid(), company: 'Evil\r\nBcc: x@y.z' }));
  assert.equal(r.field, 'company');
});

test('body is quoted-printable: a 3000-char single line stays under 998 octets per line', () => {
  const { mails } = one({ ...valid(), message: 'a'.repeat(3000) + ' è' });
  for (const line of mails[0].raw.split(/\r?\n/)) assert.ok(line.length <= 998, `line of ${line.length}`);
  assert.ok(mails[0].raw.includes('=C3=A8'));
  assert.ok(mails[0].body.endsWith('aaa è\n'.replace('\n', '\r\n')));
});

test('IPv6 clients share one rate-limit bucket per /64', () => {
  const ip = (n) => ({ REMOTE_ADDR: `2001:db8:1:2::${n}` });
  const o = run([1, 2, 3, 4].map((n) => ({ post: valid(), server: ip(n) })).concat([{ post: valid(), server: { REMOTE_ADDR: '2001:db8:1:3::1' } }]));
  assert.deepEqual(o.results.map((x) => x.status), [200, 200, 200, 429, 200]);
});

test('IPv4-mapped IPv6 addresses (::ffff:a.b.c.d) share the bucket of the plain IPv4 address', () => {
  const addr = (a) => ({ REMOTE_ADDR: a });
  const o = run(['203.0.113.7', '::ffff:203.0.113.7', '203.0.113.7', '::ffff:cb00:7107', '::ffff:203.0.113.8'].map((a) => ({ post: valid(), server: addr(a) })));
  assert.deepEqual(o.results.map((x) => x.status), [200, 200, 200, 429, 200]);
});

test('rate records older than one hour are pruned (injected clock); failed sends leave no record', () => {
  const t = 1800000000;
  const o = run([{ post: valid(), now: t }, { post: valid(), now: t + 3601, server: { REMOTE_ADDR: '198.51.100.1' } }], { listRecords: true });
  assert.equal(o.records.length, 1, 'first IP record pruned by the second call');
  const f = run([{ post: valid(), now: t }], { mailerOk: false, listRecords: true });
  assert.equal(f.records.length, 0);
});

test('default rate dir is per site and overridable', () => {
  const r = spawnSync('php', ['-r', "require 'server/contact-lib.php'; echo contact_rate_dir();"], { cwd: ROOT, encoding: 'utf8' });
  assert.match(r.stdout, /italtherm-contact-[0-9a-f]{12}$/);
  const e = spawnSync('php', ['-r', "require 'server/contact-lib.php'; echo contact_rate_dir();"], { cwd: ROOT, encoding: 'utf8', env: { ...process.env, ITALTHERM_RATE_DIR: '/x/y' } });
  assert.equal(e.stdout, '/x/y');
});

test('contact_send_mail() really calls PHP mail(): headers reach sendmail intact (regression: array headers fail on PHP 7.2+/8)', async () => {
  const { mkdtempSync, writeFileSync, readFileSync, chmodSync, readdirSync } = await import('node:fs');
  const { tmpdir } = await import('node:os');
  const path = await import('node:path');
  const dir = mkdtempSync(path.join(tmpdir(), 'italtherm-mail-'));
  const out = path.join(dir, 'mail.eml');
  const sm = path.join(dir, 'sendmail.sh');
  writeFileSync(sm, `#!/bin/sh\ncat > "${out}"\n`);
  chmodSync(sm, 0o755);
  const code = `<?php require 'server/contact-lib.php'; $ok = contact_send_mail('info@ital-therm.it', 'Subject test', "Body line\\r\\n", ['From: info@ital-therm.it', 'Reply-To: visitor@example.com', 'MIME-Version: 1.0']); echo $ok ? 'SENT' : 'FAILED';`;
  const r = spawnSync('php', ['-d', `sendmail_path=${sm} -t`, '-r', code.replace(/^<\?php /, '')], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(r.stdout.trim(), 'SENT', r.stdout + r.stderr);
  assert.ok(readdirSync(dir).includes('mail.eml'));
  const eml = readFileSync(out, 'utf8');
  assert.match(eml, /^To: info@ital-therm\.it/m);
  assert.match(eml, /^Reply-To: visitor@example\.com/m);
  assert.match(eml, /^Subject: Subject test/m);
});

test('notification is in Italian and carries service, page of the form and visitor language; unknown values are dropped', () => {
  let { mails } = one({ ...valid(), product: 'it-cc', service: 'italtherm-annealing-furnaces', page: '/en/products/it-cc/' });
  assert.match(mails[0].body, /Prodotto: IT\.CC\r?\n/);
  assert.match(mails[0].body, /Servizio: Forni di ricottura ItalTherm\r?\n/);
  assert.match(mails[0].body, /Pagina del modulo: \/en\/products\/it-cc\/\r?\n/);
  assert.match(mails[0].body, /Lingua del cliente: inglese/);
  assert.match(mails[0].body, /Data: 15\/01\/2027 09:00 \(ora italiana\)/);
  for (const page of ['//evil.test/', '/it/../admin/', 'https://evil.test/', '/it/x/\r\nBcc: x@y.z', ['/it/contatti/']]) {
    ({ mails } = one({ ...valid(), service: 'evil', page }));
    assert.match(mails[0].body, /Pagina del modulo: -\r?\n/);
    assert.match(mails[0].body, /Servizio: -\r?\n/);
    assert.ok(!mails[0].body.includes('evil'));
  }
});

const php = (code) => {
  const r = spawnSync('php', ['-r', `require 'server/contact-lib.php'; ${code}`], { cwd: ROOT, encoding: 'utf8' });
  assert.equal(r.status, 0, r.stderr || r.stdout);
  return JSON.parse(r.stdout);
};

test('without JavaScript the visitor returns to the page of the form, never to another site', () => {
  assert.deepEqual(php(`echo json_encode([contact_redirect_url('it', true), contact_redirect_url('it', true, contact_page(['page' => '/it/prodotti/it-cc/'])), contact_redirect_url('en', false, contact_page(['page' => '//evil.test/']))]);`),
    ['/it/contatti/?sent=1#st-ok', '/it/prodotti/it-cc/?sent=1#st-ok', '/en/contact/?error=1#st-err']);
});

test('confirmation to the visitor: own language, no typed text, at most three per address per hour', () => {
  const o = php(`$d = sys_get_temp_dir() . '/itc-ack-' . bin2hex(random_bytes(5)); mkdir($d); file_put_contents("$d/.salt", 'x'); $m = [];
    $mail = function ($to, $s, $b, $h) use (&$m) { $m[] = [$to, mb_decode_mimeheader($s), quoted_printable_decode(preg_replace('/=\r\n/', '', $b)), implode("\n", $h)]; return true; };
    $p = ['email' => 'mario@example.com', 'first_name' => 'SPAMNAME', 'message' => 'SPAMTEXT', 'lang' => 'it', 'product' => 'it-cc'];
    $r = [contact_ack($p, $mail, $d, 1800000000), contact_ack(['email' => 'MARIO@example.com'] + $p, $mail, $d, 1800000100), contact_ack($p, $mail, $d, 1800000200), contact_ack($p, $mail, $d, 1800000300), contact_ack($p, $mail, $d, 1800003700), contact_ack(['lang' => 'en', 'email' => 'x@example.com', 'service' => 'italtherm-annealing-furnaces'], $mail, $d, 1800000000), contact_ack(['email' => "a@b.it\r\nBcc: x@y.z"], $mail, $d, 1800000000)];
    array_map('unlink', glob("$d/{*,.salt}", GLOB_BRACE)); rmdir($d); echo json_encode([$r, $m]);`);
  assert.deepEqual(o[0], [true, true, true, false, true, true, false]);
  const [to, subject, body, headers] = o[1][0];
  assert.equal(to, 'mario@example.com');
  assert.match(subject, /Abbiamo ricevuto la tua richiesta/);
  assert.match(body, /dal nostro sito per: IT\.CC\./);
  assert.ok(!/SPAM/.test(body + subject + headers));
  assert.match(headers, /Auto-Submitted: auto-replied/);
  assert.match(o[1][4][2], /from our website about: ItalTherm Annealing Furnaces\./);
});

test('hidden copy: a separate message, never named in the first one; privacy acceptance written in both emails', () => {
  const run = (bcc, fail) => php(`$GLOBALS['contact_overrides'] = ['to' => 'info@ital-therm.it', 'bcc' => '${bcc}']; $d = sys_get_temp_dir() . '/itc-bcc-' . bin2hex(random_bytes(5)); $m = [];
    $mail = function ($to, $s, $b, $h) use (&$m) { $m[] = [$to, quoted_printable_decode($b), implode("\n", $h)]; return $to !== '${fail}'; };
    $p = ['first_name' => 'Mario', 'last_name' => 'Rossi', 'email' => 'm@example.com', 'email_confirm' => 'm@example.com', 'message' => 'Buongiorno, una richiesta.', 'consent' => '1', 'lang' => 'it'];
    $r = handle_contact($p, ['REQUEST_METHOD' => 'POST', 'REMOTE_ADDR' => '203.0.113.9'], $mail, $d, 1800000000); contact_ack($p, $mail, $d, 1800000000);
    array_map('unlink', glob("$d/{*,.salt}", GLOB_BRACE)); rmdir($d); echo json_encode([$r['ok'], $m]);`);
  let [ok, m] = run('copia@example.net', '');
  assert.ok(ok);
  assert.deepEqual(m.map((x) => x[0]), ['info@ital-therm.it', 'copia@example.net', 'm@example.com']);
  assert.ok(!m[0].join().includes('copia@example.net') && !m[2].join().includes('copia@example.net'));
  assert.match(m[0][1], /Privacy: informativa accettata dal cliente il 15\/01\/2027 09:00/);
  assert.match(m[2][1], /hai accettato la nostra informativa privacy/);
  [ok] = run('copia@example.net', 'info@ital-therm.it');
  assert.ok(ok, 'the copy alone is enough');
  [ok, m] = run('INFO@ital-therm.it', '');
  assert.equal(m.length, 2, 'same address: no duplicate');
});

test('HTML version: typed text is escaped, logo inside the message, nothing loaded from the web', () => {
  const { mails } = one({ ...valid(), first_name: '<img src=x onerror=alert(1)>', company: 'A & B "S.r.l."', phone: '+39 0575 12.34.56', message: 'Riga uno <script>x</script>\nRiga due', product: 'it-cc' });
  const { html, raw } = mails[0];
  assert.ok(!/<script|<img src=x/.test(html));
  assert.match(html, /&lt;img src=x onerror=alert\(1\)&gt; Rossi chiede informazioni su IT\.CC/);
  assert.match(html, /A &amp; B &quot;S\.r\.l\.&quot;/);
  assert.match(html, /&lt;script&gt;x&lt;\/script&gt;<br>\s+Riga due/);
  assert.match(html, /href="tel:\+390575123456"/);
  assert.match(html, /href="mailto:mario@example\.com\?subject=Your%20request/);
  assert.deepEqual([...html.matchAll(/\ssrc="([^"]+)"/g)].map((m) => m[1]), ['cid:logo@italtherm']);
  assert.ok(!/url\(|@import|<link/.test(html));
  assert.match(raw, /Content-ID: <logo@italtherm>/);
  const png = Buffer.from(raw.match(/filename="italtherm\.png"\r\n\r\n([\s\S]+?)--=_/)[1], 'base64');
  assert.equal(png.subarray(1, 4).toString(), 'PNG');
  assert.ok(png.length < 12000);
});

test('HTML links to the site use the published address only, never the Host header, and only pages that exist', () => {
  const o = php(`$_SERVER['HTTP_HOST'] = 'evil.test'; $r = sys_get_temp_dir() . '/itc-root-' . bin2hex(random_bytes(5)); mkdir("$r/it/prodotti/it-cc", 0777, true); touch("$r/it/prodotti/it-cc/index.html");
    $p = ['lang' => 'it', 'product' => 'it-cc', 'first_name' => 'SPAMNAME', 'message' => 'SPAMTEXT', 'company' => 'SPAMCO']; $h = [contact_ack_html($p, 'it')];
    $GLOBALS['contact_overrides'] = ['origin' => 'https://sito.example', 'root' => $r, 'names' => ['it-cc' => ['it' => 'FORNO È DI PROVA']]]; $h[] = contact_ack_html($p, 'it');
    $GLOBALS['contact_overrides']['origin'] = 'javascript:alert(1)'; $h[] = contact_ack_html($p, 'it');
    unlink("$r/it/prodotti/it-cc/index.html"); rmdir("$r/it/prodotti/it-cc"); rmdir("$r/it/prodotti"); rmdir("$r/it"); rmdir($r); echo json_encode($h);`);
  const web = (h) => [...h.matchAll(/href="(?!tel:|mailto:|https:\/\/wa\.me)([^"]+)"/g)].map((m) => m[1]);
  assert.deepEqual(o.map(web), [[], ['https://sito.example/it/prodotti/it-cc/'], []]);
  assert.match(o[1], /Forno è di prova/);
  assert.ok(!/SPAM|evil/.test(o.join('')));
});
