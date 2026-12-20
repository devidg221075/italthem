<?php
// Cookie-less page-view counter: POST /hit.php with ?p=/en/products/ (sendBeacon). Stores only day + path + counter: no IP, no user agent, no identifiers.
declare(strict_types=1);
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit;
}
$p = (string) ($_GET['p'] ?? '');
$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
if (!preg_match('#^/(en|it)/[a-z0-9/_-]*$#i', $p) || strlen($p) > 180 || preg_match('/bot|crawl|spider|slurp|preview|headless/i', $ua)) {
    http_response_code(204);
    exit;
}
require __DIR__ . '/_app/bootstrap.php';
\Italtherm\App\Archive::hit($p);
http_response_code(204);
