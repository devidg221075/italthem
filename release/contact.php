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
        $ov = [];
        foreach (\Italtherm\App\Archive::settings(['mail_to', 'mail_from']) as $k => $v) {
            if ($v !== null && filter_var($v, FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n]/', $v)) {
                $ov[substr($k, 5)] = $v;
            }
        }
        $GLOBALS['contact_overrides'] = $ov;
    } catch (\Throwable) {
        // keep the defaults
    }
}

$res = handle_contact($_POST, $_SERVER, 'contact_send_mail', contact_rate_dir(), time());

// Archive in the back-office DB (best effort; only when the admin is installed, never for honeypot hits).
if ($res['ok'] && trim((string) ($_POST['website'] ?? '')) === '' && is_file(__DIR__ . '/_app/bootstrap.php')) {
    try {
        require __DIR__ . '/_app/bootstrap.php';
        $cfgApp = \app_config();
        if ($cfgApp) {
            \Italtherm\App\Archive::request($_POST, (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) $cfgApp['secret']);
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
header('Location: ' . contact_redirect_url($res['lang'], $res['ok']), true, 303);
header('Content-Type: text/plain; charset=utf-8');
echo $res['ok'] ? 'OK' : 'Error';
