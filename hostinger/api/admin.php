<?php
// Private page where the owner reads and manages contact requests. Served at /admin.
// One password (stored only as a hash in the private config), session cookie, CSRF token on every change,
// limited login attempts, never indexed by search engines.
require __DIR__ . '/_db.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$cfg = sr_config();
$db = sr_db();
$self = strtok($_SERVER['REQUEST_URI'] ?? '/admin', '?') ?: '/admin';

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function page(string $title, string $body, int $status = 200): void {
    http_response_code($status);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>' . h($title) . '</title><style>'
        . ':root{color-scheme:light}*{box-sizing:border-box}body{margin:0;font:16px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f6f4ef;color:#1d1b16}'
        . 'main{max-width:980px;margin:0 auto;padding:20px 16px 60px}h1{font-size:1.5rem;margin:0 0 4px}h2{font-size:1.1rem;margin:28px 0 10px}'
        . '.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}'
        . '.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;margin:14px 0}'
        . '.stat{background:#fff;border:1px solid #e3ded1;border-radius:12px;padding:12px}.stat b{display:block;font-size:1.5rem}'
        . '.bar{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0}input,select,textarea,button{font:inherit}'
        . 'input,select,textarea{padding:9px 10px;border:1px solid #cfc9b8;border-radius:8px;background:#fff;max-width:100%}'
        . 'button,.btn{display:inline-block;padding:9px 14px;border:0;border-radius:8px;background:#1d1b16;color:#fff;text-decoration:none;cursor:pointer;font-size:.95rem}'
        . '.btn.alt,button.alt{background:#fff;color:#1d1b16;border:1px solid #cfc9b8}.btn.wa{background:#1a8f4a}button.danger{background:#a3261c}'
        . '.card{background:#fff;border:1px solid #e3ded1;border-radius:14px;padding:14px;margin:10px 0}'
        . '.row{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:baseline}.muted{color:#6a6556;font-size:.9rem}'
        . '.badge{display:inline-block;padding:2px 10px;border-radius:99px;font-size:.8rem;background:#eee8d6}.badge.new{background:#ffe08a}.badge.customer{background:#bfe8cd}'
        . '.msg{white-space:pre-wrap;background:#faf8f2;border-radius:8px;padding:10px;margin:8px 0}details{margin-top:10px}summary{cursor:pointer;color:#4b4638}'
        . '.acts{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0}form.inline{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start;margin:8px 0}'
        . 'table{border-collapse:collapse;width:100%;background:#fff;border:1px solid #e3ded1;border-radius:12px;overflow:hidden}td,th{padding:8px 12px;text-align:left;border-bottom:1px solid #eee8d6}'
        . '.login{max-width:380px;margin:12vh auto}.err{color:#a3261c}'
        . '</style></head><body><main>' . $body . '</main></body></html>';
    exit;
}

if (!$db || empty($cfg['ADMIN_HASH'])) {
    page('Admin', '<h1>Admin is not set up yet</h1><p class="muted">The database or the admin password is missing from the private settings.</p>', 503);
}

// ---- session
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('sr_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$authed = !empty($_SESSION['ok']) && (time() - (int) ($_SESSION['t'] ?? 0)) < 8 * 3600;
if (!empty($_SESSION['ok']) && !$authed) { $_SESSION = ['csrf' => bin2hex(random_bytes(24))]; }
$csrf = $_SESSION['csrf'];
$loginError = '';

function back(string $self, array $keep): void {
    $q = [];
    foreach (['q', 'status', 'page'] as $k) {
        if (isset($keep[$k]) && is_string($keep[$k]) && $keep[$k] !== '' && $keep[$k] !== 'all') $q[$k] = mb_substr($keep[$k], 0, 80);
    }
    header('Location: ' . $self . ($q ? '?' . http_build_query($q) : ''), true, 303);
    exit;
}

// ---- actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $tokenOk = hash_equals($csrf, (string) ($_POST['csrf'] ?? ''));

    if ($action === 'login') {
        if (!$tokenOk) {
            $loginError = 'The page expired. Please try again.';
        } elseif (sr_rate_blocked($db, 'login', 5, 900) || sr_rate_blocked($db, 'login-all', 40, 3600, 'global')) {
            $loginError = 'Too many tries. Wait 15 minutes and try again.';
        } elseif (password_verify((string) ($_POST['password'] ?? ''), (string) $cfg['ADMIN_HASH'])) {
            session_regenerate_id(true);
            $_SESSION['ok'] = 1;
            $_SESSION['t'] = time();
            $_SESSION['csrf'] = bin2hex(random_bytes(24));
            back($self, []);
        } else {
            sr_rate_add($db, 'login', 900);
            sr_rate_add($db, 'login-all', 3600, 'global');
            usleep(500000);
            $loginError = 'Wrong password.';
        }
    } elseif ($authed && $tokenOk) {
        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . $self, true, 303);
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($action === 'set_status' && $id > 0 && isset(SR_STATUSES[$_POST['status'] ?? ''])) {
            $db->prepare('UPDATE contact_requests SET status = ?, updated_at = ? WHERE id = ?')->execute([$_POST['status'], sr_now(), $id]);
        } elseif ($action === 'save_note' && $id > 0) {
            $note = sr_clean($_POST['note'] ?? '', 500);
            $db->prepare('UPDATE contact_requests SET note = ?, updated_at = ? WHERE id = ?')->execute([$note === '' ? null : $note, sr_now(), $id]);
        } elseif ($action === 'delete' && $id > 0 && ($_POST['confirm'] ?? '') === 'yes') {
            $db->prepare('DELETE FROM contact_requests WHERE id = ?')->execute([$id]);
        }
        back($self, $_POST);
    } else {
        $authed = false;
    }
}

if (!$authed) {
    $body = '<div class="login"><h1>SolarRequests admin</h1><p class="muted">Private page for the owner.</p>'
        . ($loginError ? '<p class="err">' . h($loginError) . '</p>' : '')
        . '<form method="post" action="' . h($self) . '"><input type="hidden" name="action" value="login"><input type="hidden" name="csrf" value="' . h($csrf) . '">'
        . '<p><label>Password<br><input type="password" name="password" autocomplete="current-password" required autofocus style="width:100%"></label></p>'
        . '<button type="submit">Sign in</button></form></div>';
    page('Sign in', $body, $loginError ? 401 : 200);
}

// ---- filters
$status = (string) ($_GET['status'] ?? 'all');
if ($status !== 'all' && !isset(SR_STATUSES[$status])) $status = 'all';
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
$pageNo = max(1, (int) ($_GET['page'] ?? 1));
$per = 50;

$where = [];
$args = [];
if ($status !== 'all') { $where[] = 'status = ?'; $args[] = $status; }
if ($q !== '') {
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    $where[] = "(name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR city LIKE ? ESCAPE '!' OR message LIKE ? ESCAPE '!')";
    array_push($args, $like, $like, $like, $like, $like);
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---- CSV export of the current filter
if (($_GET['export'] ?? '') === 'csv') {
    $st = $db->prepare('SELECT * FROM contact_requests' . $whereSql . ' ORDER BY created_at DESC, id DESC');
    $st->execute($args);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="solarrequests-leads-' . date('Y-m-d') . '.csv"');
    $safe = function ($v) {
        $v = (string) $v;
        if (preg_match('/^\+[\d\s\-]+$/', $v)) return $v;           // phone numbers keep their +
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;     // stop spreadsheet formulas
    };
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['id', 'received (Pakistan time)', 'name', 'company', 'city', 'phone', 'team size', 'interested in', 'message', 'status', 'note']);
    while ($r = $st->fetch()) {
        fputcsv($out, [$r['id'], sr_local_time($r['created_at'], 'Y-m-d H:i'), $safe($r['name']), $safe($r['company']), $safe($r['city']), $safe($r['phone']),
            $safe($r['team_size']), $safe($r['interest']), $safe($r['message']), $r['status'], $safe($r['note'])]);
    }
    exit;
}

// ---- numbers for the top of the page
$counts = array_fill_keys(array_keys(SR_STATUSES), 0);
foreach ($db->query('SELECT status, COUNT(*) AS n FROM contact_requests GROUP BY status') as $r) $counts[$r['status']] = (int) $r['n'];
$total = array_sum($counts);
$st = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE created_at > ?');
$st->execute([gmdate('Y-m-d H:i:s', time() - 7 * 86400)]);
$week = (int) $st->fetchColumn();
$since14 = (new DateTime('now', new DateTimeZone('Asia/Karachi')))->modify('-13 days')->format('Y-m-d');
$st = $db->prepare('SELECT day, SUM(visits) AS v FROM page_visits WHERE day >= ? GROUP BY day ORDER BY day DESC');
$st->execute([$since14]);
$visitDays = $st->fetchAll();
$visits14 = array_sum(array_map(fn($r) => (int) $r['v'], $visitDays));
$since30 = (new DateTime('now', new DateTimeZone('Asia/Karachi')))->modify('-29 days')->format('Y-m-d');
$st = $db->prepare('SELECT path, SUM(visits) AS v FROM page_visits WHERE day >= ? GROUP BY path ORDER BY v DESC LIMIT 8');
$st->execute([$since30]);
$topPaths = $st->fetchAll();

// ---- the list
$st = $db->prepare('SELECT COUNT(*) FROM contact_requests' . $whereSql);
$st->execute($args);
$matches = (int) $st->fetchColumn();
$pages = max(1, (int) ceil($matches / $per));
$pageNo = min($pageNo, $pages);
$st = $db->prepare('SELECT * FROM contact_requests' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT ' . $per . ' OFFSET ' . (($pageNo - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll();

$hidden = '<input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="q" value="' . h($q) . '"><input type="hidden" name="status" value="' . h($status) . '"><input type="hidden" name="page" value="' . $pageNo . '">';
$b = '<div class="top"><div><h1>SolarRequests admin</h1><span class="muted">Times are Pakistan time</span></div>'
    . '<form method="post" action="' . h($self) . '"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="' . h($csrf) . '"><button class="alt" type="submit">Sign out</button></form></div>';

$b .= '<div class="stats"><div class="stat"><b>' . $counts['new'] . '</b>New, not answered</div><div class="stat"><b>' . $week . '</b>Requests, last 7 days</div>'
    . '<div class="stat"><b>' . $total . '</b>Requests, all time</div><div class="stat"><b>' . $visits14 . '</b>Visits, last 14 days</div></div>';

$b .= '<form class="bar" method="get" action="' . h($self) . '"><input type="search" name="q" value="' . h($q) . '" placeholder="Search name, company, phone, city" style="flex:1;min-width:200px">'
    . '<select name="status"><option value="all">All statuses</option>';
foreach (SR_STATUSES as $k => $label) $b .= '<option value="' . $k . '"' . ($status === $k ? ' selected' : '') . '>' . h($label) . ' (' . $counts[$k] . ')</option>';
$b .= '</select><button type="submit">Filter</button>'
    . '<a class="btn alt" href="' . h($self . '?' . http_build_query(array_filter(['q' => $q, 'status' => $status !== 'all' ? $status : '', 'export' => 'csv']))) . '">Download CSV</a></form>';

if (!$rows) {
    $b .= '<div class="card muted">' . ($total ? 'No requests match this filter.' : 'No requests yet. New ones appear here and are emailed to you.') . '</div>';
}
foreach ($rows as $r) {
    $wa = 'https://wa.me/' . sr_wa_number($r['phone']) . '?text=' . rawurlencode('Hi ' . $r['name'] . ', this is SolarRequests. Thank you for your message.');
    $b .= '<div class="card"><div class="row"><strong>' . h($r['company']) . ' <span class="muted">· ' . h($r['city']) . '</span></strong>'
        . '<span><span class="badge ' . h($r['status']) . '">' . h(SR_STATUSES[$r['status']] ?? $r['status']) . '</span> <span class="muted">' . h(sr_local_time($r['created_at'])) . '</span></span></div>'
        . '<div>' . h($r['name']) . ' · <a href="tel:' . h(preg_replace('/[^\d+]/', '', $r['phone'])) . '">' . h($r['phone']) . '</a></div>'
        . '<div class="muted">' . h(implode(' · ', array_filter([$r['team_size'] ? 'Team: ' . $r['team_size'] : '', $r['interest'] ? 'Interested in: ' . $r['interest'] : '']))) . '</div>'
        . ($r['message'] ? '<div class="msg">' . h($r['message']) . '</div>' : '')
        . ($r['note'] ? '<div class="muted">Your note: ' . h($r['note']) . '</div>' : '')
        . '<div class="acts"><a class="btn wa" href="' . h($wa) . '" target="_blank" rel="noopener">WhatsApp</a></div>'
        . '<details><summary>Update status, add a note, delete</summary>'
        . '<form class="inline" method="post" action="' . h($self) . '"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="' . (int) $r['id'] . '">' . $hidden . '<select name="status">';
    foreach (SR_STATUSES as $k => $label) $b .= '<option value="' . $k . '"' . ($r['status'] === $k ? ' selected' : '') . '>' . h($label) . '</option>';
    $b .= '</select><button type="submit">Save status</button></form>'
        . '<form class="inline" method="post" action="' . h($self) . '"><input type="hidden" name="action" value="save_note"><input type="hidden" name="id" value="' . (int) $r['id'] . '">' . $hidden
        . '<textarea name="note" rows="2" maxlength="500" placeholder="Private note (not shown to the visitor)" style="flex:1;min-width:220px">' . h($r['note']) . '</textarea><button type="submit">Save note</button></form>'
        . '<form class="inline" method="post" action="' . h($self) . '"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int) $r['id'] . '">' . $hidden
        . '<label class="muted"><input type="checkbox" name="confirm" value="yes" required> Delete this request for good</label><button class="danger" type="submit">Delete</button></form>'
        . '</details></div>';
}

if ($pages > 1) {
    $b .= '<div class="bar">';
    if ($pageNo > 1) $b .= '<a class="btn alt" href="' . h($self . '?' . http_build_query(array_filter(['q' => $q, 'status' => $status !== 'all' ? $status : '', 'page' => $pageNo - 1]))) . '">Newer</a>';
    $b .= '<span class="muted" style="align-self:center">Page ' . $pageNo . ' of ' . $pages . '</span>';
    if ($pageNo < $pages) $b .= '<a class="btn alt" href="' . h($self . '?' . http_build_query(array_filter(['q' => $q, 'status' => $status !== 'all' ? $status : '', 'page' => $pageNo + 1]))) . '">Older</a>';
    $b .= '</div>';
}

$b .= '<h2>Visits</h2><p class="muted">Anonymous counts only: page and day. No cookies, no IP addresses.</p><table><tr><th>Day</th><th>Visits</th></tr>';
foreach ($visitDays as $d) $b .= '<tr><td>' . h(date('D d M', strtotime($d['day']))) . '</td><td>' . (int) $d['v'] . '</td></tr>';
if (!$visitDays) $b .= '<tr><td colspan="2" class="muted">No visits counted yet.</td></tr>';
$b .= '</table><h2>Most visited pages, last 30 days</h2><table><tr><th>Page</th><th>Visits</th></tr>';
foreach ($topPaths as $p) $b .= '<tr><td>' . h($p['path']) . '</td><td>' . (int) $p['v'] . '</td></tr>';
if (!$topPaths) $b .= '<tr><td colspan="2" class="muted">Nothing yet.</td></tr>';
$b .= '</table><p class="muted" style="margin-top:24px">Requests are deleted automatically 24 months after the last update, unless marked Customer.</p>';

page('SolarRequests admin', $b);
