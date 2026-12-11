<?php
// PHP version of api/contact.js for Hostinger: saves the contact form to Supabase.
require __DIR__ . '/_supabase.php';

header('Cache-Control: no-store');

function sr_reply(int $status, array $data): void {
    $wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    if ($wantsJson) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    } else {
        // Form posted without JavaScript: send the visitor back to a page
        header('Location: ' . (!empty($data['ok']) ? '/contact?sent=1' : '/contact?error=1'), true, 303);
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
    $body = json_decode(file_get_contents('php://input'), true);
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
    'consent' => ($body['consent'] ?? '') === 'yes' || ($body['consent'] ?? null) === true,
];
$digits = preg_replace('/\D/', '', $row['phone']);
if ($row['name'] === '' || $row['company'] === '' || $row['city'] === '' || strlen($digits) < 10 || strlen($digits) > 15 || !$row['consent']) {
    sr_reply(422, ['ok' => false, 'error' => 'missing fields']);
}

$cfg = sr_config();
if (empty($cfg['SUPABASE_URL']) || empty($cfg['SUPABASE_PUBLISHABLE_KEY'])) sr_reply(503, ['ok' => false, 'error' => 'not configured']);

$code = sr_post_json(rtrim($cfg['SUPABASE_URL'], '/') . '/rest/v1/contact_requests', $cfg['SUPABASE_PUBLISHABLE_KEY'], $row, ['Prefer: return=minimal']);
if ($code < 200 || $code >= 300) sr_reply(502, ['ok' => false, 'error' => 'save failed']);
sr_reply(200, ['ok' => true]);
