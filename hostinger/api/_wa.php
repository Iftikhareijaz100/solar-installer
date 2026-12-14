<?php
// WhatsApp link for each installer company, through a Whapi.Cloud channel (the client's spare number is scanned once).
// PILOT ROUTE ONLY. This is not the official Meta API: WhatsApp can ban a number that is linked this way.
// A company is only switched on after the owner has acknowledged that risk in writing (tick box in /admin).
// Replies are never sent on their own: the assistant writes a draft and a person on the client's team presses Send.
if (!function_exists('sr_config')) { http_response_code(404); exit; }

const WA_API = 'https://gate.whapi.cloud';

function wa_kv_get(PDO $db, int $cid, string $k): string {
    $st = $db->prepare('SELECT v FROM ap_kv WHERE company_id = ? AND k = ?'); $st->execute([$cid, $k]);
    $v = $st->fetchColumn();
    return $v === false ? '' : (string) $v;
}
function wa_kv_put(PDO $db, int $cid, string $k, string $v): void {
    $sql = sr_driver($db) === 'mysql'
        ? 'INSERT INTO ap_kv (company_id, k, v) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)'
        : 'INSERT INTO ap_kv (company_id, k, v) VALUES (?, ?, ?) ON CONFLICT(company_id, k) DO UPDATE SET v = excluded.v';
    $db->prepare($sql)->execute([$cid, $k, $v]);
}

// The channel token is stored encrypted and is never shown again.
function wa_token_save(PDO $db, int $cid, string $plain): bool {
    if (!function_exists('openssl_encrypt')) return false;
    $k = hash('sha256', 'wa-token|' . sr_secret(), true);
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $k, OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) return false;
    wa_kv_put($db, $cid, 'wa_token_enc', base64_encode($iv . $tag . $ct));
    return true;
}
function wa_token(PDO $db, int $cid): string {
    $raw = wa_kv_get($db, $cid, 'wa_token_enc');
    if ($raw === '' || !function_exists('openssl_decrypt')) return '';
    $bin = base64_decode($raw, true);
    if ($bin === false || strlen($bin) < 29) return '';
    $k = hash('sha256', 'wa-token|' . sr_secret(), true);
    $plain = openssl_decrypt(substr($bin, 28), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr($bin, 0, 12), substr($bin, 12, 16));
    return is_string($plain) ? $plain : '';
}

// Connected = token saved AND the company acknowledged the ban risk AND switched on from /admin.
function wa_ready(PDO $db, int $cid): bool {
    return $cid > 0 && wa_kv_get($db, $cid, 'wa_ack') === '1' && wa_kv_get($db, $cid, 'wa_on') === '1' && wa_token($db, $cid) !== '';
}
// Used by the pages of the installer app (the signed-in company id is set once in app.php).
function wa_connected(): bool {
    $cid = (int) ($GLOBALS['sr_cid'] ?? 0);
    $db = sr_db();
    return $db && $cid > 0 && wa_ready($db, $cid);
}

function wa_secret(PDO $db, int $cid, bool $rotate = false): string {
    $s = wa_kv_get($db, $cid, 'wa_secret');
    if ($s === '' || $rotate) { $s = bin2hex(random_bytes(16)); wa_kv_put($db, $cid, 'wa_secret', $s); }
    return $s;
}
function wa_secret_ok(PDO $db, int $cid, string $given): bool {
    $s = wa_kv_get($db, $cid, 'wa_secret');
    return $s !== '' && $given !== '' && hash_equals($s, $given);
}
function wa_webhook_url(PDO $db, int $cid): string { return 'https://solarrequests.com/api/wa.php?c=' . $cid . '&k=' . wa_secret($db, $cid); }

/** Sends one text through the company's channel. Returns ['ok' => bool, 'error' => string]. */
function wa_send(PDO $db, int $cid, string $phone, string $text): array {
    $token = wa_token($db, $cid);
    $to = sr_wa_number($phone);
    if ($token === '') return ['ok' => false, 'error' => 'not_connected'];
    if (strlen($to) < 11 || strlen($to) > 15) return ['ok' => false, 'error' => 'bad_number'];
    $ch = curl_init(((string) (sr_config()['WA_API'] ?? '') ?: WA_API) . '/messages/text'); // WA_API in the private config is for local tests only
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_POSTFIELDS => json_encode(['to' => $to, 'body' => mb_substr($text, 0, 4000)]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token]]);
    $res = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($res === false) return ['ok' => false, 'error' => 'unreachable'];
    $j = json_decode((string) $res, true);
    if ($code >= 200 && $code < 300 && is_array($j) && (!empty($j['sent']) || !empty($j['message']['id']))) return ['ok' => true, 'error' => ''];
    return ['ok' => false, 'error' => 'http_' . $code];
}

/**
 * Handles one webhook body from the channel. Logs each customer text, then (when the AI is connected) saves a draft reply for a person to approve.
 * Returns the number of customer messages stored.
 */
function wa_inbound(PDO $db, int $cid, array $payload): int {
    $co = ap_row($db, "SELECT id, name FROM ap_companies WHERE id = ? AND status <> 'paused'", [$cid]);
    if (!$co) return 0;
    $me = ['company_id' => $cid, 'company_name' => $co['name']];
    $stored = 0; $now = sr_now();
    foreach (array_slice((array) ($payload['messages'] ?? []), 0, 20) as $m) {
        if (!is_array($m) || !empty($m['from_me'])) continue;
        if (!preg_match('/^(\d{8,15})@s\.whatsapp\.net$/', (string) ($m['chat_id'] ?? ''), $mm)) continue; // single chats only: no groups, no status
        $num = $mm[1];
        $ext = substr((string) ($m['id'] ?? ''), 0, 80);
        if ($ext !== '' && (int) ap_val($db, 'SELECT COUNT(*) FROM ap_messages WHERE company_id = ? AND ext_id = ?', [$cid, $ext]) > 0) continue; // retry of a message we already have
        if ((int) ap_val($db, "SELECT COUNT(*) FROM ap_messages WHERE company_id = ? AND who = 'customer' AND ts > ?", [$cid, gmdate('Y-m-d H:i:s', time() - 3600)]) >= 150) break; // flood guard
        $isText = ($m['type'] ?? '') === 'text' && is_string($m['text']['body'] ?? null);
        $body = $isText ? sr_clean($m['text']['body'], 2000) : '(Sent a photo, voice note or file. Open WhatsApp to see it.)';
        if ($body === '') continue;

        $enq = null;
        foreach (ap_all($db, 'SELECT id, phone, name, city, disco, monthly_bill, sanctioned_kw FROM ap_enquiries WHERE company_id = ? AND phone IS NOT NULL ORDER BY updated_at DESC LIMIT 500', [$cid]) as $r) {
            if (sr_wa_number((string) $r['phone']) === $num) { $enq = $r; break; }
        }
        if (!$enq) {
            $name = sr_clean((string) ($m['from_name'] ?? ''), 80) ?: ('+' . $num);
            $db->prepare("INSERT INTO ap_enquiries (company_id, created_at, updated_at, name, phone, stage, needs_you, source) VALUES (?,?,?,?,?,'new',0,'whatsapp')")->execute([$cid, $now, $now, $name, '+' . $num]);
            $enq = ap_row($db, 'SELECT id, phone, name, city, disco, monthly_bill, sanctioned_kw FROM ap_enquiries WHERE id = ?', [(int) $db->lastInsertId()]);
            ap_log($db, $cid, 'reply', 'New customer on WhatsApp: ' . $name);
        }
        $db->prepare("INSERT INTO ap_messages (company_id, enquiry_id, ts, who, body, state, ext_id) VALUES (?,?,?,?,?,'logged',?)")->execute([$cid, (int) $enq['id'], $now, 'customer', $body, $ext !== '' ? $ext : null]);
        $db->prepare('UPDATE ap_enquiries SET updated_at = ? WHERE id = ? AND company_id = ?')->execute([$now, (int) $enq['id'], $cid]);
        $stored++;

        if (!$isText) { $db->prepare('UPDATE ap_enquiries SET needs_you = 1 WHERE id = ? AND company_id = ?')->execute([(int) $enq['id'], $cid]); continue; }
        if (!ai_connected()) continue;
        if ((int) ap_val($db, "SELECT COUNT(*) FROM ap_messages WHERE company_id = ? AND enquiry_id = ? AND state = 'draft'", [$cid, (int) $enq['id']]) > 0) continue; // one waiting draft per customer
        if ((int) ap_val($db, "SELECT COUNT(*) FROM ap_usage WHERE company_id = ? AND kind = 'draft' AND ts > ?", [$cid, gmdate('Y-m-d H:i:s', time() - 3600)]) >= 40) continue; // cost guard
        $res = ap_draft($db, $me, $body, $enq);
        if (!$res['ok']) { $db->prepare('UPDATE ap_enquiries SET needs_you = 1 WHERE id = ? AND company_id = ?')->execute([(int) $enq['id'], $cid]); continue; }
        $db->prepare("INSERT INTO ap_messages (company_id, enquiry_id, ts, who, body, state) VALUES (?,?,?,?,?,'draft')")->execute([$cid, (int) $enq['id'], sr_now(), 'team', $res['reply']]);
        if ($res['needs_person']) $db->prepare('UPDATE ap_enquiries SET needs_you = 1 WHERE id = ? AND company_id = ?')->execute([(int) $enq['id'], $cid]);
        ap_log($db, $cid, 'reply', 'Drafted a reply for ' . $enq['name'] . ' and held it for your OK');
    }
    return $stored;
}
