<?php
// Anonymous visit counter for Hostinger: page path + date only. No cookies, no IP, no user agent stored.
require __DIR__ . '/_db.php';

header('Cache-Control: no-store');
http_response_code(204);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') exit;
if (preg_match('/bot|crawl|spider|slurp|preview|lighthouse|headless|facebookexternalhit|whatsapp|curl|wget/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) exit;

$raw = file_get_contents('php://input', false, null, 0, 2000);
$data = json_decode($raw === false ? '' : $raw, true);
$path = is_array($data) ? (string) ($data['path'] ?? '') : '';
$path = rtrim($path, '/') ?: '/';
if (!preg_match('/^\/[a-z0-9-]{0,40}$/', $path)) exit;

$db = sr_db();
if (!$db) exit;

try {
    // Light protection against a script hammering the counter: 120 counted visits per minute per visitor
    if (sr_rate_blocked($db, 'visit', 120, 60)) exit;
    sr_rate_add($db, 'visit', 60);

    $sql = sr_driver($db) === 'mysql'
        ? 'INSERT INTO page_visits (day, path, visits) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE visits = visits + 1'
        : 'INSERT INTO page_visits (day, path, visits) VALUES (?, ?, 1) ON CONFLICT(day, path) DO UPDATE SET visits = visits + 1';
    $db->prepare($sql)->execute([sr_today_pk(), $path]);
} catch (Throwable $e) {
    error_log('solarrequests visit: ' . $e->getMessage());
}
