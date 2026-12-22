<?php
// Visit statistics, first party: POST /hit.php?p=/en/products/ (sendBeacon from assets/js/hit.js). The IP address is never stored. See _app/src/Stats.php.
declare(strict_types=1);
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
http_response_code(204);
$p = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
if (strlen($p) > 180 || $ua === '' || preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse|curl|wget|python/i', $ua)) {
    exit;
}
require __DIR__ . '/_app/bootstrap.php';
if (\Italtherm\App\Stats::sameSite($_SERVER)) {
    \Italtherm\App\Archive::hit($p, $_POST, $ua, (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
}
