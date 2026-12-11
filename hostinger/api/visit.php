<?php
// PHP version of api/visit.js for Hostinger: anonymous visit counter (page path + date only).
require __DIR__ . '/_supabase.php';

header('Cache-Control: no-store');
http_response_code(204);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') exit;
$cfg = sr_config();
if (empty($cfg['SUPABASE_URL']) || empty($cfg['SUPABASE_PUBLISHABLE_KEY'])) exit;
if (preg_match('/bot|crawl|spider|slurp|preview|lighthouse|headless|facebookexternalhit|whatsapp|curl|wget/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) exit;

$data = json_decode(file_get_contents('php://input'), true);
$path = is_array($data) ? (string) ($data['path'] ?? '') : '';
$path = rtrim($path, '/') ?: '/';
if (!preg_match('/^\/[a-z0-9-]{0,40}$/', $path)) exit;

sr_post_json(rtrim($cfg['SUPABASE_URL'], '/') . '/rest/v1/rpc/count_visit', $cfg['SUPABASE_PUBLISHABLE_KEY'], ['p_path' => $path]);
