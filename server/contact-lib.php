<?php
// Contact form logic for ital-therm.it. No framework, no database. Included by contact.php and the tests.
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

const CONTACT_TO = 'info@ital-therm.it';          // default recipient; never read from the request
const CONTACT_FROM = 'info@ital-therm.it';

/** Recipient / sender: the back office (Impostazioni) can override them, e.g. for a test site. Never from the request. */
function contact_to(): string
{
    return $GLOBALS['contact_overrides']['to'] ?? CONTACT_TO;
}

function contact_from(): string
{
    return $GLOBALS['contact_overrides']['from'] ?? CONTACT_FROM;
}
const CONTACT_RATE_MAX = 3;                       // accepted submissions per IP ...
const CONTACT_RATE_WINDOW = 3600;                 // ... per hour
const CONTACT_PRODUCTS = [
    'it-kb' => 'IT.KB', 'it-cc' => 'IT.CC', 'it-af' => 'IT.AF', 'it-bf' => 'IT.BF', 'it-cwa' => 'IT.CWA', 'it-gt' => 'IT.GT',
    'it-gms' => 'IT.GMS', 'it-gmb' => 'IT.GMB', 'it-mt' => 'IT.MT', 'it-sm' => 'IT.SM', 'it-fm' => 'IT.FM',
];
const CONTACT_SERVICES = [
    'gear-driven-tilting-metal-melting-furnace' => ['it' => 'Forno ribaltabile per fusione metalli a ingranaggi', 'en' => 'Gear-Driven Tilting Metal Melting Furnace'],
    'italtherm-annealing-furnaces' => ['it' => 'Forni di ricottura ItalTherm', 'en' => 'ItalTherm Annealing Furnaces'],
    'italtherm-continuous-wire-annealing-furnace' => ['it' => 'Forno continuo di ricottura filo ItalTherm', 'en' => 'ItalTherm Continuous Wire Annealing Furnace'],
    'italtherm-mesh-belt-heat-treatment-furnace' => ['it' => 'Forno per trattamento termico a nastro a rete ItalTherm', 'en' => 'ItalTherm Mesh Belt Heat Treatment Furnace'],
];
// Confirmation sent to the visitor. It never repeats what was typed in the form: the address is not verified, so the form must not be usable to send text to third parties.
const CONTACT_ACK = [
    'en' => [
        'subject' => 'We have received your request – ItalTherm',
        'body' => "Hello,\n\nwe have received the request you sent from our website%s. We will answer as soon as possible.\n\n"
            . "If you did not send this request, you can ignore this message.\n\n"
            . "ITALTHERM S.r.l.\nViale S. Maria delle Vertighe, 50/B, 52048 Monte San Savino (AR) Italy\n+39 0575 802485\ninfo@ital-therm.it\n",
        'about' => ' about: ',
    ],
    'it' => [
        'subject' => 'Abbiamo ricevuto la tua richiesta – ItalTherm',
        'body' => "Buongiorno,\n\nabbiamo ricevuto la richiesta che hai inviato dal nostro sito%s. Ti risponderemo il prima possibile.\n\n"
            . "Se non hai inviato tu questa richiesta, puoi ignorare questo messaggio.\n\n"
            . "ITALTHERM S.r.l.\nViale S. Maria delle Vertighe, 50/B, 52048 Monte San Savino (AR)\n+39 0575 802485\ninfo@ital-therm.it\n",
        'about' => ' per: ',
    ],
];
const CONTACT_MESSAGES = [
    'en' => [
        'method' => 'This form can only be submitted with POST.',
        'company' => 'Please enter your company name.',
        'first_name' => 'Please enter your first name.',
        'last_name' => 'Please enter your last name.',
        'email' => 'Please enter a valid email address.',
        'email_confirm' => 'The two email addresses do not match.',
        'phone' => 'Please enter a valid phone number, or leave the field empty.',
        'message' => 'Please describe your request (at least 10 characters).',
        'consent' => 'Please accept the privacy notice to continue.',
        'invalid' => 'Some of the data you entered is not valid. Please check the form.',
        'rate' => 'Too many requests. Please try again later or contact us by email or phone.',
        'server' => 'Your request could not be sent right now. Please try again later or contact us by email or phone.',
    ],
    'it' => [
        'method' => 'Questo modulo può essere inviato solo con POST.',
        'company' => 'Inserisci il nome dell’azienda.',
        'first_name' => 'Inserisci il tuo nome.',
        'last_name' => 'Inserisci il tuo cognome.',
        'email' => 'Inserisci un indirizzo email valido.',
        'email_confirm' => 'Gli indirizzi email non coincidono.',
        'phone' => 'Inserisci un numero di telefono valido, oppure lascia il campo vuoto.',
        'message' => 'Descrivi la tua richiesta (almeno 10 caratteri).',
        'consent' => 'Per continuare accetta l’informativa sulla privacy.',
        'invalid' => 'Alcuni dati inseriti non sono validi. Controlla il modulo.',
        'rate' => 'Troppe richieste. Riprova più tardi oppure contattaci via email o telefono.',
        'server' => 'Non è stato possibile inviare la richiesta. Riprova più tardi oppure contattaci via email o telefono.',
    ],
];

function contact_lang(array $post): string
{
    $l = $post['lang'] ?? 'en';
    return $l === 'it' ? 'it' : 'en';
}

/** @return array{status:int,ok:bool,error:?string,field:?string,lang:string} */
function contact_result(int $status, string $lang, ?string $key = null, ?string $field = null): array
{
    return [
        'status' => $status, 'ok' => $status === 200,
        'error' => $key === null ? null : CONTACT_MESSAGES[$lang][$key],
        'field' => $field, 'lang' => $lang,
    ];
}

/** String value of a POST field, or null when missing or not a plain string (e.g. name[]=x). */
function contact_str(array $post, string $key): ?string
{
    $v = $post[$key] ?? null;
    return is_string($v) ? $v : null;
}

/**
 * What the request is about: product code and service title, only when the slug is known (never the raw input).
 * The back office can add its own products / services through contact_overrides.
 * @return array{product:?string,service:?string}
 */
function contact_about(array $post, string $lang = 'it'): array
{
    $products = ($GLOBALS['contact_overrides']['products'] ?? []) + CONTACT_PRODUCTS;
    $services = ($GLOBALS['contact_overrides']['services'] ?? []) + CONTACT_SERVICES;
    $p = contact_str($post, 'product');
    $s = contact_str($post, 'service');
    $title = ($s !== null && isset($services[$s])) ? ($services[$s][$lang] ?? $services[$s]['it'] ?? null) : null;
    return ['product' => ($p !== null && isset($products[$p])) ? $products[$p] : null, 'service' => $title];
}

/** Path of the page that holds the form ("/it/prodotti/it-cc/"), or null: only plain paths of this site are accepted. */
function contact_page(array $post): ?string
{
    $v = contact_str($post, 'page');
    return $v !== null && strlen($v) <= 160 && preg_match('{\A/(?:it|en)/(?:[a-z0-9-]+/){1,4}\z}', $v) ? $v : null;
}

function contact_strip_controls(string $s, bool $keepNewlines): string
{
    $pattern = $keepNewlines ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    return (string) preg_replace($pattern, '', $s);
}

function contact_ip(array $server): string
{
    $ip = (string) ($server['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

/** Rate-limit key: the address itself for IPv4 (also when it arrives IPv4-mapped, ::ffff:a.b.c.d), the /64 prefix for IPv6 (one subscriber owns a whole /64). */
function contact_rate_ip(string $ip): string
{
    $bin = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? @inet_pton($ip) : false;
    if ($bin === false) {
        return $ip;
    }
    if (substr($bin, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
        return inet_ntop(substr($bin, 12, 4));
    }
    return inet_ntop(substr($bin, 0, 8) . str_repeat("\0", 8)) . '/64';
}

/** Default rate-limit directory: per site (hash of the install path), overridable with ITALTHERM_RATE_DIR. */
function contact_rate_dir(): string
{
    $env = getenv('ITALTHERM_RATE_DIR');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    // Everything stays inside the site folder when the back office is installed (_app is closed to the web).
    if (is_dir(__DIR__ . '/_app') && (is_writable(__DIR__ . '/_app') || is_dir(__DIR__ . '/_app/var'))) {
        return __DIR__ . '/_app/var/contact-rate';
    }
    return sys_get_temp_dir() . '/italtherm-contact-' . substr(md5(__DIR__), 0, 12);
}

/**
 * Handles one contact request. $mailer(string $to, string $subject, string $body, array $headers): bool.
 * @return array{status:int,ok:bool,error:?string,field:?string,lang:string}
 */
function handle_contact(array $post, array $server, callable $mailer, string $rateDir, int $now): array
{
    $lang = contact_lang($post);
    if (($server['REQUEST_METHOD'] ?? '') !== 'POST') {
        return contact_result(405, $lang, 'method');
    }
    // Honeypot: bots fill the hidden "website" field. Pretend success, send nothing, do not count.
    if (trim((string) contact_str($post, 'website')) !== '') {
        return contact_result(200, $lang);
    }

    $clean = static function (string $key, int $max, bool $single) use ($post): ?string {
        $raw = contact_str($post, $key);
        if ($raw === null || !mb_check_encoding($raw, 'UTF-8')) {
            return null;
        }
        if ($single && preg_match('/[\r\n]/', $raw)) {
            return null; // header injection attempt
        }
        $v = trim(contact_strip_controls($raw, !$single));
        return ($v === '' || mb_strlen($v) > $max) ? null : $v;
    };

    $company = $clean('company', 120, true);
    $companyRaw = trim((string) contact_str($post, 'company'));
    if ($company === null && $companyRaw !== '') {
        return contact_result(422, $lang, 'company', 'company'); // optional on both forms; when given: one line, at most 120 characters
    }

    $first = $clean('first_name', 80, true);
    if ($first === null) return contact_result(422, $lang, 'first_name', 'first_name');
    $last = $clean('last_name', 80, true);
    if ($last === null) return contact_result(422, $lang, 'last_name', 'last_name');

    $email = $clean('email', 254, true);
    if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[^\s<>",;:\\\\]+@[^\s<>",;:\\\\]+$/', $email)) {
        return contact_result(422, $lang, 'email', 'email');
    }
    $confirm = contact_str($post, 'email_confirm');
    if ($confirm === null || mb_strtolower(trim($confirm)) !== mb_strtolower($email)) {
        return contact_result(422, $lang, 'email_confirm', 'email_confirm');
    }

    // Phone: optional. When given it must look like a phone number: optional leading + (and opening bracket), digits and the usual separators,
    // 6 to 15 digits, one line. Anything else (letters, line breaks, too long) is rejected, never silently cleaned.
    $phone = $clean('phone', 30, true);
    $phoneRaw = trim((string) contact_str($post, 'phone'));
    if ($phoneRaw !== '') {
        $digits = $phone === null ? 0 : preg_match_all('/[0-9]/', $phone);
        if ($phone === null || !preg_match('/^\+?\(?[0-9][0-9 ().\/-]*$/', $phone) || $digits < 6 || $digits > 15) {
            return contact_result(422, $lang, 'phone', 'phone');
        }
    }

    $rawMsg = contact_str($post, 'message');
    $message = null;
    if ($rawMsg !== null && mb_check_encoding($rawMsg, 'UTF-8')) {
        $message = trim(contact_strip_controls(str_replace(["\r\n", "\r"], "\n", $rawMsg), true));
    }
    if ($message === null || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
        return contact_result(422, $lang, 'message', 'message');
    }

    $consent = strtolower(trim((string) contact_str($post, 'consent')));
    if (!in_array($consent, ['1', 'on', 'yes', 'true'], true)) {
        return contact_result(422, $lang, 'consent', 'consent');
    }

    ['product' => $product, 'service' => $service] = contact_about($post);
    $about = $product ?? $service;

    // The notification is for the company: always in Italian, whatever the language of the visitor.
    $subject = '[ItalTherm] Richiesta da ' . $first . ' ' . $last . ($about !== null ? ' – ' . $about : '');
    $subject = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");
    $ua = mb_substr(contact_strip_controls((string) ($server['HTTP_USER_AGENT'] ?? ''), false), 0, 255);
    $ip = contact_ip($server);
    $date = (new DateTimeImmutable('@' . $now))->setTimezone(new DateTimeZone('Europe/Rome'))->format('d/m/Y H:i');
    $body = "Nuova richiesta dal modulo del sito\n\n"
        . "Nome: $first $last\n"
        . 'Azienda: ' . ($company ?? '-') . "\n"
        . "Email: $email\n"
        . 'Telefono: ' . ($phone ?? '-') . "\n"
        . 'Prodotto: ' . ($product ?? '-') . "\n"
        . 'Servizio: ' . ($service ?? '-') . "\n"
        . 'Pagina del modulo: ' . (contact_page($post) ?? '-') . "\n"
        . 'Lingua del cliente: ' . ($lang === 'it' ? 'italiano' : 'inglese') . "\n"
        . "Data: $date (ora italiana)\n"
        . "Privacy: informativa accettata dal cliente il $date (casella obbligatoria del modulo)\n"
        . "IP: $ip\n"
        . 'Browser: ' . ($ua === '' ? '-' : $ua) . "\n\n"
        . "Messaggio:\n$message\n";
    $html = contact_notice_html([
        'name' => "$first $last", 'company' => $company, 'email' => $email, 'phone' => $phone, 'product' => $product, 'service' => $service,
        'product_name' => contact_product_name($post, 'it'), 'page' => contact_page($post), 'lang' => $lang, 'date' => $date, 'ip' => $ip, 'ua' => $ua, 'message' => $message,
    ]);
    ['type' => $type, 'body' => $body] = contact_mime($body, $html);
    $headers = [
        'From: ' . contact_from(),
        'Reply-To: ' . $email,
        'MIME-Version: 1.0',
        'Content-Type: ' . $type,
        'X-Mailer: ItalTherm contact form',
    ];

    // Rate limit: one small file per hashed IP, holding the timestamps of accepted submissions.
    if (!is_dir($rateDir) && !@mkdir($rateDir, 0700, true) && !is_dir($rateDir)) {
        return contact_result(500, $lang, 'server');
    }
    contact_prune($rateDir, $now);
    $saltFile = $rateDir . '/.salt';
    if (!is_file($saltFile)) {
        @file_put_contents($saltFile, bin2hex(random_bytes(16)), LOCK_EX);
    }
    $salt = (string) @file_get_contents($saltFile);
    $rateFile = $rateDir . '/' . hash_hmac('sha256', contact_rate_ip($ip), $salt) . '.rl';
    $fh = @fopen($rateFile, 'c+');
    if ($fh === false || !flock($fh, LOCK_EX)) {
        return contact_result(500, $lang, 'server');
    }
    $stamps = json_decode((string) stream_get_contents($fh), true);
    $stamps = array_values(array_filter(is_array($stamps) ? $stamps : [], static fn ($t) => is_int($t) && $t > $now - CONTACT_RATE_WINDOW));
    if (count($stamps) >= CONTACT_RATE_MAX) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return contact_result(429, $lang, 'rate');
    }
    $sent = false;
    try {
        $sent = $mailer(contact_to(), $subject, $body, $headers);
    } catch (Throwable $e) {
        $sent = false;
    }
    // Hidden copy (Impostazioni): a message of its own, so the recipient never sees it and it arrives even when the main mailbox refuses the email.
    $copy = (string) ($GLOBALS['contact_overrides']['bcc'] ?? '');
    if ($copy !== '' && strcasecmp($copy, contact_to()) !== 0) {
        try {
            $sent = $mailer($copy, $subject, $body, $headers) || $sent;
        } catch (Throwable $e) {
            // best effort
        }
    }
    if ($sent) {
        $stamps[] = $now;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($stamps));
        fflush($fh);
        touch($rateFile, $now); // mtime follows the injected clock so pruning is consistent
    } elseif ($stamps === []) {
        @unlink($rateFile); // nothing accepted: leave no record behind
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $sent ? contact_result(200, $lang) : contact_result(500, $lang, 'server');
}

/**
 * Confirmation to the visitor, in their language. Call it only after handle_contact() accepted the request. Best effort: the result never
 * changes the answer given to the visitor. At most three per address per hour, so the form cannot be used to flood somebody else's mailbox.
 */
function contact_ack(array $post, callable $mailer, string $rateDir, int $now): bool
{
    $email = trim((string) contact_str($post, 'email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\s<>",;:\\\\]/', $email)) {
        return false;
    }
    $salt = (string) @file_get_contents($rateDir . '/.salt');
    if ($salt === '') {
        return false;
    }
    $mark = $rateDir . '/' . hash_hmac('sha256', 'ack:' . mb_strtolower($email), $salt) . '.rl';
    $sent = is_file($mark) ? json_decode((string) @file_get_contents($mark), true) : [];
    $sent = array_values(array_filter(is_array($sent) ? $sent : [], static fn ($t) => is_int($t) && $t > $now - CONTACT_RATE_WINDOW));
    if (count($sent) >= CONTACT_RATE_MAX) {
        return false;
    }
    $sent[] = $now;
    if (@file_put_contents($mark, json_encode($sent), LOCK_EX) === false) {
        return false; // without the record the hourly limit cannot be guaranteed
    }
    touch($mark, $now);
    $lang = contact_lang($post);
    $about = implode(' · ', array_filter(contact_about($post, $lang)));
    $m = CONTACT_ACK[$lang];
    $text = sprintf($m['body'], $about === '' ? '' : $m['about'] . $about);
    try {
        ['type' => $type, 'body' => $body] = contact_mime($text, contact_ack_html($post, $lang));
        return (bool) $mailer($email, mb_encode_mimeheader($m['subject'], 'UTF-8', 'B', "\r\n"), $body, [
            'From: ' . contact_from(),
            'Reply-To: ' . CONTACT_TO,
            'MIME-Version: 1.0',
            'Content-Type: ' . $type,
            'Auto-Submitted: auto-replied',
            'X-Auto-Response-Suppress: All',
        ]);
    } catch (Throwable $e) {
        return false;
    }
}

// ------------------------------------------------------------------ HTML version of the two emails
// Tables and inline styles only: that is what mail programs support. Nothing is loaded from the web (the logo travels inside the message),
// so opening an email never contacts the site. Everything typed by the visitor goes through contact_h().
const CONTACT_PHONE = '+39 0575 802485';
const CONTACT_WHATSAPP = 'https://wa.me/393668719427';
const CONTACT_FONT = 'font-family:Arial,Helvetica,sans-serif;';
const CONTACT_ACK_HTML = [
    'en' => [
        'kicker' => 'REQUEST RECEIVED', 'title' => 'Thank you, we have received your request', 'sub' => 'We will answer as soon as possible.',
        'hello' => 'Hello,', 'text' => 'we confirm that the request you sent from our website has arrived and is being handled.',
        'about' => 'Your request is about', 'link' => 'View the page on our website', 'more' => 'Would you like to add something?', 'direct' => 'You can contact us directly:',
        'call' => 'Call us', 'wa' => 'Chat on WhatsApp', 'auto' => 'Automatic confirmation email. If you did not send this request, you can ignore this message.', 'privacy' => 'Privacy notice', 'agreed' => 'By ticking the box in the form you accepted our privacy notice.',
        'country' => ' Italy',
    ],
    'it' => [
        'kicker' => 'RICHIESTA RICEVUTA', 'title' => 'Grazie, abbiamo ricevuto la tua richiesta', 'sub' => 'Ti risponderemo il prima possibile.',
        'hello' => 'Buongiorno,', 'text' => 'confermiamo che la richiesta inviata dal nostro sito è arrivata ed è stata presa in carico.',
        'about' => 'La tua richiesta riguarda', 'link' => 'Vedi la pagina sul nostro sito', 'more' => 'Vuoi aggiungere qualcosa?', 'direct' => 'Puoi contattarci direttamente:',
        'call' => 'Chiamaci', 'wa' => 'Scrivici su WhatsApp', 'auto' => 'Email automatica di conferma. Se non hai inviato tu questa richiesta, puoi ignorare questo messaggio.', 'privacy' => 'Informativa privacy', 'agreed' => 'Spuntando la casella del modulo hai accettato la nostra informativa privacy.',
        'country' => '',
    ],
];

function contact_h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Name of the requested product in sentence case ("Forno di fusione metalli per colata continua"), when the back office knows it. */
function contact_product_name(array $post, string $lang): ?string
{
    $n = trim((string) ($GLOBALS['contact_overrides']['names'][(string) contact_str($post, 'product')][$lang] ?? ''));
    return $n === '' ? null : mb_strtoupper(mb_substr($n, 0, 1)) . mb_strtolower(mb_substr($n, 1));
}

/**
 * Absolute address of a page of this site, or null. The origin is the one stored when the site was published from the back office, never the Host
 * header of the visitor's request: with a forged header the links in the emails would lead to somebody else's site.
 */
function contact_url(string $path): ?string
{
    $o = (string) ($GLOBALS['contact_overrides']['origin'] ?? '');
    $root = $GLOBALS['contact_overrides']['root'] ?? __DIR__;
    if (!preg_match('{\Ahttps?://[a-z0-9.-]+(?::\d{1,5})?\z}i', $o) || !(is_file($root . $path . 'index.html') || is_file($root . $path . 'index.php'))) {
        return null;
    }
    return $o . $path;
}

/** Table that lays out the emails. */
function contact_t(string $rows, string $style = ''): string
{
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;' . $style . '">' . $rows . '</table>';
}

/** @param list<array{0:?string,1:string}> $links [address, label]; the first one is the main button, null addresses are skipped */
function contact_buttons(array $links): string
{
    $h = '';
    foreach (array_values(array_filter($links, static fn ($l) => $l[0] !== null)) as $i => [$url, $label]) {
        $h .= '<td class="bt" style="padding:0 10px 10px 0"><a href="' . contact_h($url) . '" style="' . CONTACT_FONT . 'display:inline-block;white-space:nowrap;padding:14px 22px;border-radius:8px;font-size:15px;font-weight:bold;line-height:18px;text-decoration:none;border:1px solid '
            . ($i === 0 ? '#0754bc;background:#0754bc;color:#ffffff' : '#a9c0e4;background:#ffffff;color:#0754bc') . '">' . contact_h($label) . '</a></td>';
    }
    return contact_t('<tr>' . $h . '<td class="fill" width="100%"></td></tr>');
}

function contact_link(string $url, string $label): string
{
    return '<a href="' . contact_h($url) . '" style="color:#0754bc;text-decoration:underline">' . contact_h($label) . '</a>';
}

function contact_h2(string $s): string
{
    return '<h2 style="' . CONTACT_FONT . 'margin:30px 0 8px;font-size:18px;line-height:24px;color:#1e3a66">' . contact_h($s) . '</h2>';
}

/** Box with what the request is about: big product code + name, or the service title. */
function contact_card(string $label, ?string $product, ?string $name, ?string $service, string $linkHtml = ''): string
{
    if ($product === null && $service === null) {
        return '';
    }
    $h = '<p style="margin:0 0 4px;font-size:13px;line-height:18px;color:#5c6678">' . contact_h($label) . '</p>';
    if ($product !== null) {
        $h .= '<p style="margin:0;font-size:24px;line-height:30px;font-weight:bold;color:#0754bc">' . contact_h($product) . '</p>';
    }
    foreach (array_filter([$name, $service]) as $line) {
        $h .= '<p style="margin:3px 0 0;' . ($product === null ? 'font-size:19px;line-height:26px;font-weight:bold;color:#0754bc' : 'font-size:15px;line-height:22px;color:#2e3445') . '">' . contact_h($line) . '</p>';
    }
    return contact_t('<tr><td bgcolor="#f4f6fa" style="' . CONTACT_FONT . 'padding:20px 24px;background:#f4f6fa;border-radius:12px;border:1px solid #dce2eb;border-left:4px solid #0754bc">' . $h . $linkHtml . '</td></tr>');
}

/** Frame shared by the two emails: logo, blue header, content, footer. $title and $sub are plain text, $inner and $foot are HTML. */
function contact_shell(string $lang, string $kicker, string $title, string $sub, string $inner, string $foot): string
{
    $logo = contact_logo() !== null ? '<img src="cid:logo@italtherm" width="190" height="' . CONTACT_LOGO_H . '" alt="ItalTherm" style="display:block;border:0">' : 'ItalTherm';
    return '<!doctype html><html lang="' . $lang . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="color-scheme" content="light"><title>' . contact_h($title) . '</title>'
        . '<style>@media(max-width:620px){.px{padding-left:22px!important;padding-right:22px!important}.bt{display:block!important;padding-right:0!important}.bt a{display:block!important;text-align:center}.fill{display:none!important}.h1{font-size:25px!important;line-height:31px!important}.out{padding:0!important}}</style></head>'
        . '<body style="margin:0;background:#e9eef6">'
        . contact_t('<tr><td class="out" align="center" bgcolor="#e9eef6" style="padding:32px 12px"><table role="presentation" width="640" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:640px;table-layout:fixed;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #dce2eb">'
            . '<tr><td class="px" style="' . CONTACT_FONT . 'padding:26px 40px;font-size:24px;font-weight:bold;color:#1e3a66">' . $logo . '</td></tr>'
            . '<tr><td class="px" bgcolor="#1e3a66" style="' . CONTACT_FONT . 'padding:36px 40px 38px;background-color:#1e3a66;background-image:linear-gradient(120deg,#1e3a66 0%,#0754bc 100%);word-break:break-word">'
            . '<p style="margin:0 0 12px;font-size:12px;line-height:16px;letter-spacing:2px;font-weight:bold;color:#c8dafa">' . contact_h($kicker) . '</p>'
            . '<h1 class="h1" style="margin:0;font-size:27px;line-height:34px;font-weight:bold;color:#ffffff">' . contact_h($title) . '</h1>'
            . '<p style="margin:12px 0 0;font-size:16px;line-height:25px;color:#e4edfb">' . contact_h($sub) . '</p></td></tr>'
            . '<tr><td class="px" style="' . CONTACT_FONT . 'padding:32px 40px 30px">' . $inner . '</td></tr>'
            . '<tr><td class="px" bgcolor="#f4f6fa" style="' . CONTACT_FONT . 'padding:24px 40px;background:#f4f6fa;border-top:1px solid #dce2eb;font-size:13px;line-height:20px;color:#5c6678;word-break:break-word">' . $foot . '</td></tr></table></td></tr>')
        . '</body></html>';
}

/** Email to the company (always in Italian). @param array<string,?string> $d */
function contact_notice_html(array $d): string
{
    $about = $d['product'] ?? $d['service'];
    $rows = [
        ['Nome', contact_h($d['name'])], ['Azienda', contact_h($d['company'] ?? '-')], ['Email', contact_link('mailto:' . $d['email'], $d['email'])],
        ['Telefono', $d['phone'] !== null ? contact_link('tel:' . preg_replace('/[^0-9+]/', '', $d['phone']), $d['phone']) : '-'],
        ['Lingua', $d['lang'] === 'it' ? 'Italiano' : 'Inglese'], ['Privacy', 'Informativa accettata il ' . contact_h($d['date'])],
    ];
    $h = '';
    foreach ($rows as $i => [$k, $v]) {
        $css = CONTACT_FONT . 'padding:12px 0;' . ($i < count($rows) - 1 ? 'border-bottom:1px solid #e6ebf3;' : '');
        $h .= '<tr><td width="110" style="' . $css . 'width:110px;font-size:14px;line-height:21px;color:#5c6678;vertical-align:top">' . $k . '</td><td style="' . $css . 'font-size:15px;line-height:21px;color:#2e3445;font-weight:bold;word-break:break-word">' . $v . '</td></tr>';
    }
    $admin = contact_url('/admin/');
    $subject = $d['lang'] === 'it' ? 'La tua richiesta a ItalTherm' : 'Your request to ItalTherm';
    $inner = contact_card($d['product'] !== null ? 'Prodotto richiesto' : 'Servizio richiesto', $d['product'], $d['product_name'], $d['service'])
        . contact_h2('Messaggio')
        . contact_t('<tr><td style="' . CONTACT_FONT . 'padding:4px 0 4px 18px;border-left:4px solid #0754bc;font-size:16px;line-height:26px;color:#2e3445;word-break:break-word">' . str_replace("\n", "<br>\n", contact_h($d['message'])) . '</td></tr>', 'table-layout:fixed;')
        . contact_h2('Dati del cliente') . contact_t($h, 'table-layout:fixed;') . '<div style="height:24px"></div>'
        . contact_buttons([
            ['mailto:' . $d['email'] . '?subject=' . rawurlencode($subject), 'Rispondi al cliente'],
            [$d['phone'] !== null ? 'tel:' . preg_replace('/[^0-9+]/', '', $d['phone']) : null, 'Chiama'],
            [$admin !== null ? $admin . 'index.php?r=requests' : null, 'Apri nel back office'],
        ]);
    return contact_shell('it', 'NUOVA RICHIESTA DAL SITO', $d['name'] . ($about !== null ? ' chiede informazioni su ' . $about : ' ha inviato una richiesta'),
        ($d['company'] !== null ? $d['company'] . ' · ' : '') . $d['date'], $inner,
        'Pagina del modulo: ' . contact_h($d['page'] ?? '-') . '<br>IP: ' . contact_h($d['ip']) . '<br>Browser: ' . contact_h($d['ua'] === '' ? '-' : $d['ua']));
}

/** Confirmation to the visitor: like the text version, it never repeats what was typed in the form. */
function contact_ack_html(array $post, string $lang): string
{
    $m = CONTACT_ACK_HTML[$lang];
    ['product' => $product, 'service' => $service] = contact_about($post, $lang);
    $slug = (string) contact_str($post, $product !== null ? 'product' : 'service');
    $section = $product !== null ? ['it' => 'prodotti', 'en' => 'products'] : ['it' => 'servizi', 'en' => 'services'];
    $url = $product ?? $service ? contact_url("/$lang/{$section[$lang]}/$slug/") : null;
    $privacy = contact_url("/$lang/privacy/");
    $p = static fn (string $s, string $css) => '<p style="' . CONTACT_FONT . $css . 'font-size:16px;line-height:26px;color:#2e3445">' . $s . '</p>';
    $inner = $p(contact_h($m['hello']), 'margin:0 0 14px;') . $p(contact_h($m['text']), 'margin:0 0 24px;')
        . contact_card($m['about'], $product, contact_product_name($post, $lang), $service, $url === null ? '' : '<p style="margin:10px 0 0;font-size:14px;line-height:20px;font-weight:bold">' . contact_link($url, $m['link']) . '</p>')
        . contact_h2($m['more']) . $p(contact_h($m['direct']), 'margin:0 0 18px;')
        . contact_buttons([['tel:' . str_replace(' ', '', CONTACT_PHONE), $m['call']], [CONTACT_WHATSAPP, $m['wa']]])
        . $p(CONTACT_PHONE . ' · ' . contact_link('mailto:' . CONTACT_TO, CONTACT_TO), 'margin:8px 0 0;');
    return contact_shell($lang, $m['kicker'], $m['title'], $m['sub'], $inner,
        '<b style="color:#2e3445">ITALTHERM S.r.l.</b> · P.IVA 02487940518<br>Viale S. Maria delle Vertighe, 50/B, 52048 Monte San Savino (AR)' . $m['country'] . '<br><br>' . contact_h($m['agreed']) . '<br>' . contact_h($m['auto'])
        . ($privacy === null ? '' : '<br>' . contact_link($privacy, $m['privacy'])));
}

const CONTACT_LOGO_H = 48;

/** The official logo as PNG (mail programs do not show SVG), or null when the file is missing. */
function contact_logo(): ?string
{
    foreach ([__DIR__ . '/assets/img/email-logo.png', __DIR__ . '/../assets/img/email-logo.png'] as $f) {
        if (is_file($f) && ($b = @file_get_contents($f)) !== false && $b !== '') {
            return $b;
        }
    }
    return null;
}

/** Text + HTML (with the logo inside) in one message. Programs that do not show HTML use the text. @return array{type:string,body:string} */
function contact_mime(string $text, string $html): array
{
    // "=_" can never appear in quoted-printable or base64 content, so the separators cannot collide with it
    $a = '=_alt_' . bin2hex(random_bytes(12));
    $r = '=_rel_' . bin2hex(random_bytes(12));
    $part = static fn (string $type, string $s) => "Content-Type: $type; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
        . quoted_printable_encode(str_replace("\n", "\r\n", $s)) . "\r\n";
    $htmlPart = $part('text/html', $html);
    $logo = contact_logo();
    if ($logo !== null) {
        $htmlPart = "Content-Type: multipart/related; type=\"text/html\"; boundary=\"$r\"\r\n\r\n--$r\r\n$htmlPart--$r\r\n"
            . "Content-Type: image/png; name=\"italtherm.png\"\r\nContent-Transfer-Encoding: base64\r\nContent-ID: <logo@italtherm>\r\nContent-Disposition: inline; filename=\"italtherm.png\"\r\n\r\n"
            . chunk_split(base64_encode($logo), 76, "\r\n") . "--$r--\r\n";
    }
    return ['type' => "multipart/alternative; boundary=\"$a\"", 'body' => "--$a\r\n" . $part('text/plain', $text) . "--$a\r\n$htmlPart--$a--\r\n"];
}

/** Deletes rate-limit records whose last accepted submission is older than the window (they hold only expired timestamps). */
function contact_prune(string $rateDir, int $now): void
{
    foreach (glob($rateDir . '/*.rl') ?: [] as $f) {
        if (@filemtime($f) < $now - CONTACT_RATE_WINDOW) {
            @unlink($f);
        }
    }
}

function contact_wants_json(array $server): bool
{
    return stripos((string) ($server['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
        || isset($server['HTTP_X_REQUESTED_WITH']);
}

/** Page the no-JS flow returns to. The fragment lets CSS (:target) show the message without JavaScript. */
function contact_redirect_url(string $lang, bool $ok, ?string $page = null): string
{
    $base = $page ?? ($lang === 'it' ? '/it/contatti/' : '/en/contact/');
    return $base . ($ok ? '?sent=1#st-ok' : '?error=1#st-err');
}

/** Real mailer used by contact.php. Returns false (never throws) when the host cannot send mail. */
function contact_send_mail(string $to, string $subject, string $body, array $headers): bool
{
    // PHP 7.2+: an ARRAY of headers must be name => value; our headers are "Name: value" lines, so pass them as one CRLF-separated string.
    return @mail($to, $subject, $body, implode("\r\n", $headers), '-f' . contact_from());
}
