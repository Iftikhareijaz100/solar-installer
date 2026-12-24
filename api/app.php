<?php
// SolarRequests installer app: sign-in, security, actions and router. Pages live in _app_views.php, styles in _app_ui.php.
declare(strict_types=1);
define('SR_APP', 1);
require __DIR__ . '/_db.php';
require __DIR__ . '/_ai.php';
require __DIR__ . '/_app_ui.php';
require __DIR__ . '/_app_views.php';
require __DIR__ . '/_wb_js.php';
require __DIR__ . '/_app_today.php';
require __DIR__ . '/_app_bill.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

const AP_IDLE = 3600;     // sign out after an hour without activity
const AP_MAX = 43200;     // and after 12 hours in total

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name($https ? '__Host-ap' : 'sr_app');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();

// Public example day (no sign-in, no data): shows what the finished experience looks like
if (preg_match('#^/app/demo/?$#', (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH))) { ap_demo_page(); exit; }

$db = sr_db();
if (!$db) { http_response_code(503); ap_login_page('The service is not set up yet. Please try again soon.'); exit; }

// Which page: /app/<view> (the web server rewrites it), or ?v= for local tests
$path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/app'), PHP_URL_PATH);
$view = trim((string) preg_replace('#^/app/?#', '', $path), '/');
if (str_contains($view, '.php') || $view === '') $view = (string) ($_GET['v'] ?? '');
$view = preg_replace('/[^a-z-]/', '', strtolower($view)) ?: 'today';

function ap_go(string $v = 'today', array $q = []): void { header('Location: ' . ap_url($v, $q), true, 303); exit; }
function ap_flash(string $kind, string $msg): void { $_SESSION['flash'] = [$kind, $msg]; }

// ---- sign out / sign in
$me = null;
if (!empty($_SESSION['uid'])) {
    $expired = (time() - (int) ($_SESSION['last'] ?? 0) > AP_IDLE) || (time() - (int) ($_SESSION['t0'] ?? 0) > AP_MAX);
    if (!$expired) {
        $st = $db->prepare('SELECT u.*, c.name AS company_name, c.status AS company_status, c.trial_ends FROM ap_users u JOIN ap_companies c ON c.id = u.company_id WHERE u.id = ? AND u.disabled = 0');
        $st->execute([(int) $_SESSION['uid']]);
        $me = $st->fetch() ?: null;
    }
    if (!$me) { $_SESSION = []; }
    else $_SESSION['last'] = time();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['a'] ?? '') === 'login') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $pw = (string) ($_POST['password'] ?? '');
    if (sr_rate_blocked($db, 'aplogin', 10, 900)) { http_response_code(429); ap_login_page('Too many attempts. Wait 15 minutes and try again.'); exit; }
    sr_rate_add($db, 'aplogin', 900);
    // Also count per account, so changing the visitor address does not allow endless guesses at one password
    $acct = 'a' . substr(hash('sha256', $email), 0, 11);
    if (sr_rate_blocked($db, $acct, 20, 900, 'global')) { http_response_code(429); ap_login_page('Too many attempts. Wait 15 minutes and try again.'); exit; }
    $st = $db->prepare('SELECT * FROM ap_users WHERE email = ? AND disabled = 0');
    $st->execute([$email]);
    $u = $st->fetch();
    // Always run a hash check so timing does not reveal whether the email exists
    $ok = password_verify($pw, $u['pass_hash'] ?? '$2y$10$3Vkj2WSph8y8Fn0.s4jxN.IQp0S/qbzhZ91TV5H.9wh/LI6busWjO');
    if ($u && $ok) {
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int) $u['id'], 't0' => time(), 'last' => time(), 'csrf' => bin2hex(random_bytes(24))];
        $db->prepare('UPDATE ap_users SET last_login = ? WHERE id = ?')->execute([sr_now(), $u['id']]);
        ap_go($u['must_change'] ? 'settings' : 'today');
    }
    sr_rate_add($db, $acct, 900, 'global');
    http_response_code(401);
    ap_login_page('That email and password do not match.', $email);
    exit;
}
if (!$me) {
    if ($view === 'logout') ap_go('today');
    ap_login_page(isset($_GET['expired']) ? 'You were signed out. Sign in again.' : null);
    exit;
}

$cid = (int) $me['company_id'];
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$csrf = (string) $_SESSION['csrf'];

if ($me['company_status'] === 'paused') { ap_shell_paused($me); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) { http_response_code(400); ap_flash('err', 'That page was too old. Try again.'); ap_go($view); }
    ap_handle_action($db, $me, (string) ($_POST['a'] ?? ''), $view);
    // Pages that show one record (enquiry, quote) must come back to that same record, not to an empty page.
    ap_go($view, (in_array($view, ['enquiry', 'quote'], true) && (int) ($_POST['id'] ?? 0) > 0) ? ['id' => (int) $_POST['id']] : []);
}

if ($view === 'logout') { $_SESSION = []; session_destroy(); header('Location: /app', true, 303); exit; }
if ($view === 'export') { ap_export($db, $cid, (string) ($_GET['t'] ?? '')); exit; }

if ($me['must_change'] && $view !== 'settings') ap_go('settings');

$views = ap_views();
if (!isset($views[$view])) { http_response_code(404); $view = 'today'; }
ap_page($me, $view, $views[$view], $db, $csrf);
