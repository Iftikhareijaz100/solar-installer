<?php
// Shared helpers for the Hostinger PHP endpoints.
// Settings live OUTSIDE public_html, in ../../solarrequests-config.php (never in Git):
//   <?php return ['SUPABASE_URL' => 'https://<ref>.supabase.co', 'SUPABASE_PUBLISHABLE_KEY' => '...'];

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === '_supabase.php') { http_response_code(404); exit; }

function sr_config(): array {
    $file = dirname(__DIR__, 2) . '/solarrequests-config.php';
    if (!is_file($file)) return [];
    $c = include $file;
    return is_array($c) ? $c : [];
}

function sr_post_json(string $url, string $key, array $payload, array $extraHeaders = []): int {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => array_merge([
            'apikey: ' . $key,
            'Authorization: Bearer ' . $key,
            'Content-Type: application/json',
        ], $extraHeaders),
        CURLOPT_POSTFIELDS => json_encode($payload),
    ]);
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

function sr_clean($v, int $max): string {
    if (!is_string($v)) return '';
    $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $v);
    return mb_substr(trim($v), 0, $max);
}
