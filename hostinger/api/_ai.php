<?php
// AI provider layer for the installer app and the demo.
// Talks to any OpenAI-compatible endpoint. Nothing is configured until the owner adds the settings:
//   AI_BASE_URL (e.g. https://api.example.com/v1), AI_API_KEY, AI_MODEL
// in the private config file outside public_html (or config.local.php). Until then every call returns not_connected.
if (!defined('SR_DB_LOADED') && !function_exists('sr_config')) { http_response_code(404); exit; }

function ai_cfg(): array {
    $c = sr_config();
    return [
        'base' => rtrim((string) ($c['AI_BASE_URL'] ?? ''), '/'),
        'key' => (string) ($c['AI_API_KEY'] ?? ''),
        'model' => (string) ($c['AI_MODEL'] ?? ''),
        'timeout' => (int) ($c['AI_TIMEOUT'] ?? 25),
    ];
}
function ai_connected(): bool { $c = ai_cfg(); return $c['base'] !== '' && $c['key'] !== '' && $c['model'] !== ''; }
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
    return "You draft WhatsApp replies for a solar installation company in Pakistan. Rules you must follow: "
        . "Say you are an automatic assistant in the first message. Never promise savings, payback, a zero bill, or DISCO approval or dates. "
        . "Never state a price unless it was given to you in the company rate sheet below. Never invent facts. "
        . "If the customer is angry, asks for a final price, a discount, a legal or technical decision, reply that a person from the team will call, and set needs_person to true. "
        . "Reply in the customer's language (Urdu in Roman script, or English). Keep it under 70 words. "
        . "Return JSON only: {\"reply\": string, \"needs_person\": boolean, \"fields\": {\"city\": string|null, \"disco\": string|null, \"monthly_bill\": number|null, \"sanctioned_kw\": number|null}}.";
}
