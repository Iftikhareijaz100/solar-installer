<?php
if (!defined('SR_ADMIN')) { http_response_code(404); exit; }

const PK_OFFSET = 18000; // Pakistan is UTC+5 all year

function adm_pk(string $utc): int { return strtotime($utc . ' UTC') + PK_OFFSET; }
function adm_day(string $utc): string { return gmdate('Y-m-d', adm_pk($utc)); }
function adm_hour(string $utc): int { return (int) gmdate('G', adm_pk($utc)); }
function adm_ago(string $utc): string {
    $d = time() - strtotime($utc . ' UTC');
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    return floor($d / 86400) . ' d ago';
}
function adm_dur(float $s): string { if ($s < 1) return '–'; return $s < 60 ? round($s) . 's' : floor($s / 60) . 'm ' . str_pad((string) round(fmod($s, 60)), 2, '0', STR_PAD_LEFT) . 's'; }
function adm_pct(float $a, float $b): string { return $b > 0 ? number_format($a / $b * 100, $a / $b * 100 < 10 ? 1 : 0) . '%' : '–'; }
function adm_flag(?string $cc): string {
    if (!$cc || !preg_match('/^[A-Z]{2}$/', $cc)) return '';
    return mb_chr(0x1F1E6 + ord($cc[0]) - 65) . mb_chr(0x1F1E6 + ord($cc[1]) - 65);
}
function adm_range(): int { $r = (int) ($_GET['r'] ?? 30); return in_array($r, [1, 7, 30, 90], true) ? $r : 30; }

function adm_fetch(PDO $db, string $table, string $cols, int $days, int $limit = 30000): array {
    $st = $db->prepare("SELECT $cols FROM $table WHERE ts >= ? ORDER BY ts DESC LIMIT $limit");
    $st->execute([gmdate('Y-m-d H:i:s', time() - $days * 86400)]);
    return $st->fetchAll();
}

function adm_live(PDO $db): array {
    $st = $db->prepare('SELECT COUNT(DISTINCT sid) FROM pageviews WHERE ts >= ?');
    $st->execute([gmdate('Y-m-d H:i:s', time() - 300)]);
    return ['online' => (int) $st->fetchColumn()];
}

function adm_badges(PDO $db): array {
    $n = (int) $db->query("SELECT COUNT(*) FROM contact_requests WHERE status = 'new'")->fetchColumn();
    return ['new' => $n, 'online' => adm_live($db)['online']];
}

function adm_topbar(string $title, string $sub, string $extra = ''): void {
    echo '<div class="top"><div><button class="btn ghost sm menu-btn" data-menu type="button" style="margin-bottom:.7rem">Menu</button><h1>' . h($title) . '</h1><p>' . h($sub) . '</p></div>' . $extra . '</div>';
}
function adm_rangebar(string $page, int $r): string {
    $o = '<div class="seg" role="group" aria-label="Date range">';
    foreach ([1 => '24 hours', 7 => '7 days', 30 => '30 days', 90 => '90 days'] as $k => $l) $o .= '<a href="/admin?v=' . $page . '&r=' . $k . '" class="' . ($r === $k ? 'on' : '') . '">' . $l . '</a>';
    return $o . '</div>';
}

function adm_bars(array $data, int $max = 6, string $suffix = ''): string {
    arsort($data);
    $data = array_slice($data, 0, $max, true);
    if (!$data) return '<div class="empty">No data yet.</div>';
    $top = max($data);
    $o = '<div class="bars">';
    foreach ($data as $k => $v) {
        $w = $top > 0 ? max(3, round($v / $top * 100)) : 0;
        $o .= '<div class="bar"><span class="t" title="' . h($k) . '">' . h($k) . '</span><span class="tr"><span class="fl" style="display:block;--w:' . $w . '%"></span></span><span class="mono">' . number_format($v) . $suffix . '</span></div>';
    }
    return $o . '</div>';
}

function adm_chart(array $days, array $series): string {
    // $days: list of date strings; $series: [name => [values], ...]
    $W = 760; $H = 230; $pl = 34; $pr = 24; $pt = 12; $pb = 26;
    $n = count($days);
    $max = 1;
    foreach ($series as $s) $max = max($max, max(array_merge([0], array_values($s))));
    $max = max(4, (int) (ceil($max * 1.1 / 4) * 4));
    $x = fn($i) => $pl + ($n > 1 ? $i * ($W - $pl - $pr) / ($n - 1) : ($W - $pl - $pr) / 2);
    $y = fn($v) => $pt + ($H - $pt - $pb) * (1 - $v / $max);
    $o = '<div class="chartwrap"><svg class="chart" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Visitors per day"><defs><linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--c1)" stop-opacity=".35"/><stop offset="1" style="stop-color:var(--c1)" stop-opacity="0"/></linearGradient></defs><g class="grid">';
    for ($g = 0; $g <= 4; $g++) { $v = $max * $g / 4; $yy = $y($v); $o .= '<line x1="' . $pl . '" x2="' . ($W - $pr) . '" y1="' . $yy . '" y2="' . $yy . '"/><text x="' . ($pl - 6) . '" y="' . ($yy + 4) . '" text-anchor="end">' . round($v) . '</text>'; }
    $o .= '</g>';
    $colors = ['var(--c1)', 'var(--c2)'];
    $ci = 0;
    foreach ($series as $name => $vals) {
        $pts = [];
        foreach ($vals as $i => $v) $pts[] = round($x($i), 1) . ',' . round($y($v), 1);
        if (!$pts) continue;
        $len = 0; for ($i = 1; $i < count($pts); $i++) { [$ax, $ay] = explode(',', $pts[$i - 1]); [$bx, $by] = explode(',', $pts[$i]); $len += hypot($bx - $ax, $by - $ay); }
        if ($ci === 0) $o .= '<path class="a" d="M' . $pts[0] . ' L' . implode(' L', $pts) . ' L' . round($x($n - 1), 1) . ',' . ($H - $pb) . ' L' . round($x(0), 1) . ',' . ($H - $pb) . ' Z"/>';
        $o .= '<polyline class="ln" style="--len:' . ceil($len + 2) . '" style="stroke:' . $colors[$ci % 2] . '" points="' . implode(' ', $pts) . '"/>';
        $ci++;
    }
    $step = max(1, (int) ceil($n / 7));
    foreach ($days as $i => $d) if ($i % $step === 0 || $i === $n - 1) $o .= '<text x="' . round($x($i), 1) . '" y="' . ($H - 6) . '" text-anchor="middle">' . gmdate('j M', strtotime($d)) . '</text>';
    return $o . '</svg></div>';
}

function adm_hourbars(array $h): string {
    $m = max(1, max($h));
    $o = '<div class="hours">';
    for ($i = 0; $i < 24; $i++) $o .= '<i title="' . $i . ':00 · ' . $h[$i] . ' views" style="--h:' . max(3, round($h[$i] / $m * 100)) . '%"></i>';
    $o .= '</div><div class="hl">';
    for ($i = 0; $i < 24; $i++) $o .= '<span>' . ($i % 6 === 0 ? $i : '') . '</span>';
    return $o . '</div>';
}

function adm_source_label(string $s): string { return ['direct' => 'Direct', 'search' => 'Search', 'social' => 'Social', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'referral' => 'Other sites', 'call' => 'Phone call', 'manual' => 'Added by you'][$s] ?? $s; }

function adm_render(PDO $db, string $page, array $ctx): void {
    $badges = adm_badges($db);
    adm_shell_start($page, $ctx, $badges);
    match ($page) {
        'leads' => adm_view_leads($db, $ctx),
        'visitors' => adm_view_visitors($db),
        'companies' => adm_view_companies($db, $ctx),
        'security' => adm_view_security($db, $ctx),
        'settings' => adm_view_settings($db, $ctx),
        default => adm_view_overview($db),
    };
    adm_shell_end();
}

// ---------------------------------------------------------------- Overview
function adm_view_overview(PDO $db): void {
    $r = adm_range();
    $pv = adm_fetch($db, 'pageviews', 'ts, sid, path, landing, source, device, browser, os, country, dur, scroll', $r * 2);
    $ev = adm_fetch($db, 'events', 'ts, sid, path, name, label', $r * 2);
    $cut = gmdate('Y-m-d H:i:s', time() - $r * 86400);
    $cur = array_values(array_filter($pv, fn($x) => $x['ts'] >= $cut));
    $prev = array_values(array_filter($pv, fn($x) => $x['ts'] < $cut));
    $curEv = array_values(array_filter($ev, fn($x) => $x['ts'] >= $cut));
    $prevEv = array_values(array_filter($ev, fn($x) => $x['ts'] < $cut));
    $stat = function (array $rows, array $evs): array {
        $vis = []; $eng = []; $dur = 0; $durN = 0; $act = [];
        foreach ($rows as $x) {
            $k = $x['sid'] . adm_day($x['ts']);
            $vis[$k] = 1;
            if ((int) $x['dur'] >= 15 || (int) $x['scroll'] >= 50) $eng[$k] = 1;
            if ((int) $x['dur'] > 0) { $dur += (int) $x['dur']; $durN++; }
        }
        $wa = 0;
        foreach ($evs as $e) {
            $k = $e['sid'] . adm_day($e['ts']);
            if (in_array($e['name'], ['whatsapp', 'call', 'form_start', 'form_sent'], true)) $act[$k] = 1;
            if ($e['name'] === 'whatsapp') $wa++;
        }
        return ['pv' => count($rows), 'vis' => count($vis), 'eng' => count($eng), 'avg' => $durN ? $dur / $durN : 0, 'wa' => $wa, 'act' => count($act)];
    };
    $c = $stat($cur, $curEv); $p = $stat($prev, $prevEv);
    $st = $db->prepare('SELECT COUNT(*) FROM contact_requests WHERE created_at >= ?'); $st->execute([$cut]); $leads = (int) $st->fetchColumn();
    $st->execute([gmdate('Y-m-d H:i:s', time() - $r * 2 * 86400)]); $leadsPrev = (int) $st->fetchColumn() - $leads;
    $delta = fn($a, $b) => $b > 0 ? sprintf('<span class="%s">%s%d%%</span> vs previous %s', $a >= $b ? 'up' : 'down', $a >= $b ? '▲ ' : '▼ ', abs(round(($a - $b) / $b * 100)), $r === 1 ? 'day' : $r . ' days') : 'No earlier data to compare';

    adm_topbar('Overview', 'How the website is doing, in Pakistan time.', adm_rangebar('overview', $r));
    echo '<div class="grid g4" style="margin-bottom:1rem">';
    $kpis = [
        ['Visitors', $c['vis'], 0, '', $delta($c['vis'], $p['vis']), false],
        ['Page views', $c['pv'], 0, '', $delta($c['pv'], $p['pv']), false],
        ['Time on page', round($c['avg']), 0, 's', 'Average, when measured', false],
        ['WhatsApp clicks', $c['wa'], 0, '', $delta($c['wa'], $p['wa']), true],
        ['Requests', $leads, 0, '', $delta($leads, $leadsPrev), true],
        ['Engaged visitors', $c['eng'], 0, '', adm_pct($c['eng'], max(1, $c['vis'])) . ' of visitors read or stayed', false],
        ['Reached out', $c['act'], 0, '', adm_pct($c['act'], max(1, $c['vis'])) . ' of visitors clicked or sent', true],
        ['Pages per visit', $c['vis'] ? round($c['pv'] / $c['vis'], 1) : 0, 1, '', 'Views per visitor', false],
    ];
    foreach ($kpis as $i => [$l, $v, $dec, $suf, $d, $hot]) {
        echo '<div class="card kpi' . ($hot ? ' hot' : '') . '" style="--i:' . $i . '"><div class="l">' . h($l) . '</div><div class="v mono" data-count="' . $v . '" data-dec="' . $dec . '" data-suf="' . h($suf) . '">0</div><div class="d">' . $d . '</div></div>';
    }
    echo '</div>';

    // Needs attention
    $today = sr_today_pk();
    $w1 = $db->prepare("SELECT id, company, city, created_at FROM contact_requests WHERE status = 'new' AND created_at < ? ORDER BY created_at LIMIT 5"); $w1->execute([gmdate('Y-m-d H:i:s', time() - 86400)]); $waiting = $w1->fetchAll();
    $w2 = $db->prepare("SELECT id, company, city, follow_up FROM contact_requests WHERE follow_up IS NOT NULL AND follow_up <= ? AND status NOT IN ('customer','not_now') ORDER BY follow_up LIMIT 5"); $w2->execute([$today]); $dueL = $w2->fetchAll();
    $fresh = (int) $db->query("SELECT COUNT(*) FROM contact_requests WHERE status = 'new'")->fetchColumn();
    echo '<div class="card" style="margin-bottom:1rem;--i:7"><h3>Needs your attention<small>' . ($waiting || $dueL ? 'reply soon' : 'all caught up') . '</small></h3>';
    if (!$waiting && !$dueL) echo '<div class="empty" style="padding:.4rem">' . ($fresh ? $fresh . ' new request' . ($fresh > 1 ? 's' : '') . ' waiting for a first reply, all under 24 hours old.' : 'No request is waiting and no follow-up is due.') . '</div>';
    else { echo '<div class="attn">';
        foreach ($waiting as $x) echo '<a href="/admin?v=leads&open=' . (int) $x['id'] . '#r' . (int) $x['id'] . '"><span><b>' . h($x['company']) . '</b> · ' . h($x['city']) . '</span><span class="tagc new">No reply for ' . h(str_replace(' ago', '', adm_ago($x['created_at']))) . '</span></a>';
        foreach ($dueL as $x) echo '<a href="/admin?v=leads&open=' . (int) $x['id'] . '#r' . (int) $x['id'] . '"><span><b>' . h($x['company']) . '</b> · ' . h($x['city']) . '</span><span class="tagc due">Follow-up ' . h(gmdate('j M', strtotime($x['follow_up']))) . '</span></a>';
        echo '</div>'; }
    echo '</div>';

    // Chart
    $days = []; for ($i = $r === 1 ? 0 : $r - 1; $i >= 0; $i--) $days[] = gmdate('Y-m-d', time() + PK_OFFSET - $i * 86400);
    if ($r === 1) $days = [gmdate('Y-m-d', time() + PK_OFFSET - 86400), $days[0]];
    $dv = array_fill_keys($days, []); $dp = array_fill_keys($days, 0);
    foreach ($cur as $x) { $d = adm_day($x['ts']); if (isset($dp[$d])) { $dp[$d]++; $dv[$d][$x['sid']] = 1; } }
    $vis = array_map('count', $dv);
    echo '<div class="grid g21" style="margin-bottom:1rem"><div class="card" style="--i:8"><h3>Traffic<span class="legend"><span><i style="background:var(--c1)"></i>Visitors</span><span><i style="background:var(--c2)"></i>Page views</span></span></h3>'
       . adm_chart($days, ['Visitors' => array_values($vis), 'Views' => array_values($dp)]) . '</div>';
    echo '<div class="card" style="--i:9"><h3>From view to request</h3><div class="funnel">';
    $steps = [['Visitors', $c['vis']], ['Read or stayed', $c['eng']], ['Clicked or started the form', $c['act']], ['Sent a request', $leads]];
    $top = max(1, $c['vis'], $leads);
    foreach ($steps as [$l, $v]) echo '<div class="fs" style="--w:' . max(4, round($v / $top * 100)) . '%"><span>' . h($l) . '</span><span class="mono">' . number_format($v) . '</span></div>';
    echo '</div><p class="note" style="margin-top:.8rem">Visitors are counted per day. The same person on two days counts twice, because we do not follow people from one day to the next.</p></div></div>';

    // Breakdowns
    $pages = []; $dt = []; $sc = []; $src = []; $dev = []; $br = []; $os = []; $cty = []; $land = []; $hrs = array_fill(0, 24, 0);
    foreach ($cur as $x) {
        $pages[$x['path']] = ($pages[$x['path']] ?? 0) + 1;
        if ((int) $x['dur'] > 0) { $dt[$x['path']][] = (int) $x['dur']; $sc[$x['path']][] = (int) $x['scroll']; }
        $src[adm_source_label($x['source'])] = ($src[adm_source_label($x['source'])] ?? 0) + 1;
        $dev[ucfirst($x['device'])] = ($dev[ucfirst($x['device'])] ?? 0) + 1;
        $br[(string) $x['browser']] = ($br[(string) $x['browser']] ?? 0) + 1;
        $os[(string) $x['os']] = ($os[(string) $x['os']] ?? 0) + 1;
        if ($x['country']) { $k = adm_flag($x['country']) . ' ' . $x['country']; $cty[$k] = ($cty[$k] ?? 0) + 1; }
        $hrs[adm_hour($x['ts'])]++;
    }
    arsort($pages);
    echo '<div class="grid g2" style="margin-bottom:1rem"><div class="card" style="--i:10"><h3>Top pages<small>views · avg time · avg scroll</small></h3>';
    if (!$pages) echo '<div class="empty">Visits will show here once the new tracker is live and people browse.</div>';
    else { echo '<table><tbody>'; foreach (array_slice($pages, 0, 8, true) as $pth => $n) {
        echo '<tr class="row"><td class="mono">' . h($pth) . '</td><td class="mono">' . $n . '</td><td class="mono">' . (isset($dt[$pth]) ? adm_dur(array_sum($dt[$pth]) / count($dt[$pth])) : '–') . '</td><td class="mono">' . (isset($sc[$pth]) ? round(array_sum($sc[$pth]) / count($sc[$pth])) . '%' : '–') . '</td></tr>'; }
        echo '</tbody></table>'; }
    echo '</div><div class="card" style="--i:11"><h3>Where visitors come from</h3>' . adm_bars($src) . '</div></div>';
    echo '<div class="grid g3" style="margin-bottom:1rem"><div class="card" style="--i:12"><h3>Devices</h3>' . adm_bars($dev) . '</div><div class="card" style="--i:13"><h3>Browsers</h3>' . adm_bars($br) . '</div><div class="card" style="--i:14"><h3>Systems</h3>' . adm_bars($os) . '</div></div>';
    echo '<div class="grid g2" style="margin-bottom:1rem"><div class="card" style="--i:15"><h3>Busiest hours<small>Pakistan time</small></h3>' . adm_hourbars($hrs) . '</div>'
       . '<div class="card" style="--i:16"><h3>Countries</h3>' . ($cty ? adm_bars($cty) : '<div class="empty">The server did not report a country yet. See Settings, Diagnostics.</div>') . '</div></div>';

    // Recent activity
    $feed = [];
    foreach (array_slice($pv, 0, 40) as $x) $feed[] = [$x['ts'], '<span class="tagc">View</span> ' . h($x['path']) . ' · ' . h(ucfirst($x['device'])) . ' · ' . h(adm_source_label($x['source']))];
    foreach (array_slice($ev, 0, 40) as $x) { $cls = ['whatsapp' => 'wa', 'call' => 'call'][$x['name']] ?? 'f'; $lab = ['whatsapp' => 'WhatsApp click', 'call' => 'Call tap', 'form_start' => 'Started the form', 'form_sent' => 'Sent the form', 'calc' => 'Used the calculator'][$x['name']] ?? $x['name']; $feed[] = [$x['ts'], '<span class="tagc ' . $cls . '">' . h($lab) . '</span> on ' . h($x['path'])]; }
    $st = $db->query('SELECT created_at, company, city FROM contact_requests ORDER BY id DESC LIMIT 10');
    foreach ($st->fetchAll() as $x) $feed[] = [$x['created_at'], '<span class="tagc new">Request</span> ' . h($x['company']) . ', ' . h($x['city'])];
    usort($feed, fn($a, $b) => strcmp($b[0], $a[0]));
    echo '<div class="card" style="--i:17"><h3>Live activity<small>newest first</small></h3><div class="feed">';
    if (!$feed) echo '<div class="empty">Nothing yet.</div>';
    foreach (array_slice($feed, 0, 40) as $i => [$ts, $html]) echo '<div style="animation-delay:' . ($i * 25) . 'ms"><time>' . h(adm_ago($ts)) . '</time><span>' . $html . '</span></div>';
    echo '</div></div>';
}

// ---------------------------------------------------------------- Requests
function adm_view_leads(PDO $db, array $ctx): void {
    $f = (string) ($_GET['s'] ?? ''); $q = trim((string) ($_GET['q'] ?? '')); $flt = (string) ($_GET['f'] ?? ''); $o = (string) ($_GET['o'] ?? 'new');
    $pg = max(1, (int) ($_GET['pg'] ?? 1)); $per = 25; $today = sr_today_pk();
    $counts = array_fill_keys(array_keys(SR_STATUSES), 0);
    foreach ($db->query('SELECT status, COUNT(*) c FROM contact_requests GROUP BY status')->fetchAll() as $x) $counts[$x['status']] = (int) $x['c'];
    $dueN = $db->prepare("SELECT COUNT(*) FROM contact_requests WHERE follow_up IS NOT NULL AND follow_up <= ? AND status NOT IN ('customer','not_now')"); $dueN->execute([$today]); $due = (int) $dueN->fetchColumn();
    $starN = (int) $db->query('SELECT COUNT(*) FROM contact_requests WHERE starred = 1')->fetchColumn();
    adm_topbar('Requests', 'Everyone who contacted you, with how they found you. Open a row to edit it.', '<a class="btn ghost sm" href="/admin?export=leads">Download CSV</a>');
    echo '<div class="pipe">';
    foreach (SR_STATUSES as $k => $lab) echo '<a href="/admin?v=leads&s=' . $k . '" class="' . ($f === $k ? 'on' : '') . '"><b class="mono">' . $counts[$k] . '</b><span>' . h($lab) . '</span></a>';
    echo '</div>';

    // Add a request by hand (phone call, WhatsApp, in person)
    echo '<details class="card add" style="animation:none"><summary><span class="btn sm">+ Add a request by hand</span></summary><form method="post"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="lead_add"><input type="hidden" name="back" value="leads"><div class="formgrid">'
       . '<label class="f">Name<input type="text" name="name" required maxlength="80"></label><label class="f">Company<input type="text" name="company" required maxlength="120"></label>'
       . '<label class="f">WhatsApp / phone<input type="text" name="phone" required maxlength="20" inputmode="tel" placeholder="0300 1234567"></label><label class="f">City<input type="text" name="city" required maxlength="60"></label>'
       . '<label class="f">How did they reach you?<select name="source"><option value="whatsapp">WhatsApp</option><option value="call">Phone call</option><option value="referral">Referral</option><option value="direct">In person / other</option></select></label>'
       . '<label class="f">Follow up on<input type="date" name="follow_up"></label><label class="f full">Note<textarea name="note" rows="2" maxlength="500"></textarea></label></div><button class="btn" style="margin-top:.8rem">Add request</button></form></details>';

    echo '<form class="filters" method="get"><input type="hidden" name="v" value="leads"><input type="search" name="q" placeholder="Search name, company, city, phone" value="' . h($q) . '"><select name="s" aria-label="Status"><option value="">All statuses</option>';
    foreach (SR_STATUSES as $k => $lab) echo '<option value="' . $k . '"' . ($f === $k ? ' selected' : '') . '>' . h($lab) . '</option>';
    echo '</select><select name="f" aria-label="Quick filter"><option value="">Everyone</option><option value="due"' . ($flt === 'due' ? ' selected' : '') . '>Follow-up due (' . $due . ')</option><option value="star"' . ($flt === 'star' ? ' selected' : '') . '>Starred (' . $starN . ')</option></select>'
       . '<select name="o" aria-label="Sort"><option value="new"' . ($o === 'new' ? ' selected' : '') . '>Newest first</option><option value="old"' . ($o === 'old' ? ' selected' : '') . '>Oldest first</option><option value="follow"' . ($o === 'follow' ? ' selected' : '') . '>Follow-up date</option></select><button class="btn" type="submit">Apply</button></form>';

    $where = []; $args = [];
    if (isset(SR_STATUSES[$f])) { $where[] = 'status = ?'; $args[] = $f; }
    if ($flt === 'due') { $where[] = "follow_up IS NOT NULL AND follow_up <= ? AND status NOT IN ('customer','not_now')"; $args[] = $today; }
    if ($flt === 'star') $where[] = 'starred = 1';
    if ($q !== '') { $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%'; $where[] = "(name LIKE ? ESCAPE '|' OR company LIKE ? ESCAPE '|' OR city LIKE ? ESCAPE '|' OR phone LIKE ? ESCAPE '|')"; array_push($args, $like, $like, $like, $like); }
    $W = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $cnt = $db->prepare('SELECT COUNT(*) FROM contact_requests' . $W); $cnt->execute($args); $total = (int) $cnt->fetchColumn();
    $order = ['new' => 'id DESC', 'old' => 'id ASC', 'follow' => '(follow_up IS NULL), follow_up ASC, id DESC'][$o] ?? 'id DESC';
    $st = $db->prepare('SELECT * FROM contact_requests' . $W . " ORDER BY starred DESC, $order LIMIT $per OFFSET " . (($pg - 1) * $per));
    $st->execute($args); $rows = $st->fetchAll();
    $back = '<input type="hidden" name="back" value="leads">'; $csrf = '<input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '">';

    if (!$rows) echo '<div class="card"><div class="empty">No requests match.</div></div>';
    else {
        echo '<form id="bulk" method="post" class="bulk">' . $csrf . $back . '<input type="hidden" name="action" value="bulk"><label class="note"><input type="checkbox" id="selall" style="width:auto"> Select all on this page</label>'
           . '<select name="op" aria-label="Bulk action"><option value="">With selected…</option>';
        foreach (SR_STATUSES as $k => $lab) echo '<option value="status:' . $k . '">Mark as ' . h($lab) . '</option>';
        echo '<option value="star">Star</option><option value="unstar">Remove star</option><option value="delete">Delete for good</option></select><button class="btn ghost sm">Apply</button><span class="note">' . $total . ' total</span></form>';
    }
    foreach ($rows as $l) {
        $id = (int) $l['id']; $isDue = $l['follow_up'] && $l['follow_up'] <= $today && !in_array($l['status'], ['customer', 'not_now'], true);
        echo '<div class="lrow"><input type="checkbox" form="bulk" name="ids[]" value="' . $id . '" aria-label="Select ' . h($l['company']) . '"><details class="lead" id="r' . $id . '"' . (($_GET['open'] ?? '') == $id ? ' open' : '') . '><summary><div class="who"><b>' . ($l['starred'] ? '<span style="color:var(--sun)">★</span> ' : '') . h($l['company']) . '</b> <span>· ' . h($l['name']) . ' · ' . h($l['city']) . '</span><br><span class="mono">' . h(sr_local_time($l['created_at'])) . ' · ' . h(adm_ago($l['created_at'])) . '</span>'
           . ($l['follow_up'] ? ' <span class="tagc ' . ($isDue ? 'due' : '') . '">Follow up ' . h(gmdate('j M', strtotime($l['follow_up']))) . '</span>' : '') . '</div><span class="tagc ' . h($l['status']) . '">' . h(SR_STATUSES[$l['status']] ?? $l['status']) . '</span></summary><div class="body"><div>';
        echo '<dl class="kv"><dt>Phone</dt><dd class="mono">' . h($l['phone']) . '</dd><dt>Team size</dt><dd>' . h($l['team_size'] ?: '–') . '</dd><dt>Interested in</dt><dd>' . h($l['interest'] ?: '–') . '</dd>'
           . '<dt>Came from</dt><dd>' . h(adm_source_label((string) ($l['source'] ?: 'direct'))) . ($l['ref_host'] ? ' (' . h($l['ref_host']) . ')' : '') . '</dd><dt>First page</dt><dd class="mono">' . h($l['landing'] ?: '–') . '</dd>'
           . '<dt>Device</dt><dd>' . h($l['device'] ? trim($l['device'] . ', ' . $l['browser'] . ' on ' . $l['os'], ', ') : '–') . '</dd><dt>Address</dt><dd class="mono">' . h($l['ip'] ?: '–') . ($l['country'] ? ' ' . adm_flag($l['country']) . ' ' . h($l['country']) : '') . '</dd><dt>Last change</dt><dd>' . h(adm_ago($l['updated_at'])) . '</dd></dl>';
        if ($l['message']) echo '<p class="note" style="margin:.9rem 0 .35rem">Message</p><div class="msgbox">' . h($l['message']) . '</div>';
        if ($l['sid']) {
            $js = $db->prepare('SELECT ts, path, dur, scroll FROM pageviews WHERE sid = ? AND ts <= ? AND ts >= ? ORDER BY ts LIMIT 25');
            $js->execute([$l['sid'], $l['created_at'], gmdate('Y-m-d H:i:s', strtotime($l['created_at'] . ' UTC') - 86400)]);
            $jr = $js->fetchAll();
            if ($jr) { echo '<p class="note" style="margin:.9rem 0 .35rem">Pages they viewed before sending</p><div class="journey">'; foreach ($jr as $j) echo '<div><time>' . h(gmdate('H:i', adm_pk($j['ts']))) . '</time><span class="mono">' . h($j['path']) . '</span><span class="note">' . ($j['dur'] ? adm_dur((float) $j['dur']) : '') . ($j['scroll'] ? ' · scrolled ' . (int) $j['scroll'] . '%' : '') . '</span></div>'; echo '</div>'; }
        }
        echo '</div><div style="display:grid;gap:.8rem;align-content:start">';
        echo '<a class="btn wa" target="_blank" rel="noopener noreferrer" href="https://wa.me/' . h(sr_wa_number($l['phone'])) . '?text=' . rawurlencode('Hi ' . $l['name'] . ', this is SolarRequests. Thanks for your message about ' . $l['company'] . '.') . '">Reply on WhatsApp</a>';
        echo '<form method="post" style="display:grid;gap:.5rem">' . $csrf . '<input type="hidden" name="action" value="status"><input type="hidden" name="id" value="' . $id . '">' . $back . '<label class="f">Status<select name="status" onchange="this.form.submit()">';
        foreach (SR_STATUSES as $k => $lab) echo '<option value="' . $k . '"' . ($l['status'] === $k ? ' selected' : '') . '>' . h($lab) . '</option>';
        echo '</select></label><noscript><button class="btn ghost sm">Save</button></noscript></form>';
        echo '<form method="post" style="display:grid;grid-template-columns:1fr auto auto;gap:.5rem;align-items:end">' . $csrf . '<input type="hidden" name="action" value="follow"><input type="hidden" name="id" value="' . $id . '">' . $back . '<label class="f">Follow up on<input type="date" name="follow_up" value="' . h($l['follow_up']) . '"></label><button class="btn ghost sm">Set</button><button class="star ' . ($l['starred'] ? 'on' : '') . '" name="star" value="1" title="Star" type="submit" formaction="">★</button></form>';
        echo '<form method="post" style="display:grid;gap:.5rem">' . $csrf . '<input type="hidden" name="action" value="note"><input type="hidden" name="id" value="' . $id . '">' . $back . '<label class="f">Private note<textarea name="note" rows="3" maxlength="500">' . h($l['note']) . '</textarea></label><button class="btn ghost sm" style="justify-self:start">Save note</button></form>';
        echo '<details class="sub"><summary>Edit details</summary><form method="post" class="formgrid">' . $csrf . '<input type="hidden" name="action" value="lead_edit"><input type="hidden" name="id" value="' . $id . '">' . $back
           . '<label class="f">Name<input type="text" name="name" value="' . h($l['name']) . '" maxlength="80" required></label><label class="f">Company<input type="text" name="company" value="' . h($l['company']) . '" maxlength="120" required></label>'
           . '<label class="f">Phone<input type="text" name="phone" value="' . h($l['phone']) . '" maxlength="20" required></label><label class="f">City<input type="text" name="city" value="' . h($l['city']) . '" maxlength="60" required></label>'
           . '<label class="f">Team size<input type="text" name="team_size" value="' . h($l['team_size']) . '" maxlength="40"></label><label class="f">Interested in<input type="text" name="interest" value="' . h($l['interest']) . '" maxlength="60"></label>'
           . '<label class="f full">Message<textarea name="message" rows="3" maxlength="2000">' . h($l['message']) . '</textarea></label><button class="btn sm full" style="justify-self:start">Save changes</button></form></details>';
        echo '<form method="post" data-confirm style="display:flex;gap:.7rem;align-items:center;flex-wrap:wrap">' . $csrf . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $id . '">' . $back . '<label class="note"><input type="checkbox" name="confirm" value="yes" required style="width:auto"> Delete for good</label><button class="btn danger sm">Delete</button></form>';
        echo '</div></div></details></div>';
    }
    $pages = (int) ceil($total / $per);
    if ($pages > 1) {
        $qs = $_GET; unset($qs['pg']);
        $link = fn($n) => '/admin?' . http_build_query($qs + ['pg' => $n]);
        echo '<div class="pager">' . ($pg > 1 ? '<a class="btn ghost sm" href="' . h($link($pg - 1)) . '">← Newer</a>' : '') . '<span class="mono">Page ' . $pg . ' of ' . $pages . '</span>' . ($pg < $pages ? '<a class="btn ghost sm" href="' . h($link($pg + 1)) . '">Older →</a>' : '') . '</div>';
    }
    echo '<script>var sa=document.getElementById("selall");if(sa)sa.addEventListener("change",function(){document.querySelectorAll("input[name=\'ids[]\']").forEach(function(c){c.checked=sa.checked})});</script>';
}

// ---------------------------------------------------------------- Visitors
function adm_view_visitors(PDO $db): void {
    $r = adm_range(); if (!isset($_GET['r'])) $r = 7;
    $fSrc = (string) ($_GET['src'] ?? ''); $fDev = (string) ($_GET['dev'] ?? ''); $fPath = trim((string) ($_GET['p'] ?? ''));
    $pv = array_reverse(adm_fetch($db, 'pageviews', 'ts, sid, path, landing, source, ref_host, device, browser, os, screen_w, lang, tz, country, dur, scroll', $r, 8000));
    $ev = adm_fetch($db, 'events', 'ts, sid, name', $r, 8000);
    $sess = [];
    foreach ($pv as $x) { $k = $x['sid'] . '|' . adm_day($x['ts']); $sess[$k]['rows'][] = $x; }
    foreach ($ev as $e) { $k = $e['sid'] . '|' . adm_day($e['ts']); if (isset($sess[$k])) $sess[$k]['ev'][] = $e['name']; }
    $list = [];
    foreach ($sess as $k => $s) {
        $first = $s['rows'][0];
        if ($fSrc && $first['source'] !== $fSrc) continue;
        if ($fDev && $first['device'] !== $fDev) continue;
        if ($fPath && !in_array($fPath, array_column($s['rows'], 'path'), true)) continue;
        $list[] = $s;
    }
    usort($list, fn($a, $b) => strcmp(end($b['rows'])['ts'], end($a['rows'])['ts']));
    adm_topbar('Visitors', 'Each card is one visitor on one day. We do not store names or phone numbers for browsing visitors.', adm_rangebar('visitors', $r));
    $nowRows = $db->prepare('SELECT sid, path, device, source, country, MAX(ts) t FROM pageviews WHERE ts >= ? GROUP BY sid, path, device, source, country ORDER BY t DESC LIMIT 12'); $nowRows->execute([gmdate('Y-m-d H:i:s', time() - 300)]); $nowList = $nowRows->fetchAll();
    echo '<div class="card" style="margin-bottom:1rem;--i:0"><h3><span style="display:flex;align-items:center;gap:.5rem"><span class="dot"></span>On the site right now</span><small>last 5 minutes</small></h3>';
    if (!$nowList) echo '<div class="empty" style="padding:.3rem">Nobody in the last 5 minutes.</div>';
    foreach ($nowList as $x) echo '<div class="sess" style="padding:.45rem .2rem"><div class="path"><b>' . h(ucfirst($x['device'])) . '</b> <span class="mono">' . h($x['path']) . '</span> <span class="tagc">' . h(adm_source_label($x['source'])) . '</span>' . ($x['country'] ? ' ' . adm_flag($x['country']) : '') . ' <span class="note">' . h(adm_ago($x['t'])) . '</span></div></div>';
    echo '</div>';
    echo '<form class="filters" method="get"><input type="hidden" name="v" value="visitors"><input type="hidden" name="r" value="' . $r . '"><select name="src" aria-label="Source"><option value="">All sources</option>';
    foreach (['direct', 'search', 'social', 'whatsapp', 'email', 'referral'] as $s) echo '<option value="' . $s . '"' . ($fSrc === $s ? ' selected' : '') . '>' . h(adm_source_label($s)) . '</option>';
    echo '</select><select name="dev" aria-label="Device"><option value="">All devices</option>';
    foreach (['mobile', 'desktop', 'tablet'] as $s) echo '<option value="' . $s . '"' . ($fDev === $s ? ' selected' : '') . '>' . ucfirst($s) . '</option>';
    echo '</select><input type="text" name="p" placeholder="Page, e.g. /pricing" value="' . h($fPath) . '" maxlength="41"><button class="btn" type="submit">Filter</button><a class="btn ghost" href="/admin?export=visits">Download CSV</a></form>';
    echo '<div class="card"><h3>' . count($list) . ' visitor' . (count($list) === 1 ? '' : 's') . '<small>newest first · showing up to 120</small></h3>';
    if (!$list) echo '<div class="empty">No visitors recorded for this filter yet.</div>';
    foreach (array_slice($list, 0, 120) as $s) {
        $first = $s['rows'][0]; $last = end($s['rows']);
        $total = array_sum(array_map(fn($x) => (int) $x['dur'], $s['rows']));
        $maxScroll = max(array_map(fn($x) => (int) $x['scroll'], $s['rows']));
        echo '<div class="sess"><div style="display:flex;justify-content:space-between;gap:.6rem;flex-wrap:wrap"><span><b>' . h(ucfirst($first['device'])) . '</b> · ' . h($first['browser']) . ' on ' . h($first['os'])
           . ($first['country'] ? ' · ' . adm_flag($first['country']) . ' ' . h($first['country']) : '') . ($first['tz'] ? ' · <span class="note">' . h($first['tz']) . '</span>' : '') . '</span><span class="mono note">' . h(sr_local_time($first['ts'], 'd M, H:i')) . ' · ' . h(adm_ago($last['ts'])) . '</span></div>';
        echo '<div class="path"><span class="tagc">' . h(adm_source_label($first['source'])) . ($first['ref_host'] ? ' · ' . h($first['ref_host']) : '') . '</span>';
        foreach ($s['rows'] as $i => $x) echo ($i ? '<i>→</i>' : '') . '<span class="mono">' . h($x['path']) . '</span>';
        foreach (array_unique($s['ev'] ?? []) as $e) echo '<span class="tagc ' . (['whatsapp' => 'wa', 'call' => 'call'][$e] ?? 'f') . '">' . h(['whatsapp' => 'WhatsApp click', 'call' => 'Call tap', 'form_start' => 'Started form', 'form_sent' => 'Sent form', 'calc' => 'Calculator'][$e] ?? $e) . '</span>';
        echo '</div><div class="note">' . count($s['rows']) . ' page' . (count($s['rows']) === 1 ? '' : 's') . ' · ' . ($total ? adm_dur((float) $total) . ' on site' : 'time not measured') . ($maxScroll ? ' · scrolled up to ' . $maxScroll . '%' : '') . ($first['screen_w'] ? ' · screen ' . (int) $first['screen_w'] . 'px' : '') . ($first['lang'] ? ' · ' . h($first['lang']) : '') . '</div></div>';
    }
    echo '</div>';
}

// ---------------------------------------------------------------- Security
function adm_view_security(PDO $db, array $ctx): void {
    adm_topbar('Security', 'Who can sign in, and what happened on this page.');
    $cur = adm_trusted_device_any($db);
    $devs = $db->query('SELECT * FROM admin_devices ORDER BY revoked, last_seen DESC LIMIT 30')->fetchAll();
    echo '<div class="grid g2" style="margin-bottom:1rem"><div class="card" style="--i:0"><h3>Trusted devices<small>password only, from these addresses</small></h3>';
    if (!$devs) echo '<div class="empty">None yet.</div>';
    foreach ($devs as $d) {
        $isMe = $cur && (int) $cur['id'] === (int) $d['id'];
        echo '<div class="sw"><div style="flex:1"><b>' . h($d['label']) . '</b>' . ($isMe ? ' <span class="tagc new">This device</span>' : '') . ($d['revoked'] ? ' <span class="tagc">Removed</span>' : '')
           . '<div class="note">Added ' . h(sr_local_time($d['created_at'], 'd M Y')) . ' · last used ' . h(adm_ago($d['last_seen'])) . '<br>Addresses: <span class="mono">' . h(implode(', ', adm_ips($d['ips']))) . '</span></div></div>';
        if (!$d['revoked']) echo '<form method="post"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="' . (int) $d['id'] . '"><button class="btn danger sm">Remove</button></form>';
        echo '</div>';
    }
    echo '<p class="note" style="margin-top:.8rem">A device is trusted by a private marker in the browser plus its network address. If either changes, a new emailed code is needed once. Mobile data addresses change often, so expect a code now and then on your phone.</p></div>';
    echo '<div class="card" style="--i:1"><h3>Change password</h3><form method="post" style="display:grid;gap:.7rem"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="password">'
       . '<label class="f">Current password<input type="password" name="current" autocomplete="current-password" required></label><label class="f">New password (12 or more characters)<input type="password" name="new" minlength="12" autocomplete="new-password" required></label>'
       . '<label class="f">Repeat new password<input type="password" name="new2" minlength="12" autocomplete="new-password" required></label><button class="btn" style="justify-self:start">Change password</button></form>'
       . '<p class="note" style="margin-top:.8rem">Changing it signs out every other session. Use a password you use nowhere else.</p>'
       . '<h3 style="margin-top:1.4rem">Alert email</h3><form method="post" style="display:grid;gap:.7rem"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="email">'
       . '<label class="f">Codes and alerts go to<input type="email" name="email" value="' . h(sr_alert_email()) . '" required></label><label class="f">Current password<input type="password" name="current" required></label><button class="btn ghost" style="justify-self:start">Save email</button></form></div></div>';
    echo '<div class="grid g2"><div class="card" style="--i:2"><h3>Sign-in log<small>last 40</small></h3>';
    $log = $db->query('SELECT * FROM admin_log ORDER BY id DESC LIMIT 40')->fetchAll();
    if (!$log) echo '<div class="empty">No entries yet.</div>'; else {
        echo '<table><tbody>'; $names = ['login_ok' => 'Signed in', 'login_fail' => 'Wrong password', 'login_blocked' => 'Blocked (too many tries)', 'password_ok' => 'Password right, code needed', 'code_sent' => 'Code emailed', 'code_fail' => 'Wrong code', 'code_expired' => 'Code expired', 'device_registered' => 'New device added', 'logout' => 'Signed out', 'session_end' => 'Session ended', 'password_changed' => 'Password changed', 'device_revoked' => 'Device removed', 'signout_all' => 'Signed out everywhere', 'settings' => 'Settings saved', 'lead_deleted' => 'Request deleted', 'email_changed' => 'Alert email changed', 'purge_visits' => 'Visitor records deleted', 'export' => 'Downloaded CSV'];
        foreach ($log as $x) echo '<tr class="row"><td>' . ($x['ok'] ? '<span class="up">●</span>' : '<span class="down">●</span>') . ' ' . h($names[$x['event']] ?? $x['event']) . '<div class="note">' . h($x['note']) . '</div></td><td class="mono">' . h($x['ip']) . '</td><td class="note">' . h(sr_local_time($x['ts'], 'd M H:i')) . '</td></tr>';
        echo '</tbody></table>'; }
    echo '</div><div class="card" style="--i:3"><h3>Emergency</h3><p class="note" style="margin-bottom:1rem">If you lose a phone or think someone saw your password: press this, then change the password. Every device and session is removed and each address needs a new emailed code.</p>'
       . '<form method="post" onsubmit="return confirm(\'Sign out everywhere and remove every trusted device?\')"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="signout_all"><button class="btn danger">Sign out everywhere</button></form></div></div>';
}

// ---------------------------------------------------------------- Settings
function adm_view_settings(PDO $db, array $ctx): void {
    adm_topbar('Settings', 'Switches that change how the website behaves, live.');
    $on = fn($k, $d = '1') => sr_setting($k, $d) === '1' ? ' checked' : '';
    $pvN = (int) $db->query('SELECT COUNT(*) FROM pageviews')->fetchColumn(); $evN = (int) $db->query('SELECT COUNT(*) FROM events')->fetchColumn(); $ldN = (int) $db->query('SELECT COUNT(*) FROM contact_requests')->fetchColumn();
    echo '<div class="grid g2" style="margin-bottom:1rem"><div class="card" style="--i:0"><h3>Website controls</h3><form method="post"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="settings">'
       . '<label class="sw"><input type="checkbox" name="form_open" value="1"' . $on('form_open') . '><span><b>Contact form is open</b><br><span class="note">Turn off to pause new requests. Visitors are sent to WhatsApp instead.</span></span></label>'
       . '<label class="sw"><input type="checkbox" name="mail_instant" value="1"' . $on('mail_instant') . '><span><b>Email me every new request</b><br><span class="note">Sent the moment the form is submitted.</span></span></label>'
       . '<label class="sw"><input type="checkbox" name="mail_daily" value="1"' . $on('mail_daily') . '><span><b>Daily summary email</b><br><span class="note">Every morning at about 9:00 Pakistan time, when there is something to report.</span></span></label>'
       . '<label class="sw"><input type="checkbox" name="track_on" value="1"' . $on('track_on') . '><span><b>Record visitor activity</b><br><span class="note">Turn off to stop storing page views and clicks. Requests are not affected.</span></span></label>'
       . '<label class="sw" style="align-items:center"><span style="flex:1"><b>Keep detailed visitor records for</b><br><span class="note">Older rows are deleted every night. Daily page totals are kept.</span></span><span style="width:110px"><input type="number" name="keep_days" min="14" max="365" value="' . (int) sr_setting('keep_days', '90') . '"> </span></label>'
       . '<button class="btn" style="margin-top:.8rem">Save settings</button></form></div>';
    $hdr = []; foreach (['HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY', 'HTTP_X_FORWARDED_FOR', 'HTTP_CF_CONNECTING_IP'] as $k) $hdr[$k] = isset($_SERVER[$k]) ? 'present' : 'absent';
    echo '<div class="card" style="--i:1"><h3>Diagnostics</h3><dl class="kv"><dt>Database</dt><dd class="up">Connected (' . h(sr_driver($db)) . ')</dd><dt>Alert email</dt><dd>' . h(adm_mask(sr_alert_email())) . '</dd><dt>Stored</dt><dd>' . $ldN . ' requests · ' . $pvN . ' page views · ' . $evN . ' clicks</dd>'
       . '<dt>Your address</dt><dd class="mono">' . h($ctx['ip']) . '</dd><dt>Country seen</dt><dd>' . h(sr_country() ?: 'Not provided by the server') . '</dd>';
    foreach ($hdr as $k => $v) echo '<dt class="mono" style="font-size:.78rem">' . h(str_replace('HTTP_', '', $k)) . '</dt><dd>' . $v . '</dd>';
    echo '<dt>Daily job</dt><dd>' . (sr_setting('last_cron') ? 'Last ran ' . h(adm_ago((string) sr_setting('last_cron'))) : 'Has not run yet') . '</dd></dl>'
       . '<form method="post" style="margin-top:1rem"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="test_mail"><button class="btn ghost sm">Send a test email</button></form>'
       . '<p class="note" style="margin-top:.8rem">City-level location is not collected: it would need a paid outside lookup service. Country appears only if Hostinger passes it to the site.</p></div></div>';
    $nt = sr_setting('notice_text', ''); $nl = sr_setting('notice_link', ''); $nll = sr_setting('notice_link_label', '');
    echo '<div class="grid g2" style="margin-bottom:1rem"><div class="card" style="--i:2"><h3>Site notice<small>shows on every page of the website</small></h3><form method="post" style="display:grid;gap:.7rem">' . '<input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="notice">'
       . '<label class="sw" style="border:0;padding:0"><input type="checkbox" name="notice_on" value="1"' . $on('notice_on', '0') . '><span><b>Show the notice</b><br><span class="note">A small dismissible bar at the bottom. Good for holidays, new hours or an offer.</span></span></label>'
       . '<label class="f">Message<input type="text" name="notice_text" maxlength="140" value="' . h($nt) . '" placeholder="Our office is closed on 14 August. WhatsApp replies resume the next day."></label>'
       . '<div class="formgrid" style="margin:0"><label class="f">Button text (optional)<input type="text" name="notice_link_label" maxlength="24" value="' . h($nll) . '" placeholder="Chat with us"></label><label class="f">Button link (optional)<input type="text" name="notice_link" maxlength="200" value="' . h($nl) . '" placeholder="https://wa.me/923152552692 or /contact"></label></div>'
       . ($nt ? '<div class="preview"><span>' . h($nt) . '</span>' . ($nll ? '<a>' . h($nll) . '</a>' : '') . '</div>' : '')
       . '<button class="btn" style="justify-self:start">Save notice</button></form></div>'
       . '<div class="card" style="--i:3"><h3>Backup</h3><p class="note" style="margin-bottom:1rem;line-height:1.6">Download everything as one file: requests, settings and the last ' . (int) sr_setting('keep_days', '90') . ' days of visitor records. Passwords and sign-in data are never included. Keep a copy now and then.</p>'
       . '<a class="btn" href="/admin?export=backup">Download backup (JSON)</a><p class="note" style="margin:1rem 0 .4rem">Or just the tables:</p><a class="btn ghost sm" href="/admin?export=leads">Requests CSV</a> <a class="btn ghost sm" href="/admin?export=visits">Visitors CSV</a></div></div>';
    echo '<div class="card" style="--i:4"><h3>What this website collects</h3><p class="note" style="line-height:1.7">Browsing visitors: page, referrer site, device type, browser, system, screen width, language, timezone, country (if available), time on page, scroll depth and clicks on WhatsApp, call and the form. A daily-changing scrambled id groups one visitor\'s pages for a day. No IP address, name or cookie is stored for them. '
       . 'People who send the form: what they typed, plus their IP address, device and the page they came from. Your own visits are skipped on trusted devices. The privacy page says the same.</p>'
       . '<form method="post" data-confirm style="margin-top:1rem;display:flex;gap:.8rem;align-items:center;flex-wrap:wrap"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="purge_visits"><label class="note"><input type="checkbox" name="confirm" value="yes" style="width:auto"> Delete every visitor record</label><button class="btn danger sm">Delete visitor records</button></form></div>';
}

// ---------------------------------------------------------------- CSV
function adm_csv_cell($v): string {
    $v = (string) $v;
    if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) $v = "'" . $v; // spreadsheet formula protection
    return '"' . str_replace('"', '""', $v) . '"';
}
function adm_export(PDO $db, string $what): void {
    adm_log($db, 'export', true, $what);
    if ($what === 'backup') {
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="solarrequests-backup-' . gmdate('Y-m-d') . '.json"');
        $keys = ['form_open', 'mail_instant', 'mail_daily', 'track_on', 'keep_days', 'notice_on', 'notice_text', 'notice_link', 'notice_link_label', 'notify_email'];
        $set = []; foreach ($keys as $k) $set[$k] = sr_setting($k);
        echo json_encode(['made' => gmdate('c'), 'settings' => $set,
            'requests' => $db->query('SELECT * FROM contact_requests ORDER BY id')->fetchAll(),
            'pageviews' => $db->query('SELECT * FROM pageviews ORDER BY id DESC LIMIT 50000')->fetchAll(),
            'events' => $db->query('SELECT * FROM events ORDER BY id DESC LIMIT 50000')->fetchAll()], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="solarrequests-' . $what . '-' . gmdate('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    if ($what === 'leads') {
        $cols = ['created_at', 'status', 'name', 'company', 'phone', 'city', 'team_size', 'interest', 'message', 'note', 'source', 'ref_host', 'landing', 'device', 'browser', 'os', 'country', 'ip'];
        $rows = $db->query('SELECT ' . implode(',', $cols) . ' FROM contact_requests ORDER BY id DESC')->fetchAll();
    } else {
        $cols = ['ts', 'path', 'landing', 'source', 'ref_host', 'device', 'browser', 'os', 'screen_w', 'lang', 'tz', 'country', 'dur', 'scroll'];
        $rows = $db->query('SELECT ' . implode(',', $cols) . ' FROM pageviews ORDER BY id DESC LIMIT 50000')->fetchAll();
    }
    echo implode(',', array_map('adm_csv_cell', $cols)) . "\r\n";
    foreach ($rows as $r) echo implode(',', array_map(fn($c) => adm_csv_cell($r[$c] ?? ''), $cols)) . "\r\n";
}


// ---------------------------------------------------------------- Companies (installer app logins)
function adm_view_companies(PDO $db, array $ctx): void {
    require_once __DIR__ . '/_ai.php';
    $csrf = '<input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '">';
    adm_topbar('Companies', 'Installer companies using the app at /app. You create each login here.');
    $aiC = ai_cfg(); $fromFile = !empty(sr_config()['AI_API_KEY']);
    $hint = $aiC['key'] !== '' ? ('ends in ' . h(substr($aiC['key'], -4))) : '';
    echo '<div class="card" style="margin-bottom:1rem"><h3>Connections</h3><p>AI provider: <b>' . (ai_connected() ? 'connected' : 'not connected') . '</b>' . ($hint !== '' ? ' (key ' . $hint . ($fromFile ? ', from the settings file' : ', saved here') . ', model ' . h($aiC['model']) . ')' : '') . '</p>';
    if (!$fromFile) {
        echo '<form method="post" style="display:grid;gap:.6rem;margin-top:.8rem;max-width:520px">' . $csrf . '<input type="hidden" name="action" value="ai_save"><input type="hidden" name="back" value="companies">'
            . '<label class="f">AI key<input type="password" name="ai_key" autocomplete="off" placeholder="' . ($hint !== '' ? 'Saved. Paste a new key only to replace it' : 'Paste the key from app.haimaker.ai') . '" maxlength="300"></label>'
            . '<label class="f">Model<input type="text" name="ai_model" value="' . h($aiC['model'] !== '' ? $aiC['model'] : AI_DEFAULT_MODEL) . '" maxlength="80"></label>'
            . '<div style="display:flex;gap:.6rem;flex-wrap:wrap"><button class="btn sm" type="submit">Save</button></div></form>';
        echo '<div style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.6rem"><form method="post">' . $csrf . '<input type="hidden" name="action" value="ai_test"><input type="hidden" name="back" value="companies"><button class="btn ghost sm" type="submit">Test the connection</button></form>'
            . ($hint !== '' ? '<form method="post" data-confirm>' . $csrf . '<input type="hidden" name="action" value="ai_clear"><input type="hidden" name="back" value="companies"><button class="btn danger sm" type="submit">Remove saved key</button></form>' : '') . '</div>';
        echo '<p class="note" style="margin-top:.7rem">The key is stored encrypted and is never shown again. Calls go to ' . h(AI_DEFAULT_BASE) . '. WhatsApp keys still go in the private settings file.</p>';
    } else {
        echo '<div style="margin-top:.6rem"><form method="post">' . $csrf . '<input type="hidden" name="action" value="ai_test"><input type="hidden" name="back" value="companies"><button class="btn ghost sm" type="submit">Test the connection</button></form></div><p class="note">The AI key comes from the private settings file on the host.</p>';
    }
    echo '</div>';
    if (!empty($_SESSION['new_company_pw'])) {
        [$em, $pw] = $_SESSION['new_company_pw']; unset($_SESSION['new_company_pw']);
        echo '<div class="msg ok" style="margin-bottom:1rem">Login for <b>' . h($em) . '</b>. Temporary password: <b class="mono">' . h($pw) . '</b>. Send it to them on WhatsApp now. It is shown once, and they must change it at first login.</div>';
    }
    echo '<details class="card add" style="animation:none;margin-bottom:1rem" open><summary><span class="btn sm">+ New company</span></summary><form method="post">' . $csrf . '<input type="hidden" name="action" value="company_add"><input type="hidden" name="back" value="companies"><div class="formgrid">'
        . '<label class="f">Company name<input type="text" name="name" required maxlength="120"></label><label class="f">City<input type="text" name="city" maxlength="60"></label>'
        . '<label class="f">Owner name<input type="text" name="owner" required maxlength="80"></label><label class="f">Owner email<input type="email" name="email" required maxlength="120"></label></div><button class="btn sm" type="submit" style="margin-top:.7rem">Create company and login</button></form></details>';
    $rows = $db->query('SELECT c.*, (SELECT COUNT(*) FROM ap_users u WHERE u.company_id = c.id) AS users, (SELECT COUNT(*) FROM ap_enquiries e WHERE e.company_id = c.id) AS enq, (SELECT COUNT(*) FROM ap_quotes q WHERE q.company_id = c.id) AS quotes, (SELECT COUNT(*) FROM ap_usage a WHERE a.company_id = c.id) AS ai FROM ap_companies c ORDER BY c.id DESC')->fetchAll();
    echo '<div class="card"><div class="scroll"><table><thead><tr><th>Company</th><th>Status</th><th>Trial ends</th><th>Use</th><th></th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="5" class="note">No companies yet.</td></tr>';
    foreach ($rows as $c) {
        $f = fn($a, $label, $extra = '', $cls = 'btn ghost sm') => '<form method="post" style="display:inline">' . $csrf . '<input type="hidden" name="action" value="' . $a . '"><input type="hidden" name="back" value="companies"><input type="hidden" name="id" value="' . (int) $c['id'] . '">' . $extra . '<button class="' . $cls . '" type="submit">' . $label . '</button></form> ';
        echo '<tr><td><b>' . h($c['name']) . '</b><br><span class="note">' . h($c['city']) . ' · ' . h(sr_local_time($c['created_at'], 'd M Y')) . '</span></td><td>' . h($c['status']) . '</td><td class="mono">' . h($c['trial_ends'] ?: '–') . '</td><td class="note">' . (int) $c['users'] . ' users · ' . (int) $c['enq'] . ' enquiries · ' . (int) $c['quotes'] . ' quotes · ' . (int) $c['ai'] . ' AI calls</td><td>'
            . $f('company_extend', '+7 days trial') . ($c['status'] === 'paused' ? $f('company_status', 'Resume', '<input type="hidden" name="to" value="active">') : $f('company_status', 'Pause', '<input type="hidden" name="to" value="paused">')) . $f('company_reset', 'Reset owner password') . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
    adm_wa_cards($db, $ctx, $csrf);
}

// WhatsApp link per company (pilot route through a Whapi.Cloud channel). The token is stored encrypted and never shown again.
function adm_wa_cards(PDO $db, array $ctx, string $csrf): void {
    require_once __DIR__ . '/_wa.php';
    $cos = $db->query('SELECT id, name FROM ap_companies ORDER BY id DESC')->fetchAll();
    if (!$cos) return;
    echo '<h3 style="margin:1.4rem 0 .5rem">WhatsApp link for each company</h3><p class="note" style="margin-bottom:.8rem">Pilot route, not the official Meta service. In Whapi.Cloud make one channel per company, scan the code with that company\'s spare number, copy the channel token here, then paste the address shown below into the channel\'s webhook settings (event: messages, mode: post). WhatsApp can ban a number linked this way, so the owner must accept that in writing first.</p>';
    foreach ($cos as $c) {
        $cid = (int) $c['id'];
        $has = wa_token($db, $cid) !== ''; $ack = wa_kv_get($db, $cid, 'wa_ack') === '1'; $on = wa_kv_get($db, $cid, 'wa_on') === '1';
        $hid = '<input type="hidden" name="back" value="companies"><input type="hidden" name="id" value="' . $cid . '">';
        echo '<div class="card" style="margin-bottom:1rem"><h3>' . h($c['name']) . ' <span class="note">· ' . (wa_ready($db, $cid) ? 'connected' : 'not connected') . ' · token ' . ($has ? 'saved' : 'not saved') . '</span></h3>';
        echo '<form method="post" style="display:grid;gap:.6rem;max-width:560px;margin-top:.6rem">' . $csrf . '<input type="hidden" name="action" value="wa_save">' . $hid
            . '<label class="f">Whapi channel token<input type="password" name="wa_token" autocomplete="off" maxlength="200" placeholder="' . ($has ? 'Saved. Paste a new token only to replace it' : 'Paste the channel token') . '"></label>'
            . '<label class="sw"><input type="checkbox" name="wa_ack" value="1"' . ($ack ? ' checked' : '') . '><span>The owner accepted in writing that WhatsApp can block this number.</span></label>'
            . '<label class="sw"><input type="checkbox" name="wa_on" value="1"' . ($on ? ' checked' : '') . '><span>Switch WhatsApp on for this company.</span></label>'
            . '<div><button class="btn sm" type="submit">Save</button></div></form>';
        if ($has) {
            echo '<p class="note" style="margin-top:.8rem">Webhook address for this company (keep it private):</p><p class="mono" style="word-break:break-all;user-select:all">' . h(wa_webhook_url($db, $cid)) . '</p>';
            echo '<form method="post" style="display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.6rem">' . $csrf . '<input type="hidden" name="action" value="wa_test">' . $hid . '<input type="text" name="to" inputmode="tel" placeholder="Your own number, 0300 1234567" maxlength="20" style="max-width:240px"><button class="btn ghost sm" type="submit">Send a test message</button></form>';
        }
        echo '</div>';
    }
}
