<?php
// Visit and click tracker. Stores what the privacy page lists, nothing else:
// page, referrer site, device/browser/OS, screen width, language, timezone, country (if the server provides it),
// time on page, scroll depth and clicks on WhatsApp/phone/form. No raw IP address, no cookies, no advertising ids.
require __DIR__ . '/_db.php';

header('Cache-Control: no-store');
http_response_code(204);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') exit;
$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
if (preg_match('/bot|crawl|spider|slurp|preview|lighthouse|headless|facebookexternalhit|whatsapp|curl|wget|python|monitor|uptime/i', $ua)) exit;

$raw = file_get_contents('php://input', false, null, 0, 3000);
$d = json_decode($raw === false ? '' : $raw, true);
if (!is_array($d)) exit;

$path = static function ($p): string {
    $p = rtrim((string) $p, '/') ?: '/';
    return preg_match('/^\/[a-z0-9-]{0,40}$/', $p) ? $p : '';
};
$vid = static fn($v): string => preg_match('/^[a-z0-9]{16}$/', (string) $v) ? (string) $v : '';

$db = sr_db();
if (!$db) exit;
if (sr_setting('track_on', '1') !== '1') exit;

try {
    if (sr_rate_blocked($db, 'visit', 150, 60)) exit;
    sr_rate_add($db, 'visit', 60);

    $type = (string) ($d['t'] ?? 'pv');
    $sid = sr_sid();
    $now = sr_now();

    if ($type === 'pv') {
        $p = $path($d['path'] ?? '');
        $v = $vid($d['vid'] ?? '');
        if ($p === '' || $v === '') { // old tracker: path only
            if ($p !== '' && $v === '') {
                $sql = sr_driver($db) === 'mysql'
                    ? 'INSERT INTO page_visits (day, path, visits) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE visits = visits + 1'
                    : 'INSERT INTO page_visits (day, path, visits) VALUES (?, ?, 1) ON CONFLICT(day, path) DO UPDATE SET visits = visits + 1';
                $db->prepare($sql)->execute([sr_today_pk(), $p]);
            }
            exit;
        }
        $refHost = strtolower(preg_replace('/[^a-z0-9.\-]/i', '', sr_clean($d['ref'] ?? '', 80)) ?? '');
        if ($refHost === 'solarrequests.com') $refHost = '';
        $utm = strtolower(preg_replace('/[^a-z0-9._\-]/i', '', sr_clean($d['utm'] ?? '', 30)) ?? '');
        $a = sr_ua($ua);
        $w = (int) ($d['w'] ?? 0);
        $landing = $path($d['landing'] ?? '') ?: $p;
        $st = $db->prepare('SELECT COUNT(*) FROM pageviews WHERE vid = ?');
        $st->execute([$v]);
        if ((int) $st->fetchColumn() > 0) exit; // beacon sent twice
        $db->prepare(
            'INSERT INTO pageviews (ts, vid, sid, path, landing, ref_host, source, device, browser, os, screen_w, lang, tz, country)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $now, $v, $sid, $p, $landing, $refHost ?: null, sr_source($refHost, $utm), $a['device'], $a['browser'], $a['os'],
            $w > 0 && $w < 10000 ? $w : null, sr_clean($d['lang'] ?? '', 10) ?: null, sr_clean($d['tz'] ?? '', 40) ?: null, sr_country(),
        ]);
        $sql = sr_driver($db) === 'mysql'
            ? 'INSERT INTO page_visits (day, path, visits) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE visits = visits + 1'
            : 'INSERT INTO page_visits (day, path, visits) VALUES (?, ?, 1) ON CONFLICT(day, path) DO UPDATE SET visits = visits + 1';
        $db->prepare($sql)->execute([sr_today_pk(), $p]);
    } elseif ($type === 'end') {
        $v = $vid($d['vid'] ?? '');
        if ($v === '') exit;
        $dur = max(0, min(7200, (int) ($d['dur'] ?? 0)));
        $scroll = max(0, min(100, (int) ($d['scroll'] ?? 0)));
        $db->prepare('UPDATE pageviews SET dur = ?, scroll = ? WHERE vid = ? AND sid = ?')->execute([$dur, $scroll, $v, $sid]);
    } elseif ($type === 'ev') {
        $name = (string) ($d['name'] ?? '');
        if (!in_array($name, ['whatsapp', 'call', 'form_start', 'form_sent', 'calc'], true)) exit;
        $p = $path($d['path'] ?? '');
        if ($p === '') exit;
        $db->prepare('INSERT INTO events (ts, vid, sid, path, name, label) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$now, $vid($d['vid'] ?? '') ?: null, $sid, $p, $name, sr_clean($d['label'] ?? '', 40) ?: null]);
    }
} catch (Throwable $e) {
    error_log('solarrequests visit: ' . $e->getMessage());
}
