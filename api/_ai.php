<?php
// AI provider layer for the installer app and the demo.
// Talks to any OpenAI-compatible endpoint. Nothing is configured until the owner adds the settings:
//   AI_BASE_URL (e.g. https://api.example.com/v1), AI_API_KEY, AI_MODEL
// in the private config file outside public_html (or config.local.php). Until then every call returns not_connected.
if (!defined('SR_DB_LOADED') && !function_exists('sr_config')) { http_response_code(404); exit; }

// The key can come from the private settings file (preferred) or from the box in /admin (stored encrypted in the database).
const AI_DEFAULT_BASE = 'https://api.haimaker.ai/v1';
const AI_DEFAULT_MODEL = 'anthropic/claude-haiku-5-5';
function ai_box_key(): string {
    $raw = (string) sr_setting('ai_key_enc', '');
    if ($raw === '' || !function_exists('openssl_decrypt')) return '';
    $bin = base64_decode($raw, true);
    if ($bin === false || strlen($bin) < 29) return '';
    $k = hash('sha256', 'ai-key|' . sr_secret(), true);
    $plain = openssl_decrypt(substr($bin, 28), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr($bin, 0, 12), substr($bin, 12, 16));
    return is_string($plain) ? $plain : '';
}
function ai_box_save_key(string $plain): bool {
    if (!function_exists('openssl_encrypt')) return false;
    $k = hash('sha256', 'ai-key|' . sr_secret(), true);
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $k, OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) return false;
    sr_set('ai_key_enc', base64_encode($iv . $tag . $ct));
    return true;
}
function ai_cfg(): array {
    $c = sr_config();
    $key = (string) ($c['AI_API_KEY'] ?? '');
    if ($key === '') $key = ai_box_key();
    $base = rtrim((string) ($c['AI_BASE_URL'] ?? ''), '/');
    if ($base === '' && $key !== '') $base = AI_DEFAULT_BASE;
    $model = (string) ($c['AI_MODEL'] ?? '');
    if ($model === '') $model = (string) sr_setting('ai_model', '');
    if ($model === '' && $key !== '') $model = AI_DEFAULT_MODEL;
    return ['base' => $base, 'key' => $key, 'model' => $model, 'timeout' => (int) ($c['AI_TIMEOUT'] ?? 25)];
}
function ai_connected(): bool { $c = ai_cfg(); return $c['base'] !== '' && $c['key'] !== '' && $c['model'] !== ''; }
// One tiny request so the owner sees at once whether the key works. Never returns the key.
function ai_test(): array {
    if (!ai_connected()) return ['ok' => false, 'msg' => 'No key saved yet.'];
    $c = ai_cfg();
    $ch = curl_init($c['base'] . '/chat/completions');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_POSTFIELDS => json_encode(['model' => $c['model'], 'messages' => [['role' => 'user', 'content' => 'Reply with the single word: ready']], 'max_tokens' => 10]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $c['key']]]);
    $res = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($res === false) return ['ok' => false, 'msg' => 'Could not reach the provider (' . substr($err, 0, 100) . ').'];
    $j = json_decode((string) $res, true);
    if ($code >= 200 && $code < 300 && is_string($j['choices'][0]['message']['content'] ?? null)) {
        $u = $j['usage'] ?? [];
        return ['ok' => true, 'msg' => 'Working. Model ' . $c['model'] . ' answered (' . (int) ($u['prompt_tokens'] ?? 0) . ' tokens in, ' . (int) ($u['completion_tokens'] ?? 0) . ' out).'];
    }
    $why = is_array($j) ? (string) ($j['error']['message'] ?? $j['message'] ?? '') : '';
    return ['ok' => false, 'msg' => 'The provider answered HTTP ' . $code . ($why !== '' ? ': ' . substr(preg_replace('/\s+/', ' ', $why), 0, 160) : '') . '. Check the key and the model name.'];
}
function wa_connected(): bool { $c = sr_config(); return !empty($c['WA_TOKEN']) && !empty($c['WA_PHONE_ID']); }

function ai_usage(?PDO $db, int $companyId, string $kind, bool $ok, ?int $in = null, ?int $out = null, string $note = ''): void {
    if (!$db) return;
    try {
        $db->prepare('INSERT INTO ap_usage (ts, company_id, kind, ok, tokens_in, tokens_out, note) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([sr_now(), $companyId, substr($kind, 0, 12), $ok ? 1 : 0, $in, $out, substr($note, 0, 120)]);
    } catch (Throwable $e) { /* usage logging must never break a request */ }
}

/**
 * $messages: [['role' => 'system'|'user'|'assistant', 'content' => string|array], ...]
 * Returns ['ok' => bool, 'text' => string, 'error' => 'not_connected'|'failed'|'bad_reply'].
 */
function ai_chat(?PDO $db, int $companyId, string $kind, array $messages, int $maxTokens = 500): array {
    if (!ai_connected()) return ['ok' => false, 'text' => '', 'error' => 'not_connected'];
    $c = ai_cfg();
    $payload = json_encode(['model' => $c['model'], 'messages' => $messages, 'max_tokens' => $maxTokens, 'temperature' => 0.2]);
    $ch = curl_init($c['base'] . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $c['timeout'], CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $c['key']],
    ]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res === false || $code < 200 || $code >= 300) { ai_usage($db, $companyId, $kind, false, null, null, 'http ' . $code); return ['ok' => false, 'text' => '', 'error' => 'failed']; }
    $j = json_decode((string) $res, true);
    $text = $j['choices'][0]['message']['content'] ?? null;
    if (!is_string($text) || $text === '') { ai_usage($db, $companyId, $kind, false, null, null, 'empty'); return ['ok' => false, 'text' => '', 'error' => 'bad_reply']; }
    ai_usage($db, $companyId, $kind, true, $j['usage']['prompt_tokens'] ?? null, $j['usage']['completion_tokens'] ?? null);
    return ['ok' => true, 'text' => trim($text), 'error' => ''];
}

// The house rules that every drafted message must follow. Prices come only from the company's own rate sheet.
function ai_house_rules(): string {
    return "You draft WhatsApp replies for a solar installation company in Pakistan. A person at the company reads each draft, may edit it, and sends it from their own WhatsApp. Rules you must follow: "
        . "Write as the company, not as a bot. Never promise savings, payback, a zero bill, or DISCO approval or dates. "
        . "Never state a price unless it was given to you in the company rate sheet below. Never invent facts. "
        . "If the customer is angry, asks for a final price, a discount, a legal or technical decision, reply that a person from the team will call, and set needs_person to true. "
        . "Reply in the customer's language (Urdu in Roman script, or English). Keep it under 70 words. "
        . "Return JSON only: {\"reply\": string, \"needs_person\": boolean, \"fields\": {\"city\": string|null, \"disco\": string|null, \"monthly_bill\": number|null, \"sanctioned_kw\": number|null}}.";
}
