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
        . "IP: $ip\n"
        . 'Browser: ' . ($ua === '' ? '-' : $ua) . "\n\n"
        . "Messaggio:\n$message\n";
    $body = quoted_printable_encode(str_replace("\n", "\r\n", $body));
    $headers = [
        'From: ' . contact_from(),
        'Reply-To: ' . $email,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: quoted-printable',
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
 * changes the answer given to the visitor. At most one per address per hour, so the form cannot be used to flood somebody else's mailbox.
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
    if (is_file($mark) && filemtime($mark) > $now - CONTACT_RATE_WINDOW) {
        return false;
    }
    if (@file_put_contents($mark, '[]') === false) {
        return false; // without the record the hourly limit cannot be guaranteed
    }
    touch($mark, $now);
    $lang = contact_lang($post);
    $about = implode(' · ', array_filter(contact_about($post, $lang)));
    $m = CONTACT_ACK[$lang];
    $body = sprintf($m['body'], $about === '' ? '' : $m['about'] . $about);
    try {
        return (bool) $mailer($email, mb_encode_mimeheader($m['subject'], 'UTF-8', 'B', "\r\n"), quoted_printable_encode(str_replace("\n", "\r\n", $body)), [
            'From: ' . contact_from(),
            'Reply-To: ' . CONTACT_TO,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: quoted-printable',
            'Auto-Submitted: auto-replied',
            'X-Auto-Response-Suppress: All',
        ]);
    } catch (Throwable $e) {
        return false;
    }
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
