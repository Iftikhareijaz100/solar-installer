<?php
// Contact form for Hostinger: saves the request to our own MySQL database and emails the owner.
require __DIR__ . '/_db.php';

// api/trial.php sets SR_TRIAL and loads this file: same checks and storage, a trial label and the weekly volume.
$isTrial = defined('SR_TRIAL');

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function sr_reply(int $status, array $data): void {
    $wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    if ($wantsJson) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    } else {
        // Form posted without JavaScript: send the visitor back to a page
        header('Location: ' . (($GLOBALS['isTrial'] ?? false) ? '/trial' : '/contact') . (!empty($data['ok']) ? '?sent=1' : '?error=1'), true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

$type = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($type, 'application/json') !== false) {
    $raw = file_get_contents('php://input', false, null, 0, 20000);
    $body = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($body)) sr_reply(400, ['ok' => false, 'error' => 'bad request']);
} else {
    $body = $_POST;
}

// Spam checks: hidden field must be empty, and a human takes more than 3 seconds to fill the form
if (sr_clean($body['website'] ?? '', 200) !== '') sr_reply(200, ['ok' => true]);
$started = (float) ($body['started'] ?? 0);
if ($started && (microtime(true) * 1000 - $started) < 3000) sr_reply(200, ['ok' => true]);

$row = [
    'name' => sr_clean($body['name'] ?? '', 80),
    'company' => sr_clean($body['company'] ?? '', 120),
    'phone' => sr_clean($body['phone'] ?? '', 20),
    'city' => sr_clean($body['city'] ?? '', 60),
    'team_size' => sr_clean($body['team_size'] ?? '', 40) ?: null,
    'interest' => sr_clean($body['interest'] ?? '', 60) ?: null,
    'message' => sr_clean($body['message'] ?? '', 2000) ?: null,
    'volume' => sr_clean($body['volume'] ?? '', 30),
    'consent' => ($body['consent'] ?? '') === 'yes' || ($body['consent'] ?? null) === true,
];
if ($isTrial) {
    $row['interest'] = 'Free trial: ' . ($row['interest'] ?: 'not sure yet');
    $row['message'] = trim('Inquiries per week: ' . ($row['volume'] ?: 'not said') . "\n" . ($row['message'] ?? ''));
}
$digits = preg_replace('/\D/', '', $row['phone']);
if ($row['name'] === '' || $row['company'] === '' || $row['city'] === '' || strlen($digits) < 10 || strlen($digits) > 15 || !$row['consent']) {
    sr_reply(422, ['ok' => false, 'error' => 'missing fields']);
}

$db = sr_db();
if (!$db) sr_reply(503, ['ok' => false, 'error' => 'not configured']);
if (sr_setting('form_open', '1') !== '1') sr_reply(503, ['ok' => false, 'error' => 'form paused']);

// Technical details kept with a request (disclosed on the privacy page and next to the form)
$ua = sr_ua((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
$clean = static fn($v, int $n) => preg_replace('/[^a-z0-9.\-\/]/i', '', sr_clean($v, $n)) ?: null;
$tech = [
    'ip' => sr_client_ip(), 'country' => sr_country(), 'device' => $ua['device'], 'browser' => $ua['browser'], 'os' => $ua['os'],
    'source' => sr_source((string) $clean($body['ref'] ?? '', 80)),
    'landing' => preg_match('/^\/[a-z0-9-]{0,40}$/', (string) ($body['landing'] ?? '')) ? $body['landing'] : null,
    'ref_host' => $clean($body['ref'] ?? '', 80),
    'sid' => sr_sid(),
];

try {
    // Flood guard: 5 requests per hour from one visitor, 200 per day from everyone
    if (sr_rate_blocked($db, 'contact', 8, 3600) || sr_rate_blocked($db, 'contact-all', 200, 86400, 'global')) {
        sr_reply(429, ['ok' => false, 'error' => 'too many requests']);
    }
    sr_rate_add($db, 'contact', 3600);
    sr_rate_add($db, 'contact-all', 86400, 'global');

    // Same person sending twice within 10 minutes: keep the first one, tell them it worked
    $dup = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE phone = ? AND company = ? AND created_at > ?');
    $dup->execute([$row['phone'], $row['company'], gmdate('Y-m-d H:i:s', time() - 600)]);
    if ((int) $dup->fetchColumn() > 0) sr_reply(200, ['ok' => true]);

    $now = sr_now();
    $db->prepare(
        'INSERT INTO contact_requests (created_at, updated_at, name, company, phone, city, team_size, interest, message, consent, status, ip, country, device, browser, os, source, landing, ref_host, sid)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$now, $now, $row['name'], $row['company'], $row['phone'], $row['city'], $row['team_size'], $row['interest'], $row['message'], 'new',
        $tech['ip'], $tech['country'], $tech['device'], $tech['browser'], $tech['os'], $tech['source'], $tech['landing'], $tech['ref_host'], $tech['sid']]);
    $db->prepare('INSERT INTO events (ts, vid, sid, path, name, label) VALUES (?, NULL, ?, ?, ?, NULL)')->execute([$now, $tech['sid'], $tech['landing'] ?: '/', 'form_sent']);
} catch (Throwable $e) {
    error_log('solarrequests contact: ' . $e->getMessage());
    sr_reply(502, ['ok' => false, 'error' => 'save failed']);
}

// Tell the owner right away. A mail problem must never make the visitor's request fail.
$lines = [
    ($isTrial ? 'A free trial request came in on solarrequests.com' : 'A new request came in on solarrequests.com'),
    '',
    'Name: ' . $row['name'],
    'Company: ' . $row['company'],
    'City: ' . $row['city'],
    'Phone: ' . $row['phone'],
    'WhatsApp: https://wa.me/' . sr_wa_number($row['phone']),
    'Team size: ' . ($row['team_size'] ?? '-'),
    'Interested in: ' . ($row['interest'] ?? '-'),
    '',
    'Message:',
    $row['message'] ?? '-',
    '',
    'Device: ' . $tech['device'] . ', ' . $tech['browser'] . ' on ' . $tech['os'] . ($tech['country'] ? ', country ' . $tech['country'] : ''),
    'Came from: ' . $tech['source'] . ($tech['ref_host'] ? ' (' . $tech['ref_host'] . ')' : '') . ', first page ' . ($tech['landing'] ?? '-'),
    '',
    'All requests: https://solarrequests.com/admin',
];
if (sr_setting('mail_instant', '1') === '1') sr_notify(($isTrial ? 'New FREE TRIAL request: ' : 'New request: ') . $row['company'] . ' (' . $row['city'] . ')', implode("\n", $lines));

sr_reply(200, ['ok' => true]);
