<?php
// Reads a photo of an electricity bill and proposes values for an enquiry. The owner checks and applies them.
// Nothing is stored from the photo itself: it is shrunk in memory (which also drops GPS data), sent once, and discarded.
// Only these fields are read: DISCO, billing month, units, amount payable, sanctioned load, tariff. Not the name, address, reference or meter number.
if (!function_exists('sr_config')) { http_response_code(404); exit; }

const AP_BILL_MAX_BYTES = 8 * 1024 * 1024;

/** Returns ['ok'=>bool, 'error'=>string, 'data'=>array] */
function ap_bill_read(PDO $db, int $cid, array $file): array {
    $fail = fn(string $m) => ['ok' => false, 'error' => $m, 'data' => []];
    if (!ai_connected()) return $fail('The AI connection is not switched on yet.');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) return $fail('No photo came through. Choose a photo and try again.');
    if ((int) $file['size'] > AP_BILL_MAX_BYTES) return $fail('That photo is too large. Use one under 8 MB.');
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return $fail('Use a photo or screenshot (JPG, PNG or WebP). PDFs are not supported yet.');
    $src = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']), IMAGETYPE_PNG => @imagecreatefrompng($file['tmp_name']), default => @imagecreatefromwebp($file['tmp_name']) };
    if (!$src) return $fail('That image could not be opened.');
    [$w, $h] = [imagesx($src), imagesy($src)];
    $scale = min(1.0, 1600 / max($w, $h));
    $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
    ob_start(); imagejpeg($dst, null, 82); $jpg = (string) ob_get_clean();
    imagedestroy($src); imagedestroy($dst);
    if ($jpg === '') return $fail('That image could not be prepared.');

    $discos = implode(', ', array_filter(AP_DISCOS, fn($d) => $d !== 'Other'));
    $sys = 'You read photos of Pakistani household or shop electricity bills for a solar installer. Return JSON only, no other text: '
        . '{"is_bill": boolean, "disco": string|null, "billing_month": string|null, "units": number|null, "amount_payable": number|null, "sanctioned_kw": number|null, "tariff": string|null, "unclear": [string]}. '
        . 'disco must be one of: ' . $discos . ' (or null). units is the units consumed this month. amount_payable is the total payable within the due date, in rupees, digits only. '
        . 'sanctioned_kw is the sanctioned or connected load printed on the bill (often next to LOAD), in kW. '
        . 'Use null for anything you cannot read clearly. Never guess or calculate a value that is not printed. List in "unclear" every field you set to null or are unsure about. '
        . 'If the image is not an electricity bill, set is_bill to false. Do not output names, addresses, reference numbers or meter numbers.';
    $r = ai_chat($db, $cid, 'bill', [
        ['role' => 'system', 'content' => $sys],
        ['role' => 'user', 'content' => [
            ['type' => 'text', 'text' => 'Read this bill.'],
            ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,' . base64_encode($jpg)]],
        ]],
    ], 350);
    if (!$r['ok']) return $fail($r['error'] === 'not_connected' ? 'The AI connection is not switched on yet.' : 'The AI service could not read the photo just now. Try again in a minute.');
    $txt = $r['text'];
    if (!preg_match('/\{.*\}/s', $txt, $m)) return $fail('The reply could not be understood. Try a clearer photo.');
    $j = json_decode($m[0], true);
    if (!is_array($j)) return $fail('The reply could not be understood. Try a clearer photo.');
    if (empty($j['is_bill'])) return $fail('That does not look like an electricity bill. Try another photo.');

    $num = function ($v, float $min, float $max) { if (is_string($v)) $v = (float) preg_replace('/[^0-9.]/', '', $v); return (is_int($v) || is_float($v)) && $v >= $min && $v <= $max ? $v : null; };
    $disco = is_string($j['disco'] ?? null) && in_array($j['disco'], AP_DISCOS, true) && $j['disco'] !== 'Other' ? $j['disco'] : null;
    $data = [
        'disco' => $disco,
        'month' => is_string($j['billing_month'] ?? null) ? sr_clean($j['billing_month'], 24) : null,
        'units' => ($u = $num($j['units'] ?? null, 0, 30000)) !== null ? (int) round($u) : null,
        'amount' => ($a = $num($j['amount_payable'] ?? null, 0, 5000000)) !== null ? (int) round($a) : null,
        'kw' => ($k = $num($j['sanctioned_kw'] ?? null, 0.5, 500)) !== null ? round($k, 1) : null,
        'tariff' => is_string($j['tariff'] ?? null) ? sr_clean($j['tariff'], 16) : null,
    ];
    if ($data['disco'] === null && $data['units'] === null && $data['amount'] === null && $data['kw'] === null) return $fail('I could not read any value from that photo. Try a sharper, straight-on photo with the whole bill in view.');
    return ['ok' => true, 'error' => '', 'data' => $data];
}

function ap_bill_card(PDO $db, string $csrf, array $e): string {
    $id = (int) $e['id'];
    $out = '<div class="card" style="margin-top:1rem"><h2>Read a bill photo</h2>';
    $res = $_SESSION['bill_out'][$id] ?? null;
    if ($res) {
        unset($_SESSION['bill_out'][$id]);
        $d = $res;
        $bits = [];
        if ($d['month']) $bits[] = h($d['month']);
        if ($d['units'] !== null) $bits[] = (int) $d['units'] . ' units';
        if ($d['tariff']) $bits[] = 'tariff ' . h($d['tariff']);
        $out .= '<p class="muted" style="margin-bottom:.6rem">This is what I read from the photo' . ($bits ? ' (' . implode(', ', $bits) . ')' : '') . '. Check it against the bill, fix anything that is wrong, then press Use these. Empty boxes are things I could not read.</p>'
            . ap_form($csrf, 'bill_apply',
                '<div class="formrow"><label class="f">DISCO<select name="disco"><option value="">Not known</option>' . ap_opts(AP_DISCOS, (string) $d['disco']) . '</select></label>'
                . '<label class="f">Bill amount (Rs)<input type="number" name="monthly_bill" min="0" value="' . h($d['amount']) . '"></label></div>'
                . '<div class="formrow" style="margin-top:.6rem"><label class="f">Sanctioned load (kW)<input type="number" step="0.1" name="sanctioned_kw" min="0" value="' . h($d['kw']) . '"></label>'
                . '<label class="f">Units this month<input type="number" name="units" min="0" value="' . h($d['units']) . '"></label></div>'
                . '<input type="hidden" name="month" value="' . h($d['month']) . '"><div class="rowbtns" style="margin-top:.8rem"><button class="btn" type="submit">Use these</button></div>', ['id' => $id]);
    } else {
        $out .= '<p class="muted" style="margin-bottom:.6rem">Upload the customer\'s bill photo and I will read the DISCO, amount, units and sanctioned load for you to check. The photo is not kept.</p>';
        if (!ai_connected()) $out .= '<p class="notice">The AI connection is not switched on yet, so this does not work yet.</p>';
        else $out .= '<form method="post" enctype="multipart/form-data">' . ap_hidden($csrf, 'bill_read', ['id' => $id])
            . '<label class="f">Bill photo<input type="file" name="bill" accept="image/*" required></label><div class="rowbtns" style="margin-top:.8rem"><button class="btn ink" type="submit">Read this bill</button></div></form>';
    }
    return $out . '</div>';
}
