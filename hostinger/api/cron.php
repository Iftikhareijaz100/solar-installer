<?php
// Daily job (Hostinger cron, command line only):
//  1. delete requests we promised to delete (24 months after the last update, unless the person became a customer)
//  2. apply the retention you set in Settings to visitor records, sign-in log and old codes
//  3. email a short daily summary (if switched on)
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('SR_ADMIN_CRON', 1);
require __DIR__ . '/_db.php';

$db = sr_db();
if (!$db) { fwrite(STDERR, "database not configured\n"); exit(1); }

$st = $db->prepare("DELETE FROM contact_requests WHERE status <> 'customer' AND updated_at < ?");
$st->execute([gmdate('Y-m-d H:i:s', strtotime('-24 months'))]);
$purged = $st->rowCount();
$db->prepare('DELETE FROM rate_limits WHERE window_start < ?')->execute([gmdate('Y-m-d H:i:s', time() - 172800)]);
$keep = max(14, min(365, (int) sr_setting('keep_days', '90')));
$cut = gmdate('Y-m-d H:i:s', time() - $keep * 86400);
foreach (['pageviews', 'events'] as $t) $db->prepare("DELETE FROM $t WHERE ts < ?")->execute([$cut]);
$db->prepare('DELETE FROM admin_log WHERE ts < ?')->execute([gmdate('Y-m-d H:i:s', time() - 180 * 86400)]);
$db->prepare('DELETE FROM admin_codes WHERE ts < ?')->execute([gmdate('Y-m-d H:i:s', time() - 86400)]);
$db->prepare('DELETE FROM ap_usage WHERE ts < ?')->execute([gmdate('Y-m-d H:i:s', time() - 180 * 86400)]);
sr_set('last_cron', sr_now());

$yesterday = (new DateTime('yesterday', sr_tz()))->format('Y-m-d');
$st = $db->prepare('SELECT path, visits FROM page_visits WHERE day = ? ORDER BY visits DESC');
$st->execute([$yesterday]);
$visits = $st->fetchAll();
$visitTotal = array_sum(array_map(fn($r) => (int) $r['visits'], $visits));

// Real activity in the last 24 hours
$since = gmdate('Y-m-d H:i:s', time() - 86400);
$st = $db->prepare('SELECT COUNT(DISTINCT sid) FROM pageviews WHERE ts > ?'); $st->execute([$since]); $visitors = (int) $st->fetchColumn();
$st = $db->prepare("SELECT COUNT(*) FROM events WHERE ts > ? AND name = 'whatsapp'"); $st->execute([$since]); $wa = (int) $st->fetchColumn();
$st = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE created_at > ?'); $st->execute([$since]); $newCount = (int) $st->fetchColumn();
$st = $db->prepare("SELECT name, company, city, phone, created_at FROM contact_requests WHERE status = 'new' AND created_at < ? ORDER BY created_at LIMIT 20"); $st->execute([$since]); $waiting = $st->fetchAll();

$st = $db->prepare("SELECT company, city, phone, follow_up FROM contact_requests WHERE follow_up IS NOT NULL AND follow_up <= ? AND status NOT IN ('customer','not_now') ORDER BY follow_up LIMIT 20");
$st->execute([sr_today_pk()]); $dueList = $st->fetchAll();
if (sr_setting('mail_daily', '1') === '1' && ($visitTotal > 0 || $newCount > 0 || $waiting || $dueList)) {
    $out = ["SolarRequests daily summary for $yesterday", '', "Page views yesterday: $visitTotal"];
    foreach (array_slice($visits, 0, 6) as $v) $out[] = '  ' . $v['path'] . ': ' . $v['visits'];
    $out[] = "Last 24 hours: $visitors visitors, $wa WhatsApp clicks, $newCount new requests";
    if ($waiting) {
        $out[] = ''; $out[] = 'Still waiting for your first reply (older than 24 hours):';
        foreach ($waiting as $w) $out[] = '  - ' . $w['company'] . ', ' . $w['city'] . ' (' . $w['name'] . ', ' . $w['phone'] . ') sent ' . sr_local_time($w['created_at']);
    }
    if ($dueList) {
        $out[] = ''; $out[] = 'Follow-ups due today or overdue:';
        foreach ($dueList as $w) $out[] = '  - ' . $w['company'] . ', ' . $w['city'] . ' (' . $w['phone'] . ') due ' . $w['follow_up'];
    }
    $out[] = ''; $out[] = 'Open the admin: https://solarrequests.com/admin';
    sr_notify('SolarRequests daily summary', implode("\n", $out));
}
echo "ok purged=$purged visitors=$visitors new=$newCount waiting=" . count($waiting) . "\n";
