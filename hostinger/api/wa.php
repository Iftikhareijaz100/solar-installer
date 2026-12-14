<?php
// Receives WhatsApp messages for one installer company from its Whapi.Cloud channel.
// URL: /api/wa.php?c=<company id>&k=<secret>. The secret is made in /admin and is different for every company.
declare(strict_types=1);
define('SR_APP', 1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_ai.php';
require __DIR__ . '/_app_ui.php';
require __DIR__ . '/_app_views.php';
require __DIR__ . '/_app_today.php';
require __DIR__ . '/_wa.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Content-Type: text/plain; charset=utf-8');

$cid = (int) ($_GET['c'] ?? 0);
$db = sr_db();
if (!$db || $cid <= 0 || !wa_secret_ok($db, $cid, (string) ($_GET['k'] ?? ''))) { http_response_code(404); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { echo 'ok'; exit; } // lets the provider check that the address works

if (sr_rate_blocked($db, 'wa' . $cid, 900, 3600, 'global')) { http_response_code(429); exit; }
sr_rate_add($db, 'wa' . $cid, 3600, 'global');

$raw = (string) file_get_contents('php://input', false, null, 0, 262144);
$j = json_decode($raw, true);
if (!is_array($j)) { http_response_code(400); exit; }

if (wa_ready($db, $cid)) {
    try { wa_inbound($db, $cid, $j); }
    catch (Throwable $e) { error_log('solarrequests wa: ' . $e->getMessage()); }
}
echo 'ok'; // always answer 200 so the provider does not keep retrying
