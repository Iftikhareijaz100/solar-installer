<?php
// Owner admin: sign-in (password + emailed code for new devices), actions and page router.
// Pages and styles live in _adm_views.php and _adm_layout.php.
declare(strict_types=1);
define('SR_ADMIN', 1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_adm_layout.php';
require __DIR__ . '/_adm_views.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

const ADM_IDLE = 1800;          // sign out after 30 minutes without activity
const ADM_MAX = 43200;          // and after 12 hours in total
const ADM_CODE_TTL = 600;       // emailed code is valid for 10 minutes

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name($https ? '__Host-sr' : 'sr_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

$db = sr_db();
$ip = sr_client_ip();
$ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
$uaHash = hash('sha256', $ua);

function adm_redirect(string $to = '/admin') { header('Location: ' . $to, true, 303); exit; }
function adm_log(PDO $db, string $event, bool $ok = true, string $note = ''): void {
    try {
        $db->prepare('INSERT INTO admin_log (ts, event, ok, ip, ua, note) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([sr_now(), $event, $ok ? 1 : 0, sr_client_ip(), substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160), substr($note, 0, 160)]);
    } catch (Throwable $e) { /* logging must never block the page */ }
}
function adm_hash(): string { return (string) (sr_setting('admin_hash') ?: (sr_config()['ADMIN_HASH'] ?? '')); }
function adm_code_hash(string $code): string { return hash_hmac('sha256', $code, sr_secret() . '|code'); }
function adm_dev_hash(string $tok): string { return hash('sha256', $tok . '|' . sr_secret()); }
function adm_ips(?string $csv): array { return array_values(array_filter(explode(',', (string) $csv))); }
function adm_trusted(PDO $db, string $ip): ?array {
    $tok = (string) ($_COOKIE['sr_dev'] ?? '');
    if (!preg_match('/^[a-f0-9]{48}$/', $tok)) return null;
    $st = $db->prepare('SELECT * FROM admin_devices WHERE token_hash = ? AND revoked = 0');
    $st->execute([adm_dev_hash($tok)]);
    $dev = $st->fetch();
    if (!$dev) return null;
    return in_array($ip, adm_ips($dev['ips']), true) ? $dev : null;
}
function adm_set_cookie(string $name, string $value, int $days, bool $httponly, bool $https): void {
    setcookie($name, $value, ['expires' => time() + 86400 * $days, 'path' => '/', 'secure' => $https, 'httponly' => $httponly, 'samesite' => 'Strict']);
}
function adm_label(string $ua): string { $a = sr_ua($ua); return $a['browser'] . ' on ' . $a['os'] . ' (' . $a['device'] . ')'; }
function adm_fail_msg(string $m): void { $_SESSION['flash_err'] = $m; }

if (!$db) { http_response_code(503); adm_page_login('The database is not set up yet.', 'pw'); exit; }

$now = time();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $method === 'POST' ? (string) ($_POST['action'] ?? '') : '';
$epoch = (string) sr_setting('session_epoch', '0');

// ---------------------------------------------------------------- is this session signed in?
$authed = false;
if (($_SESSION['stage'] ?? '') === 'auth') {
    $ok = ($_SESSION['uah'] ?? '') === $uaHash
        && ($_SESSION['epoch'] ?? '') === $epoch
        && $now - (int) ($_SESSION['last'] ?? 0) < ADM_IDLE
        && $now - (int) ($_SESSION['born'] ?? 0) < ADM_MAX;
    if ($ok && ($_SESSION['ip'] ?? '') !== $ip) {
        // Network changed in the middle of a session (mobile data): only allowed if this device already trusts the new address
        $ok = adm_trusted($db, $ip) !== null;
        if ($ok) $_SESSION['ip'] = $ip;
    }
    if ($ok) { $authed = true; $_SESSION['last'] = $now; }
    else { adm_log($db, 'session_end', true, 'expired or changed'); $_SESSION = []; session_regenerate_id(true); }
}

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$csrf = (string) $_SESSION['csrf'];
$flashErr = (string) ($_SESSION['flash_err'] ?? ''); $flashOk = (string) ($_SESSION['flash_ok'] ?? '');
unset($_SESSION['flash_err'], $_SESSION['flash_ok']);

// ---------------------------------------------------------------- sign-in steps
if (!$authed) {
    $stage = (string) ($_SESSION['stage'] ?? 'pw');
    if ($method === 'POST') {
        if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) { adm_fail_msg('The page expired. Please try again.'); adm_redirect(); }

        if ($action === 'login') {
            $blocked = sr_rate_blocked($db, 'login', 5, 900) || sr_rate_blocked($db, 'login-all', 40, 3600, 'global');
            $hash = adm_hash();
            $pw = (string) ($_POST['password'] ?? '');
            if ($blocked) {
                adm_log($db, 'login_blocked', false);
                adm_fail_msg('Too many attempts. Wait 15 minutes and try again.');
                adm_redirect();
            }
            if ($hash !== '' && strlen($pw) <= 200 && password_verify($pw, $hash)) {
                $_SESSION = ['csrf' => $csrf];
                session_regenerate_id(true);
                $dev = adm_trusted($db, $ip);
                if ($dev) {
                    $db->prepare('UPDATE admin_devices SET last_seen = ? WHERE id = ?')->execute([sr_now(), $dev['id']]);
                    $_SESSION += ['stage' => 'auth', 'uah' => $uaHash, 'ip' => $ip, 'born' => $now, 'last' => $now, 'epoch' => $epoch];
                    adm_set_cookie('sr_me', '1', 400, false, $https);
                    adm_log($db, 'login_ok', true, 'trusted device');
                    adm_redirect();
                }
                $_SESSION['stage'] = 'code';
                $_SESSION['pw_ok_at'] = $now;
                adm_log($db, 'password_ok', true, 'new device or address');
                adm_send_code($db, $ip, $ua);
                adm_redirect();
            }
            sr_rate_add($db, 'login', 900);
            sr_rate_add($db, 'login-all', 3600, 'global');
            adm_log($db, 'login_fail', false);
            usleep(400000);
            // Warn the owner when someone keeps guessing
            $st = $db->prepare("SELECT COUNT(*) FROM admin_log WHERE event = 'login_fail' AND ts > ?");
            $st->execute([gmdate('Y-m-d H:i:s', $now - 900)]);
            if ((int) $st->fetchColumn() === 3) {
                sr_notify('SolarRequests admin: repeated wrong passwords',
                    "Three wrong passwords were entered on the admin page in the last 15 minutes.\nLatest address: $ip\nIf this was not you, nothing more is needed: the page locks after 5 tries and a code is needed anyway from a new device.\n");
            }
            adm_fail_msg('That password is not right.');
            adm_redirect();
        }

        if ($action === 'verify' && $stage === 'code' && $now - (int) ($_SESSION['pw_ok_at'] ?? 0) < ADM_CODE_TTL * 2) {
            $code = preg_replace('/\D/', '', (string) ($_POST['code'] ?? '')) ?? '';
            $sess = hash('sha256', session_id());
            $st = $db->prepare('SELECT * FROM admin_codes WHERE sess = ? AND used = 0 ORDER BY id DESC LIMIT 1');
            $st->execute([$sess]);
            $row = $st->fetch();
            if (!$row || strtotime($row['expires'] . ' UTC') < $now || (int) $row['attempts'] >= 5) {
                adm_log($db, 'code_expired', false);
                $_SESSION = ['csrf' => $csrf, 'stage' => 'pw'];
                adm_fail_msg('That code expired or was tried too many times. Sign in again to get a new one.');
                adm_redirect();
            }
            $db->prepare('UPDATE admin_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$row['id']]);
            if (strlen($code) === 6 && hash_equals($row['code_hash'], adm_code_hash($code))) {
                $db->prepare('UPDATE admin_codes SET used = 1 WHERE id = ?')->execute([$row['id']]);
                // Register this device and this address
                $tok = bin2hex(random_bytes(24));
                $cur = adm_trusted_device_any($db);
                if ($cur) {
                    $ips = adm_ips($cur['ips']); if (!in_array($ip, $ips, true)) $ips[] = $ip;
                    $db->prepare('UPDATE admin_devices SET ips = ?, last_seen = ? WHERE id = ?')->execute([implode(',', array_slice($ips, -12)), sr_now(), $cur['id']]);
                    $tok = (string) $_COOKIE['sr_dev'];
                } else {
                    $db->prepare('INSERT INTO admin_devices (token_hash, label, ips, created_at, last_seen, revoked) VALUES (?, ?, ?, ?, ?, 0)')
                        ->execute([adm_dev_hash($tok), adm_label($ua), $ip, sr_now(), sr_now()]);
                }
                adm_set_cookie('sr_dev', $tok, 400, true, $https);
                adm_set_cookie('sr_me', '1', 400, false, $https);
                $_SESSION = ['csrf' => $csrf];
                session_regenerate_id(true);
                $_SESSION += ['stage' => 'auth', 'uah' => $uaHash, 'ip' => $ip, 'born' => $now, 'last' => $now, 'epoch' => $epoch];
                adm_log($db, 'device_registered', true, adm_label($ua));
                sr_notify('SolarRequests admin: new device signed in',
                    "A new device was added to your admin page.\nDevice: " . adm_label($ua) . "\nAddress: $ip\nTime: " . sr_local_time(sr_now()) . " (Pakistan)\n\nIf this was not you, open Security in the admin and press \"Sign out everywhere\", then change the password.\n");
                adm_redirect();
            }
            adm_log($db, 'code_fail', false);
            usleep(300000);
            adm_fail_msg('That code is not right.');
            adm_redirect();
        }

        if ($action === 'resend' && $stage === 'code') {
            if (sr_rate_blocked($db, 'code', 3, 900)) { adm_fail_msg('Too many codes requested. Wait a few minutes.'); adm_redirect(); }
            adm_send_code($db, $ip, $ua);
            $_SESSION['flash_ok'] = 'A new code is on its way.';
            adm_redirect();
        }
        if ($action === 'cancel') { $_SESSION = ['csrf' => $csrf, 'stage' => 'pw']; adm_redirect(); }
        adm_redirect();
    }
    http_response_code(200);
    if ($stage === 'code' && $now - (int) ($_SESSION['pw_ok_at'] ?? 0) < ADM_CODE_TTL * 2) adm_page_login($flashErr, 'code', $flashOk, $csrf, adm_mask(sr_alert_email()));
    else adm_page_login($flashErr, 'pw', $flashOk, $csrf);
    exit;
}

function adm_trusted_device_any(PDO $db): ?array {
    $tok = (string) ($_COOKIE['sr_dev'] ?? '');
    if (!preg_match('/^[a-f0-9]{48}$/', $tok)) return null;
    $st = $db->prepare('SELECT * FROM admin_devices WHERE token_hash = ? AND revoked = 0');
    $st->execute([adm_dev_hash($tok)]);
    return $st->fetch() ?: null;
}
function adm_mask(string $e): string {
    if (!str_contains($e, '@')) return '';
    [$u, $d] = explode('@', $e, 2);
    return substr($u, 0, 2) . str_repeat('•', max(2, strlen($u) - 2)) . '@' . $d;
}
function adm_send_code(PDO $db, string $ip, string $ua): void {
    if (sr_rate_blocked($db, 'code', 3, 900)) return;
    sr_rate_add($db, 'code', 900);
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $db->prepare('UPDATE admin_codes SET used = 1 WHERE sess = ?')->execute([hash('sha256', session_id())]);
    $db->prepare('INSERT INTO admin_codes (ts, code_hash, expires, attempts, used, sess) VALUES (?, ?, ?, 0, 0, ?)')
        ->execute([sr_now(), adm_code_hash($code), gmdate('Y-m-d H:i:s', time() + ADM_CODE_TTL), hash('sha256', session_id())]);
    $sent = sr_notify('Your SolarRequests admin code: ' . $code,
        "Your sign-in code is $code\n\nIt works once and expires in 10 minutes.\nRequested from: " . adm_label($ua) . "\nAddress: $ip\nTime: " . sr_local_time(sr_now()) . " (Pakistan)\n\nIf you did not try to sign in, ignore this email. Nobody can sign in without both your password and this code.\n");
    adm_log($db, 'code_sent', $sent, $sent ? '' : 'mail failed');
}

// ---------------------------------------------------------------- signed in: actions
$page = preg_match('/^[a-z]+$/', (string) ($_GET['v'] ?? '')) ? (string) $_GET['v'] : 'overview';

if ($method === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) { adm_fail_msg('The page expired. Please try again.'); adm_redirect('/admin?v=' . $page); }
    $back = '/admin?v=' . (preg_match('/^[a-z]+$/', (string) ($_POST['back'] ?? '')) ? $_POST['back'] : 'overview');
    $id = (int) ($_POST['id'] ?? 0);

    switch ($action) {
        case 'logout':
            adm_log($db, 'logout');
            $_SESSION = []; session_regenerate_id(true);
            adm_redirect();
        case 'status':
            $s = (string) ($_POST['status'] ?? '');
            if (isset(SR_STATUSES[$s]) && $id > 0) $db->prepare('UPDATE contact_requests SET status = ?, updated_at = ? WHERE id = ?')->execute([$s, sr_now(), $id]);
            adm_redirect($back . '#r' . $id);
        case 'note':
            if ($id > 0) $db->prepare('UPDATE contact_requests SET note = ?, updated_at = ? WHERE id = ?')->execute([sr_clean($_POST['note'] ?? '', 500) ?: null, sr_now(), $id]);
            $_SESSION['flash_ok'] = 'Note saved.';
            adm_redirect($back . '#r' . $id);
        case 'delete':
            if ($id > 0 && ($_POST['confirm'] ?? '') === 'yes') {
                $db->prepare('DELETE FROM contact_requests WHERE id = ?')->execute([$id]);
                adm_log($db, 'lead_deleted', true, "id $id");
                $_SESSION['flash_ok'] = 'Request deleted.';
            } else adm_fail_msg('Tick the box to confirm deleting.');
            adm_redirect($back);
        case 'lead_add':
        case 'lead_edit':
            $d = ['name' => sr_clean($_POST['name'] ?? '', 80), 'company' => sr_clean($_POST['company'] ?? '', 120), 'phone' => sr_clean($_POST['phone'] ?? '', 20), 'city' => sr_clean($_POST['city'] ?? '', 60),
                  'team_size' => sr_clean($_POST['team_size'] ?? '', 40) ?: null, 'interest' => sr_clean($_POST['interest'] ?? '', 60) ?: null, 'message' => sr_clean($_POST['message'] ?? '', 2000) ?: null];
            $digits = preg_replace('/\D/', '', $d['phone']);
            if ($d['name'] === '' || $d['company'] === '' || $d['city'] === '' || strlen($digits) < 10 || strlen($digits) > 15) { adm_fail_msg('Name, company, city and a valid phone number are needed.'); adm_redirect($back); }
            if ($action === 'lead_edit' && $id > 0) {
                $db->prepare('UPDATE contact_requests SET name = ?, company = ?, phone = ?, city = ?, team_size = ?, interest = ?, message = ?, updated_at = ? WHERE id = ?')
                   ->execute([$d['name'], $d['company'], $d['phone'], $d['city'], $d['team_size'], $d['interest'], $d['message'], sr_now(), $id]);
                $_SESSION['flash_ok'] = 'Changes saved.';
            } else {
                $src = in_array($_POST['source'] ?? '', ['whatsapp', 'call', 'referral', 'direct'], true) ? $_POST['source'] : 'direct';
                $fu = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_POST['follow_up'] ?? '')) ? $_POST['follow_up'] : null;
                $now2 = sr_now();
                $db->prepare('INSERT INTO contact_requests (created_at, updated_at, name, company, phone, city, team_size, interest, message, consent, status, note, source, follow_up) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)')
                   ->execute([$now2, $now2, $d['name'], $d['company'], $d['phone'], $d['city'], $d['team_size'], $d['interest'], $d['message'], 'new', sr_clean($_POST['note'] ?? '', 500) ?: null, $src, $fu]);
                $id = (int) $db->lastInsertId();
                adm_log($db, 'lead_added', true, "id $id");
                $_SESSION['flash_ok'] = 'Request added.';
            }
            adm_redirect($back . '&open=' . $id . '#r' . $id);
        case 'follow':
            if ($id > 0) {
                $fu = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_POST['follow_up'] ?? '')) ? $_POST['follow_up'] : null;
                if (!empty($_POST['star'])) $db->prepare('UPDATE contact_requests SET starred = 1 - starred WHERE id = ?')->execute([$id]);
                else { $db->prepare('UPDATE contact_requests SET follow_up = ?, updated_at = ? WHERE id = ?')->execute([$fu, sr_now(), $id]); $_SESSION['flash_ok'] = $fu ? 'Follow-up date set.' : 'Follow-up date cleared.'; }
            }
            adm_redirect($back . '&open=' . $id . '#r' . $id);
        case 'bulk':
            $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn($n) => $n > 0));
            $op = (string) ($_POST['op'] ?? '');
            if (!$ids || $op === '') { adm_fail_msg('Select at least one request and an action.'); adm_redirect($back); }
            $in = implode(',', array_fill(0, count($ids), '?'));
            if (str_starts_with($op, 'status:') && isset(SR_STATUSES[substr($op, 7)])) $db->prepare("UPDATE contact_requests SET status = ?, updated_at = ? WHERE id IN ($in)")->execute(array_merge([substr($op, 7), sr_now()], $ids));
            elseif ($op === 'star' || $op === 'unstar') $db->prepare("UPDATE contact_requests SET starred = ? WHERE id IN ($in)")->execute(array_merge([$op === 'star' ? 1 : 0], $ids));
            elseif ($op === 'delete') { $db->prepare("DELETE FROM contact_requests WHERE id IN ($in)")->execute($ids); adm_log($db, 'lead_deleted', true, count($ids) . ' requests'); }
            $_SESSION['flash_ok'] = 'Done for ' . count($ids) . ' request' . (count($ids) > 1 ? 's' : '') . '.';
            adm_redirect($back);
        case 'notice':
            $txt = sr_clean($_POST['notice_text'] ?? '', 140);
            $lnk = trim(sr_clean($_POST['notice_link'] ?? '', 200));
            if ($lnk !== '' && !preg_match('#^(https://[^\s]+|/[a-z0-9/_\-?=&.]*)$#i', $lnk)) { adm_fail_msg('The button link must start with https:// or /.'); adm_redirect('/admin?v=settings'); }
            sr_set('notice_text', $txt); sr_set('notice_link', $lnk); sr_set('notice_link_label', sr_clean($_POST['notice_link_label'] ?? '', 24));
            sr_set('notice_on', (!empty($_POST['notice_on']) && $txt !== '') ? '1' : '0');
            adm_log($db, 'notice', true, !empty($_POST['notice_on']) ? 'on' : 'off');
            $_SESSION['flash_ok'] = 'Site notice saved. It appears on the website within a minute.';
            adm_redirect('/admin?v=settings');
        case 'settings':
            sr_set('form_open', !empty($_POST['form_open']) ? '1' : '0');
            sr_set('mail_instant', !empty($_POST['mail_instant']) ? '1' : '0');
            sr_set('mail_daily', !empty($_POST['mail_daily']) ? '1' : '0');
            $days = max(14, min(365, (int) ($_POST['keep_days'] ?? 90)));
            sr_set('keep_days', (string) $days);
            sr_set('track_on', !empty($_POST['track_on']) ? '1' : '0');
            adm_log($db, 'settings', true, 'form=' . (!empty($_POST['form_open']) ? 'on' : 'off'));
            $_SESSION['flash_ok'] = 'Settings saved.';
            adm_redirect('/admin?v=settings');
        case 'company_add':
            $cn = sr_clean($_POST['name'] ?? '', 120); $em = strtolower(sr_clean($_POST['email'] ?? '', 120)); $on = sr_clean($_POST['owner'] ?? '', 80);
            if ($cn === '' || $on === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) { adm_fail_msg('Add the company, the owner and a valid email.'); adm_redirect($back); }
            $dupq = $db->prepare('SELECT COUNT(*) FROM ap_users WHERE email = ?'); $dupq->execute([$em]);
            if ((int) $dupq->fetchColumn() > 0) { adm_fail_msg('That email already has a login.'); adm_redirect($back); }
            $db->prepare('INSERT INTO ap_companies (created_at, name, city, status, trial_ends) VALUES (?,?,?,?,?)')->execute([sr_now(), $cn, sr_clean($_POST['city'] ?? '', 60) ?: null, 'trial', date('Y-m-d', strtotime('+14 days'))]);
            $newId = (int) $db->lastInsertId();
            $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'; $tmp = ''; for ($i = 0; $i < 14; $i++) $tmp .= $chars[random_int(0, strlen($chars) - 1)];
            $db->prepare('INSERT INTO ap_users (company_id, email, name, pass_hash, role, must_change, created_at) VALUES (?,?,?,?,?,?,?)')->execute([$newId, $em, $on, password_hash($tmp, PASSWORD_BCRYPT), 'owner', 1, sr_now()]);
            adm_log($db, 'company_added', true, $cn);
            $_SESSION['new_company_pw'] = [$em, $tmp];
            adm_redirect($back);
        case 'company_extend':
            if ($id > 0) $db->prepare('UPDATE ap_companies SET trial_ends = ?, status = ? WHERE id = ?')->execute([date('Y-m-d', strtotime('+7 days')), 'trial', $id]);
            $_SESSION['flash_ok'] = 'Trial now ends in 7 days.'; adm_redirect($back);
        case 'company_status':
            $to = ($_POST['to'] ?? '') === 'paused' ? 'paused' : 'active';
            if ($id > 0) $db->prepare('UPDATE ap_companies SET status = ? WHERE id = ?')->execute([$to, $id]);
            $_SESSION['flash_ok'] = 'Company ' . $to . '.'; adm_redirect($back);
        case 'company_reset':
            $q = $db->prepare("SELECT id, email FROM ap_users WHERE company_id = ? AND role = 'owner' ORDER BY id LIMIT 1"); $q->execute([$id]); $ow = $q->fetch();
            if ($ow) {
                $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'; $tmp = ''; for ($i = 0; $i < 14; $i++) $tmp .= $chars[random_int(0, strlen($chars) - 1)];
                $db->prepare('UPDATE ap_users SET pass_hash = ?, must_change = 1 WHERE id = ?')->execute([password_hash($tmp, PASSWORD_BCRYPT), $ow['id']]);
                adm_log($db, 'company_reset', true, 'user ' . $ow['id']);
                $_SESSION['new_company_pw'] = [$ow['email'], $tmp];
            }
            adm_redirect($back);
        case 'ai_save':
            require_once __DIR__ . '/_ai.php';
            $k = trim((string) ($_POST['ai_key'] ?? ''));
            $m = trim((string) ($_POST['ai_model'] ?? ''));
            if ($m !== '' && !preg_match('#^[A-Za-z0-9._:/\-]{3,80}$#', $m)) { adm_fail_msg('That model name has odd characters.'); adm_redirect($back); }
            if ($k !== '' && !preg_match('/^[\x21-\x7e]{16,300}$/', $k)) { adm_fail_msg('That does not look like a key. Paste only the key, with no spaces.'); adm_redirect($back); }
            if ($k !== '' && !ai_box_save_key($k)) { adm_fail_msg('The server could not store the key safely. Put it in the private settings file instead.'); adm_redirect($back); }
            if ($m !== '') sr_set('ai_model', $m);
            adm_log($db, 'ai_save', true, ($k !== '' ? 'key+' : '') . 'model');
            $_SESSION['flash_ok'] = $k !== '' ? 'Key saved. Press "Test the connection" next.' : 'Model saved.';
            adm_redirect($back);
        case 'ai_test':
            require_once __DIR__ . '/_ai.php';
            $t = ai_test();
            adm_log($db, 'ai_test', $t['ok'], '');
            if ($t['ok']) $_SESSION['flash_ok'] = $t['msg']; else adm_fail_msg($t['msg']);
            adm_redirect($back);
        case 'ai_clear':
            require_once __DIR__ . '/_ai.php';
            sr_set('ai_key_enc', '');
            adm_log($db, 'ai_clear', true, '');
            $_SESSION['flash_ok'] = 'The saved key was removed.';
            adm_redirect($back);
        case 'wa_save':
            require_once __DIR__ . '/_wa.php';
            if ($id <= 0 || !$db->query('SELECT 1 FROM ap_companies WHERE id = ' . (int) $id)->fetchColumn()) { adm_fail_msg('Unknown company.'); adm_redirect($back); }
            $t = trim((string) ($_POST['wa_token'] ?? ''));
            if ($t !== '' && !preg_match('/^[\x21-\x7e]{16,200}$/', $t)) { adm_fail_msg('That does not look like a token. Paste only the token, with no spaces.'); adm_redirect($back); }
            if ($t !== '' && !wa_token_save($db, $id, $t)) { adm_fail_msg('The server could not store the token safely.'); adm_redirect($back); }
            wa_kv_put($db, $id, 'wa_ack', !empty($_POST['wa_ack']) ? '1' : '0');
            wa_kv_put($db, $id, 'wa_on', !empty($_POST['wa_on']) ? '1' : '0');
            wa_secret($db, $id);
            adm_log($db, 'wa_save', true, 'company ' . $id . ($t !== '' ? ' token+' : ' '));
            $_SESSION['flash_ok'] = wa_ready($db, $id) ? 'Saved. WhatsApp is on for this company.' : 'Saved. It stays off until a token is saved, the written acceptance is ticked and it is switched on.';
            adm_redirect($back);
        case 'wa_test':
            require_once __DIR__ . '/_wa.php';
            if (!wa_ready($db, $id)) { adm_fail_msg('Turn WhatsApp on for this company first.'); adm_redirect($back); }
            $r = wa_send($db, $id, sr_clean($_POST['to'] ?? '', 20), 'Test message from SolarRequests. If you can read this, sending works.');
            adm_log($db, 'wa_test', $r['ok'], 'company ' . $id);
            if ($r['ok']) $_SESSION['flash_ok'] = 'Test message sent.'; else adm_fail_msg('The test message was not sent (' . $r['error'] . '). Check the token and the number.');
            adm_redirect($back);
        case 'test_mail':
            $ok = sr_notify('SolarRequests test email', "This is a test from your admin page. If you can read it, alerts reach you.\nTime: " . sr_local_time(sr_now()) . " (Pakistan)\n");
            if ($ok) $_SESSION['flash_ok'] = 'Test email sent to ' . adm_mask(sr_alert_email()) . '. Check your inbox and spam.'; else adm_fail_msg('The server could not send the email.');
            adm_redirect('/admin?v=settings');
        case 'password':
            $cur = (string) ($_POST['current'] ?? ''); $new = (string) ($_POST['new'] ?? ''); $new2 = (string) ($_POST['new2'] ?? '');
            if (!password_verify($cur, adm_hash())) adm_fail_msg('Your current password is not right.');
            elseif ($new !== $new2) adm_fail_msg('The two new passwords do not match.');
            elseif (mb_strlen($new) < 12 || mb_strlen($new) > 200) adm_fail_msg('Use at least 12 characters.');
            elseif (strtolower($new) === strtolower($cur)) adm_fail_msg('Choose a different password.');
            else {
                sr_set('admin_hash', password_hash($new, PASSWORD_DEFAULT));
                sr_set('session_epoch', (string) (((int) sr_setting('session_epoch', '0')) + 1));
                adm_log($db, 'password_changed');
                sr_notify('SolarRequests admin: password changed', "Your admin password was changed at " . sr_local_time(sr_now()) . " (Pakistan) from address $ip.\nAll other sessions were signed out.\n");
                $_SESSION = ['csrf' => $csrf]; session_regenerate_id(true);
                adm_fail_msg('Password changed. Sign in with the new one.');
                adm_redirect();
            }
            adm_redirect('/admin?v=security');
        case 'email':
            $e = trim((string) ($_POST['email'] ?? ''));
            if (!filter_var($e, FILTER_VALIDATE_EMAIL)) { adm_fail_msg('That email address does not look right.'); adm_redirect('/admin?v=security'); }
            if (!password_verify((string) ($_POST['current'] ?? ''), adm_hash())) { adm_fail_msg('Your current password is not right.'); adm_redirect('/admin?v=security'); }
            sr_notify('SolarRequests admin: alert email changing', "Alerts and sign-in codes will now go to $e instead of this address.\n");
            sr_set('notify_email', $e);
            adm_log($db, 'email_changed', true, $e);
            sr_notify('SolarRequests admin: this address now receives alerts', "Alerts and sign-in codes will arrive here from now on.\n", $e);
            $_SESSION['flash_ok'] = 'Alert email updated.';
            adm_redirect('/admin?v=security');
        case 'revoke':
            if ($id > 0) { $db->prepare('UPDATE admin_devices SET revoked = 1 WHERE id = ?')->execute([$id]); adm_log($db, 'device_revoked', true, "id $id"); }
            $_SESSION['flash_ok'] = 'Device removed. It needs a code next time.';
            adm_redirect('/admin?v=security');
        case 'signout_all':
            sr_set('session_epoch', (string) (((int) sr_setting('session_epoch', '0')) + 1));
            $db->exec('UPDATE admin_devices SET revoked = 1');
            adm_log($db, 'signout_all');
            $_SESSION = ['csrf' => $csrf]; session_regenerate_id(true);
            adm_fail_msg('Everyone is signed out and every device was removed.');
            adm_redirect();
        case 'purge_visits':
            if (($_POST['confirm'] ?? '') === 'yes') {
                $db->exec('DELETE FROM pageviews'); $db->exec('DELETE FROM events');
                adm_log($db, 'purge_visits');
                $_SESSION['flash_ok'] = 'All visitor records deleted. Daily page totals were kept.';
            } else adm_fail_msg('Tick the box to confirm.');
            adm_redirect('/admin?v=settings');
    }
    adm_redirect($back);
}

// ---------------------------------------------------------------- signed in: reads
if (in_array($_GET['export'] ?? '', ['leads', 'visits', 'backup'], true)) { adm_export($db, (string) $_GET['export']); exit; }
if ($page === 'live') { header('Content-Type: application/json'); echo json_encode(adm_live($db)); exit; }

adm_render($db, $page, ['csrf' => $csrf, 'ok' => $flashOk, 'err' => $flashErr, 'ip' => $ip, 'ua' => $ua]);
