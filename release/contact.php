<?php
// Endpoint for the contact form: POST /contact.php. JSON for fetch(), 303 redirect for plain form posts.
declare(strict_types=1);
require __DIR__ . '/contact-lib.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Installed back office: recipient/sender settings (valid e-mail addresses only).
if (is_file(__DIR__ . '/_app/bootstrap.php')) {
    try {
        require_once __DIR__ . '/_app/bootstrap.php';
        $ov = \Italtherm\App\Archive::catalogue(); // products and services added in the back office
        foreach (\Italtherm\App\Archive::settings(['mail_to', 'mail_from', 'mail_bcc']) as $k => $v) {
            if ($v !== null && filter_var($v, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $v)) {
                $ov[substr($k, 5)] = $v;
            }
        }
        $more = \Italtherm\App\Archive::settings(['mail_ack', 'published_origin']);
        $ov['ack'] = $more['mail_ack'] ?? '1';
        $ov['origin'] = $more['published_origin'];
        $GLOBALS['contact_overrides'] = $ov;
    } catch (\Throwable) {
        // keep the defaults
    }
}

$res = handle_contact($_POST, $_SERVER, 'contact_send_mail', contact_rate_dir(), time());

$accepted = $res['ok'] && trim((string) contact_str($_POST, 'website')) === '';

// Confirmation to the visitor (can be turned off in Impostazioni).
if ($accepted && ($GLOBALS['contact_overrides']['ack'] ?? '1') !== '0') {
    contact_ack($_POST, 'contact_send_mail', contact_rate_dir(), time());
}

// Archive in the back-office DB (best effort; only when the admin is installed, never for honeypot hits).
if ($accepted && is_file(__DIR__ . '/_app/bootstrap.php')) {
    try {
        require_once __DIR__ . '/_app/bootstrap.php';
        $cfgApp = \app_config();
        if ($cfgApp) {
            \Italtherm\App\Archive::request($_POST, contact_about($_POST)['service'], (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) $cfgApp['secret']);
        }
    } catch (\Throwable) {
        // the email is the primary channel
    }
}

if ($res['status'] === 405) {
    header('Allow: POST');
}
if (contact_wants_json($_SERVER) || $res['status'] === 405) {
    http_response_code($res['status']);
    header('Content-Type: application/json; charset=utf-8');
    $out = ['ok' => $res['ok']];
    if ($res['error'] !== null) $out['error'] = $res['error'];
    if ($res['field'] !== null) $out['field'] = $res['field'];
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}
header('Location: ' . contact_redirect_url($res['lang'], $res['ok'], contact_page($_POST)), true, 303);
header('Content-Type: text/plain; charset=utf-8');
echo $res['ok'] ? 'OK' : 'Error';
