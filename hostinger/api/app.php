<?php
// SolarRequests app address (/app). The client app is being rebuilt, so for now this serves only the public
// example day (/app/demo): made-up customers, no sign-in, no database. Every other /app address goes there.
declare(strict_types=1);
define('SR_APP', 1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_app_ui.php';
require __DIR__ . '/_app_today.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/app'), PHP_URL_PATH);
if (preg_match('#^/app/demo/?$#', $path)) { ap_demo_page(); exit; }
header('Location: /app/demo', true, 302);
