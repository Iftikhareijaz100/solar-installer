<?php
// Daily job (run by a Hostinger cron job, command line only):
//  1. delete requests we promised to delete (24 months after the last update, unless the person became a customer)
//  2. clear old rate-limit rows
//  3. email the owner a short summary: yesterday's visits, new requests, requests still waiting for a reply
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/_db.php';

$db = sr_db();
if (!$db) { fwrite(STDERR, "database not configured\n"); exit(1); }

$cut = gmdate('Y-m-d H:i:s', strtotime('-24 months'));
$st = $db->prepare("DELETE FROM contact_requests WHERE status <> 'customer' AND updated_at < ?");
$st->execute([$cut]);
$purged = $st->rowCount();
$db->prepare('DELETE FROM rate_limits WHERE window_start < ?')->execute([gmdate('Y-m-d H:i:s', time() - 172800)]);

$yesterday = (new DateTime('yesterday', new DateTimeZone('Asia/Karachi')))->format('Y-m-d');
$st = $db->prepare('SELECT path, visits FROM page_visits WHERE day = ? ORDER BY visits DESC');
$st->execute([$yesterday]);
$visits = $st->fetchAll();
$visitTotal = array_sum(array_map(fn($r) => (int) $r['visits'], $visits));

$since = gmdate('Y-m-d H:i:s', time() - 86400);
$st = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE created_at > ?');
$st->execute([$since]);
$newCount = (int) $st->fetchColumn();

$st = $db->prepare("SELECT name, company, city, phone, created_at FROM contact_requests WHERE status = 'new' AND created_at < ? ORDER BY created_at LIMIT 20");
$st->execute([$since]);
$waiting = $st->fetchAll();

if ($visitTotal > 0 || $newCount > 0 || $waiting) {
    $out = ["SolarRequests daily summary for $yesterday", ''];
    $out[] = "Visits: $visitTotal";
    foreach (array_slice($visits, 0, 6) as $v) $out[] = '  ' . $v['path'] . ': ' . $v['visits'];
    $out[] = "New requests in the last 24 hours: $newCount";
    if ($waiting) {
        $out[] = '';
        $out[] = 'Still waiting for your first reply (older than 24 hours):';
        foreach ($waiting as $w) $out[] = '  - ' . $w['company'] . ', ' . $w['city'] . ' (' . $w['name'] . ', ' . $w['phone'] . ') sent ' . sr_local_time($w['created_at']);
    }
    $out[] = '';
    $out[] = 'Open requests: https://solarrequests.com/admin';
    sr_notify('SolarRequests daily summary', implode("\n", $out));
}

echo "ok purged=$purged visits=$visitTotal new=$newCount waiting=" . count($waiting) . "\n";
