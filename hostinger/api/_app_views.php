<?php
if (!defined('SR_APP')) { http_response_code(404); exit; }

const AP_STAGES = ['new' => 'New', 'bill' => 'Bill received', 'quote' => 'Quote sent', 'survey' => 'Survey booked', 'won' => 'Won', 'lost' => 'Lost'];
const AP_DISCOS = ['LESCO', 'K-Electric', 'IESCO', 'FESCO', 'GEPCO', 'MEPCO', 'PESCO', 'HESCO', 'SEPCO', 'QESCO', 'TESCO', 'Other'];
const AP_FILE_STAGES = ['docs' => 'Collecting documents', 'submitted' => 'Submitted to DISCO', 'inspection' => 'Inspection', 'agreement' => 'Agreement', 'meter' => 'Meter change', 'done' => 'Done'];
const AP_DOCS = ['CNIC copy', 'Latest electricity bill', 'Proof of ownership', 'Sanctioned load letter', 'Single-line diagram', 'Equipment datasheets', 'Signed application', 'Signed agreement'];

function ap_opts(array $list, ?string $sel, bool $assoc = false): string {
    $o = '';
    foreach ($list as $k => $v) { $val = $assoc ? $k : $v; $o .= '<option value="' . h($val) . '"' . ((string) $val === (string) $sel ? ' selected' : '') . '>' . h($v) . '</option>'; }
    return $o;
}
function ap_form(string $csrf, string $a, string $inner, array $extra = [], string $class = ''): string {
    return '<form method="post" class="' . h($class) . '">' . ap_hidden($csrf, $a, $extra) . $inner . '</form>';
}
function ap_conn_notice(): string {
    $m = [];
    if (!ai_connected()) $m[] = 'AI reading and drafting is not connected yet';
    if (!wa_connected()) $m[] = 'WhatsApp is not connected yet, so nothing is sent automatically';
    return $m ? '<div class="notice" style="margin-bottom:1rem"><strong>Not connected yet:</strong> ' . h(implode('. ', $m)) . '. You can log, plan and prepare everything here now. We switch the connections on with you during setup.</div>' : '';
}
function ap_wa_link(?string $phone, string $text = ''): string {
    $n = sr_wa_number((string) $phone);
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function ap_v_tools(PDO $db, array $me, string $csrf): void {
    $list = ap_tools_list();
    $cur = (string) ($_GET['t'] ?? '');
    echo '<style>' . ap_wb_css() . '</style>';
    if (isset($list[$cur])) {
        $cid = (int) $me['company_id'];
        $r = ap_rates($db, $cid);
        $lines = [];
        $map = ['panel_per_w' => 'Panels: Rs %s per watt', 'inverter_per_kw' => 'Inverter: Rs %s per kW', 'structure_per_kw' => 'Structure: Rs %s per kW', 'wiring_per_kw' => 'Cables and breakers: Rs %s per kW', 'labour_per_kw' => 'Installation: Rs %s per kW', 'battery_per_kwh' => 'Battery: Rs %s per kWh'];
        foreach ($map as $k => $fmt) if ($r[$k] !== null) $lines[] = sprintf($fmt, rtrim(rtrim(number_format($r[$k], 2, '.', ''), '0'), '.'));
        $cfg = ['tool' => $cur, 'company' => (string) $me['company_name'], 'rates' => implode("\n", $lines)];
        echo '<div id="wb" data-cfg="' . h(json_encode($cfg, JSON_UNESCAPED_UNICODE)) . '" aria-live="polite"><p class="muted">Loading the tool…</p></div>'
            . '<noscript><div class="notice err">This tool needs JavaScript. Turn it on in your browser and reload.</div></noscript>'
            . '<script>' . ap_wb_js() . '</script>';
        return;
    }
    $t = [
        ['solar-setup-checker', 'Setup checker', 'Check the panels, inverter and battery against each other before you connect anything.', 'sliders', 'Photo or typed'],
        ['electricity-bill-checker', 'Bill checker', 'Read a customer bill, check the sums, and get a correction letter if something is wrong.', 'receipt', 'Photo or typed'],
        ['solar-quotation-maker', 'Quotation', 'Describe the job in your own words and get a clean quotation with your company name.', 'doc', 'Your rates'],
        ['inverter-error-codes', 'Inverter errors', 'What the error on the screen means and what is safe to check first.', 'terminal', 'Photo or typed'],
        ['load-extension-application', 'Load extension', 'A ready application to the electricity company for more load or a three phase connection.', 'bolt', 'Photo optional'],
    ];
    $paths = ['sliders' => 'M4 7h9M17 7h3M4 17h3M11 17h9M13 4v6M7 14v6', 'receipt' => 'M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM8 8h8M8 12h8M8 16h4', 'doc' => 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5', 'terminal' => 'M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1zM7 10l2.5 2L7 14M12 15h5', 'bolt' => 'M13 3L5 14h6l-1 7 8-11h-6z'];
    $svg = fn(string $d) => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    echo '<div class="wbh"><div class="wbh-in"><b>Everyday jobs, done in a minute</b><p>Each tool works with your own numbers. Photos are optional, and every answer can be printed or copied. Check the result before you act on it.</p></div><div class="wbh-grid">';
    foreach ($t as $i => [$s, $n, $d, $ico, $tag]) {
        echo '<a class="card wbh-c" style="--i:' . $i . '" href="' . ap_url('tools') . '?t=' . h($s) . '"><div class="wbh-t"><span class="wbh-i">' . $svg($paths[$ico]) . '</span><h3>' . h($n) . '</h3></div><p>' . h($d) . '</p><div class="wbh-f"><span class="chip">' . h($tag) . '</span><span class="wbh-go">Open ' . $svg('M5 12h14M13 6l6 6-6 6') . '</span></div></a>';
    }
    echo '</div></div>';
}

function ap_views(): array {
    return [
        'today' => ['title' => 'Your day', 'sub' => 'What we did for you, and the few things that need your OK.', 'render' => 'ap_v_today'],
        'chats' => ['title' => 'Conversations', 'sub' => 'Every customer chat in one place.', 'render' => 'ap_v_chats'],
        'enquiries' => ['title' => 'Customers', 'sub' => 'Everyone who wrote to you. Your assistant keeps this up to date.', 'render' => 'ap_v_enquiries'],
        'enquiry' => ['title' => 'Customer', 'sub' => '', 'render' => 'ap_v_enquiry'],
        'quotes' => ['title' => 'Quotes', 'sub' => 'Built from your own rates. Nothing goes out until a person approves it.', 'render' => 'ap_v_quotes'],
        'quote' => ['title' => 'Quote', 'sub' => '', 'render' => 'ap_v_quote'],
        'battery' => ['title' => 'Battery follow-up', 'sub' => 'Past customers who agreed to hear from you.', 'render' => 'ap_v_battery'],
        'files' => ['title' => 'Net billing files', 'sub' => 'Where each DISCO file stands.', 'render' => 'ap_v_files'],
        'aftersales' => ['title' => 'After-sales', 'sub' => 'Warranty register, care reminders and faults.', 'render' => 'ap_v_after'],
        'tools' => ['title' => 'Workbench', 'sub' => 'The everyday jobs of an install, in one place. Pick one to start.', 'render' => 'ap_v_tools'],
        'reports' => ['title' => 'Reports', 'sub' => 'The evening report, and your data as files.', 'render' => 'ap_v_reports'],
        'settings' => ['title' => 'Settings', 'sub' => 'Your rates, wording, team and connections.', 'render' => 'ap_v_settings'],
        'more' => ['title' => 'More', 'sub' => '', 'render' => 'ap_v_more'],
    ];
}

function ap_v_more(PDO $db, array $me, string $csrf): void {
    echo '<div class="grid">';
    foreach ([['battery', 'Battery follow-up', 'bell'], ['files', 'Net billing files', 'file'], ['aftersales', 'After-sales', 'wrench'], ['reports', 'Reports', 'report'], ['settings', 'Settings', 'gear']] as [$k, $l, $i])
        echo '<a class="card rowlink" href="' . ap_url($k) . '">' . ap_icon($i) . '<strong>' . h($l) . '</strong></a>';
    echo '<div class="card"><h3>Appearance</h3>' . ap_themebar() . '</div><a class="card" style="text-decoration:none" href="/app/logout">Log out</a></div>';
}

function ap_clean_due(array $s): string {
    $base = $s['last_clean'] ?: $s['installed_on'];
    return date('Y-m-d', strtotime($base . ' +' . max(1, (int) $s['clean_every']) . ' months'));
}

function ap_stage_chip(string $stage): string {
    $c = ['new' => 'blue', 'bill' => 'warn', 'quote' => 'warn', 'survey' => 'warn', 'won' => 'ok', 'lost' => 'bad'][$stage] ?? '';
    return '<span class="chip ' . $c . '">' . h(AP_STAGES[$stage] ?? $stage) . '</span>';
}

function ap_v_enquiries(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $rows = ap_all($db, 'SELECT * FROM ap_enquiries WHERE company_id = ? ORDER BY needs_you DESC, updated_at DESC', [$cid]);
    $f = preg_replace('/[^a-z]/', '', (string) ($_GET['f'] ?? 'all'));
    $groups = ['all' => ['Everyone', fn($r) => true], 'needs' => ['Needs you', fn($r) => $r['needs_you'] && !in_array($r['stage'], ['won', 'lost'], true)],
        'open' => ['In progress', fn($r) => in_array($r['stage'], ['new', 'bill', 'quote', 'survey'], true)], 'won' => ['Won', fn($r) => $r['stage'] === 'won'], 'lost' => ['Lost', fn($r) => $r['stage'] === 'lost']];
    if (!isset($groups[$f])) $f = 'all';
    if ($rows) {
        echo '<nav class="fchips" aria-label="Filter">';
        foreach ($groups as $k => [$l, $fn]) echo '<a href="' . ap_url('enquiries', $k === 'all' ? [] : ['f' => $k]) . '"' . ($k === $f ? ' class="on"' : '') . '>' . h($l) . '<span>' . count(array_filter($rows, $fn)) . '</span></a>';
        echo '</nav>';
        $show = array_filter($rows, $groups[$f][1]);
        if (!$show) echo '<p class="empty card">Nobody here right now.</p>';
        else {
            echo '<div class="clist">';
            foreach ($show as $r) {
                $sub = trim(($r['city'] ?: '') . ($r['monthly_bill'] ? ' · Rs ' . number_format((int) $r['monthly_bill']) . ' a month' : ''), ' ·');
                echo '<a class="crow' . ($r['needs_you'] ? ' needs' : '') . '" href="' . ap_url('enquiry', ['id' => $r['id']]) . '"><span class="av" aria-hidden="true">' . h(strtoupper(mb_substr(trim((string) $r['name']) ?: '?', 0, 1))) . '</span><span><b>' . h($r['name']) . '</b><span class="muted">' . h($sub !== '' ? $sub : 'Details still to come') . '</span></span><span class="end">'
                    . ($r['needs_you'] ? '<span class="chip warn">Needs you</span>' : ap_stage_chip($r['stage'])) . '<span class="muted small">' . h(ap_ago($r['updated_at'])) . '</span></span></a>';
            }
            echo '</div>';
        }
    } else {
        echo '<div class="card empty"><h2>No customers yet</h2><p class="muted" style="max-width:46ch;margin:.4rem auto 0">When a customer writes to your WhatsApp number, your assistant adds them here, replies, and asks you only when it needs a person.</p></div>';
    }
    echo '<details class="card" style="margin-top:1.2rem"' . ($rows ? '' : ' open') . '><summary>Add a customer yourself</summary><div style="margin-top:.8rem"><p class="muted small" style="margin-bottom:.8rem">Only for someone who phoned or walked in. Customers who write to you are added automatically.</p>'
        . ap_form($csrf, 'enq_add',
            '<div class="formrow"><label class="f">Name<input type="text" name="name" required maxlength="80"></label><label class="f">WhatsApp number<input type="tel" name="phone" maxlength="20" placeholder="0300 1234567"></label><label class="f">City<input type="text" name="city" maxlength="60"></label></div>'
            . '<div class="formrow" style="margin-top:.6rem"><label class="f">DISCO<select name="disco"><option value="">Not known</option>' . ap_opts(AP_DISCOS, null) . '</select></label><label class="f">Monthly bill (Rs)<input type="number" name="monthly_bill" min="0" max="9999999"></label><label class="f">Sanctioned load (kW)<input type="number" step="0.1" name="sanctioned_kw" min="0" max="999"></label></div>'
            . '<label class="f" style="margin-top:.6rem">Note<textarea name="note" maxlength="1000"></textarea></label><div style="margin-top:.7rem"><button class="btn" type="submit">Save customer</button></div>')
        . '</div></details>';
}

function ap_get_enquiry(PDO $db, int $cid): ?array { return ap_row($db, 'SELECT * FROM ap_enquiries WHERE id = ? AND company_id = ?', [(int) ($_GET['id'] ?? 0), $cid]); }

function ap_v_enquiry(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $e = ap_get_enquiry($db, $cid);
    if (!$e) { echo '<p class="empty">That customer was not found. <a href="' . ap_url('enquiries') . '">Back to customers</a></p>'; return; }
    $id = (int) $e['id'];
    $msgs = ap_all($db, 'SELECT * FROM ap_messages WHERE company_id = ? AND enquiry_id = ? ORDER BY ts, id', [$cid, $id]);
    echo ap_conn_notice() . '<p style="margin-bottom:1rem"><a href="' . ap_url('enquiries') . '">&larr; All customers</a></p>';
    echo '<div class="chead"><span class="av" aria-hidden="true">' . h(strtoupper(mb_substr(trim((string) $e['name']) ?: '?', 0, 1))) . '</span><div><h2>' . h($e['name']) . '</h2><span class="muted">' . h(trim(($e['city'] ?: '') . ($e['phone'] ? ' · ' . $e['phone'] : ''), ' ·')) . '</span></div><span style="margin-left:auto">' . ($e['needs_you'] ? '<span class="chip warn">Needs you</span> ' : '') . ap_stage_chip($e['stage']) . '</span></div>';
    echo '<div class="grid g2" style="align-items:start"><div class="card"><h2>Conversation</h2><div class="thread">';
    if (!$msgs) echo '<p class="empty">Nothing yet. When this customer writes, the chat and your assistant\'s draft reply show up here.</p>';
    foreach ($msgs as $m) {
        $cls = $m['who'] === 'customer' ? 'cust' : ($m['state'] === 'draft' ? 'draft' : 'team');
        echo '<div class="msg ' . $cls . '">' . h($m['body']) . '<small>' . h($m['who'] === 'customer' ? 'Customer' : 'You') . ($m['state'] === 'draft' ? ' · draft, not sent' : '') . ' · ' . ap_ago($m['ts']) . '</small>'
            . ($m['state'] === 'draft' ? '<div class="rowbtns" style="margin-top:.4rem">' . ($e['phone'] ? '<a class="btn sm wa" target="_blank" rel="noopener" href="' . h(ap_wa_link($e['phone'], $m['body'])) . '">Send from WhatsApp</a>' : '')
                . ap_form($csrf, 'msg_sent', '<button class="btn sm ghost" type="submit">I sent it</button>', ['id' => $id, 'mid' => $m['id']]) . '</div>' : '') . '</div>';
    }
    echo '</div><div class="rowbtns" style="margin-top:1rem">' . ap_form($csrf, 'msg_draft', '<button class="btn" type="submit">Draft a reply</button>', ['id' => $id]) . ($e['phone'] ? '<a class="btn wa" target="_blank" rel="noopener" href="' . h(ap_wa_link($e['phone'])) . '">Open WhatsApp</a>' : '') . '</div>'
        . '<p class="muted small" style="margin-top:.5rem">The draft uses your wording and rate sheet. Nothing is sent until you approve it.</p>'
        . '<details style="margin-top:1rem"><summary class="muted small" style="cursor:pointer">Add a message yourself</summary>'
        . ap_form($csrf, 'msg_add', '<label class="f" style="margin-top:.6rem">Message<textarea name="body" required maxlength="2000" placeholder="Paste what the customer wrote"></textarea></label><div class="rowbtns" style="margin-top:.6rem"><button class="btn ghost sm" name="who" value="customer" type="submit">Save as customer message</button><button class="btn ghost sm" name="who" value="team" type="submit">Save as our reply</button></div>', ['id' => $id])
        . '</details></div>';
    $dl = fn($k, $v) => ($v !== null && $v !== '' ? '<dt>' . h($k) . '</dt><dd>' . h($v) . '</dd>' : '');
    echo '<div class="grid"><div class="card"><h2>Their details</h2><dl class="facts">' . $dl('DISCO', $e['disco']) . $dl('Monthly bill', $e['monthly_bill'] ? 'Rs ' . number_format((int) $e['monthly_bill']) : '') . $dl('Sanctioned load', $e['sanctioned_kw'] ? $e['sanctioned_kw'] . ' kW' : '') . $dl('Note', $e['note'])
        . '</dl>' . (!$e['disco'] && !$e['monthly_bill'] && !$e['sanctioned_kw'] ? '<p class="muted small">Nothing yet. Your assistant fills this in from the customer\'s bill and chat.</p>' : '')
        . '<div class="rowbtns" style="margin-top:1rem"><a class="btn ghost" href="' . ap_url('quotes', ['enquiry' => $id]) . '">Make a quote</a></div></div>'
        . ap_bill_card($db, $csrf, $e)
        . '<details class="card"><summary>Edit details</summary><div style="margin-top:.8rem">'
        . ap_form($csrf, 'enq_edit',
            '<div class="formrow"><label class="f">Name<input type="text" name="name" value="' . h($e['name']) . '" required maxlength="80"></label><label class="f">WhatsApp<input type="tel" name="phone" value="' . h($e['phone']) . '" maxlength="20"></label></div>'
            . '<div class="formrow" style="margin-top:.6rem"><label class="f">City<input type="text" name="city" value="' . h($e['city']) . '" maxlength="60"></label><label class="f">DISCO<select name="disco"><option value="">Not known</option>' . ap_opts(AP_DISCOS, $e['disco']) . '</select></label></div>'
            . '<div class="formrow" style="margin-top:.6rem"><label class="f">Monthly bill (Rs)<input type="number" name="monthly_bill" value="' . h($e['monthly_bill']) . '" min="0"></label><label class="f">Sanctioned load (kW)<input type="number" step="0.1" name="sanctioned_kw" value="' . h($e['sanctioned_kw']) . '" min="0"></label><label class="f">Stage<select name="stage">' . ap_opts(AP_STAGES, $e['stage'], true) . '</select></label></div>'
            . '<label class="f" style="margin-top:.6rem">Note<textarea name="note" maxlength="1000">' . h($e['note']) . '</textarea></label>'
            . '<label style="display:flex;gap:.5rem;align-items:center;margin-top:.6rem"><input type="checkbox" name="needs_you" value="1"' . ($e['needs_you'] ? ' checked' : '') . '> Needs a person (price, discount, complaint)</label>'
            . '<div style="margin-top:.8rem"><button class="btn" type="submit">Save</button></div>', ['id' => $id])
        . '</div></details></div></div>';
}

function ap_v_chats(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    echo ap_conn_notice();
    $rows = ap_all($db, 'SELECT e.*, (SELECT body FROM ap_messages m WHERE m.enquiry_id = e.id AND m.company_id = e.company_id ORDER BY m.ts DESC, m.id DESC LIMIT 1) AS last_body FROM ap_enquiries e WHERE e.company_id = ? ORDER BY e.updated_at DESC LIMIT 60', [$cid]);
    echo '<div class="grid g2" style="align-items:start"><div class="card"><h2>Recent</h2>';
    if (!$rows) echo '<p class="empty">No conversations yet. Add an enquiry and log its first message.</p>';
    foreach ($rows as $r) echo '<a href="' . ap_url('enquiry', ['id' => $r['id']]) . '" style="display:block;text-decoration:none;padding:.6rem 0;border-bottom:1px solid var(--line)"><strong>' . h($r['name']) . '</strong> ' . ($r['needs_you'] ? '<span class="chip warn">Needs you</span>' : '') . '<br><span class="muted small">' . h(mb_strimwidth((string) ($r['last_body'] ?? 'No messages yet'), 0, 90, '…')) . '</span></a>';
    echo '</div><div class="card"><h2>Try the first reply</h2><p class="muted small" style="margin-bottom:.7rem">Paste a customer message to see the draft your wording and rules produce. Nothing is saved or sent.</p>'
        . ap_form($csrf, 'test_chat', '<label class="f">Customer message<textarea name="body" required maxlength="1500" placeholder="Hi, price for 10 kW solar system? My bill is 45,000. I am in Lahore."></textarea></label><button class="btn ink" type="submit" style="margin-top:.6rem">Draft a reply</button>');
    if (!empty($_SESSION['test_out'])) { $o = $_SESSION['test_out']; unset($_SESSION['test_out']); echo '<div class="msg draft" style="margin-top:.8rem;max-width:100%">' . h($o) . '</div>'; }
    echo '</div></div>';
}

function ap_rates(PDO $db, int $cid): array {
    $keys = ['panel_per_w', 'inverter_per_kw', 'structure_per_kw', 'wiring_per_kw', 'labour_per_kw', 'battery_per_kwh', 'file_fee', 'margin_pct', 'valid_days'];
    $r = [];
    foreach ($keys as $k) { $v = ap_kv($db, $cid, 'rate_' . $k, ''); $r[$k] = $v === '' ? null : (float) $v; }
    return $r;
}

function ap_v_quotes(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $rates = ap_rates($db, $cid);
    $ready = $rates['panel_per_w'] !== null && $rates['inverter_per_kw'] !== null;
    $enq = !empty($_GET['enquiry']) ? ap_row($db, 'SELECT * FROM ap_enquiries WHERE id = ? AND company_id = ?', [(int) $_GET['enquiry'], $cid]) : null;
    if (!$ready) echo '<div class="notice" style="margin-bottom:1rem">Add your rate sheet first. The builder only uses prices you enter, never numbers of its own. <a href="' . ap_url('settings') . '#rates">Open the rate sheet</a></div>';
    echo '<div class="grid g2" style="align-items:start"><div class="card"><h2>New quote</h2>'
        . ap_form($csrf, 'quote_add',
            '<label class="f">Customer<input type="text" name="customer" required maxlength="80" value="' . h($enq['name'] ?? '') . '"></label>'
            . '<div class="formrow" style="margin-top:.6rem"><label class="f">System size (kW)<input type="number" step="0.1" name="kw" min="1" max="500" required></label><label class="f">Battery (kWh, optional)<input type="number" step="0.1" name="battery_kwh" min="0" max="500" value="0"></label></div>'
            . '<div class="formrow" style="margin-top:.6rem"><label class="f">DISCO<select name="disco"><option value="">Not known</option>' . ap_opts(AP_DISCOS, $enq['disco'] ?? null) . '</select></label><label class="f">Sanctioned load (kW)<input type="number" step="0.1" name="sanctioned_kw" min="0" value="' . h($enq['sanctioned_kw'] ?? '') . '"></label></div>'
            . '<div style="margin-top:.8rem"><button class="btn" type="submit"' . ($ready ? '' : ' disabled') . '>Build quote</button></div>', $enq ? ['enquiry_id' => $enq['id']] : [])
        . '</div><div class="card"><h2>Your quotes</h2>';
    $rows = ap_all($db, 'SELECT * FROM ap_quotes WHERE company_id = ? ORDER BY id DESC LIMIT 30', [$cid]);
    if (!$rows) echo '<p class="empty">No quotes yet.</p>';
    foreach ($rows as $q) echo '<a href="' . ap_url('quote', ['id' => $q['id']]) . '" style="display:flex;justify-content:space-between;gap:.6rem;text-decoration:none;padding:.6rem 0;border-bottom:1px solid var(--line)"><span><strong>' . h($q['customer']) . '</strong><br><span class="muted small">' . h($q['kw']) . ' kW' . ((float) $q['battery_kwh'] > 0 ? ' + ' . h($q['battery_kwh']) . ' kWh battery' : '') . ' · ' . ap_ago($q['created_at']) . '</span></span><span style="text-align:right"><span class="mono">Rs ' . number_format((int) $q['total']) . '</span><br><span class="chip ' . ($q['status'] === 'approved' ? 'ok' : 'warn') . '">' . h($q['status']) . '</span></span></a>';
    echo '</div></div>';
}

function ap_build_quote(array $rates, float $kw, float $bat, ?float $sanctioned): array {
    $lines = [];
    $add = function (string $label, float $qty, string $unit, ?float $rate) use (&$lines) { if ($rate === null || $qty <= 0) return; $lines[] = [$label, $qty, $unit, $rate, (int) round($qty * $rate)]; };
    $add('Solar panels', $kw * 1000, 'W', $rates['panel_per_w']);
    $add('Inverter', $kw, 'kW', $rates['inverter_per_kw']);
    $add('Mounting structure', $kw, 'kW', $rates['structure_per_kw']);
    $add('Wiring and protection', $kw, 'kW', $rates['wiring_per_kw']);
    $add('Installation labour', $kw, 'kW', $rates['labour_per_kw']);
    $add('Battery', $bat, 'kWh', $rates['battery_per_kwh']);
    if ($rates['file_fee'] !== null) $lines[] = ['DISCO file handling', 1.0, 'file', $rates['file_fee'], (int) round($rates['file_fee'])];
    $sub = array_sum(array_column($lines, 4));
    $margin = $rates['margin_pct'] ? (int) round($sub * $rates['margin_pct'] / 100) : 0;
    if ($margin) $lines[] = ['Company margin', 1.0, '', (float) $margin, $margin];
    $warn = [];
    if ($sanctioned !== null && $sanctioned > 0 && $kw > $sanctioned) $warn[] = 'The size is above the sanctioned load of ' . rtrim(rtrim(number_format($sanctioned, 1), '0'), '.') . ' kW. Under the 2026 rules a net billing system is limited to the sanctioned load, so a load extension or a smaller system is needed.';
    if ($sanctioned === null || $sanctioned <= 0) $warn[] = 'The sanctioned load has not been checked. Confirm it from the customer’s bill before the quote goes out.';
    if ($bat > 0) $warn[] = 'Confirm the battery works with the inverter chosen, and that the inverter is on your battery-ready list.';
    $warn[] = 'This quote states a price only. It makes no promise about savings, payback, or DISCO approval or dates.';
    if ($rates['panel_per_w'] === null || $rates['inverter_per_kw'] === null) $warn[] = 'Some rates are missing from the rate sheet, so lines are left out.';
    return [$lines, (int) array_sum(array_column($lines, 4)), $warn];
}

function ap_v_quote(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $q = ap_row($db, 'SELECT * FROM ap_quotes WHERE id = ? AND company_id = ?', [(int) ($_GET['id'] ?? 0), $cid]);
    if (!$q) { echo '<p class="empty">Quote not found. <a href="' . ap_url('quotes') . '">Back</a></p>'; return; }
    $lines = json_decode((string) $q['lines_json'], true) ?: [];
    $valid = (int) (ap_kv($db, $cid, 'rate_valid_days', '') ?: 7);
    echo '<p style="margin-bottom:1rem"><a href="' . ap_url('quotes') . '">&larr; All quotes</a></p><div class="card" style="max-width:760px"><div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap"><div><h2 style="margin:0">' . h($q['customer']) . '</h2><p class="muted small">' . h($q['kw']) . ' kW' . ((float) $q['battery_kwh'] > 0 ? ' + ' . h($q['battery_kwh']) . ' kWh battery' : '') . ($q['disco'] ? ' · ' . h($q['disco']) : '') . '</p></div><span class="chip ' . ($q['status'] === 'approved' ? 'ok' : 'warn') . '">' . h(ucfirst($q['status'])) . '</span></div>'
        . '<div class="scroll"><table style="margin-top:1rem"><thead><tr><th>Item</th><th>Qty</th><th>Rate (Rs)</th><th style="text-align:right">Amount (Rs)</th></tr></thead><tbody>';
    foreach ($lines as $l) echo '<tr><td>' . h($l[0]) . '</td><td class="mono">' . h(rtrim(rtrim(number_format((float) $l[1], 2), '0'), '.')) . ' ' . h($l[2]) . '</td><td class="mono">' . number_format((float) $l[3]) . '</td><td class="mono" style="text-align:right">' . number_format((int) $l[4]) . '</td></tr>';
    echo '<tr><td colspan="3"><strong>Total</strong></td><td class="mono" style="text-align:right"><strong>' . number_format((int) $q['total']) . '</strong></td></tr></tbody></table></div>';
    echo '<p class="muted small" style="margin-top:.6rem">Valid for ' . $valid . ' days from ' . h(sr_local_time($q['created_at'], 'd M Y')) . '.</p>';
    echo '<div style="margin-top:1rem;display:grid;gap:.5rem">';
    foreach (json_decode((string) $q['warnings'], true) ?: [] as $w) echo '<div class="notice">' . h($w) . '</div>';
    echo '</div><div class="rowbtns" style="margin-top:1rem">';
    if ($q['status'] === 'draft') echo ap_form($csrf, 'quote_approve', '<button class="btn" type="submit">Approve this quote</button>', ['id' => $q['id']]);
    else echo '<span class="muted small">Approved by ' . h($q['approved_by']) . ' on ' . h(sr_local_time((string) $q['approved_at'], 'd M Y, H:i')) . '</span>';
    $txt = "Quotation for " . $q['customer'] . ": " . $q['kw'] . " kW solar system, total Rs " . number_format((int) $q['total']) . ". Valid " . $valid . " days. This is an estimate for the equipment and installation only.";
    $enq = $q['enquiry_id'] ? ap_row($db, 'SELECT phone FROM ap_enquiries WHERE id = ? AND company_id = ?', [(int) $q['enquiry_id'], $cid]) : null;
    if ($q['status'] === 'approved') echo '<a class="btn wa" target="_blank" rel="noopener" href="' . h(ap_wa_link($enq['phone'] ?? '', $txt)) . '">Send from WhatsApp</a>';
    echo '<button class="btn ghost" type="button" onclick="window.print()">Print</button>' . ap_form($csrf, 'quote_del', '<button class="btn danger" type="submit" onclick="return confirm(\'Delete this quote?\')">Delete</button>', ['id' => $q['id']]) . '</div></div>';
}

function ap_v_battery(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $limit = (int) (ap_kv($db, $cid, 'battery_daily', '') ?: 20);
    $start = (new DateTime('today', sr_tz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $queued = (int) ap_val($db, "SELECT COUNT(*) FROM ap_battery WHERE company_id = ? AND status = 'queued' AND updated_at >= ?", [$cid, $start]);
    echo ap_conn_notice() . '<div class="notice" style="margin-bottom:1rem"><strong>Rules for this tool.</strong> Only customers who agreed to hear from you can be queued. Anyone who says no is marked Declined and is never queued again. The message asks a question and offers a free assessment. It does not promise savings or backup hours. Daily limit: ' . $limit . ' (' . $queued . ' queued today).</div>';
    echo '<div class="grid g2" style="align-items:start"><div class="card"><h2>Add past customers</h2>'
        . ap_form($csrf, 'bat_add', '<div class="formrow"><label class="f">Name<input type="text" name="name" required maxlength="80"></label><label class="f">WhatsApp<input type="tel" name="phone" maxlength="20"></label></div><div class="formrow" style="margin-top:.6rem"><label class="f">System (kW)<input type="number" step="0.1" name="system_kw" min="0"></label><label class="f">Inverter (brand and model)<input type="text" name="inverter" maxlength="60"></label><label class="f">Year installed<input type="number" name="installed_year" min="2000" max="2100"></label></div><label style="display:flex;gap:.5rem;margin-top:.6rem;align-items:center"><input type="checkbox" name="opted_in" value="1"> This customer agreed to hear from us about batteries</label><div style="margin-top:.7rem"><button class="btn" type="submit">Add</button></div>')
        . '<hr style="border:0;border-top:1px solid var(--line);margin:1rem 0"><h3>Paste a list</h3><p class="muted small">One customer per line: name, phone, kW, inverter, year, yes or no for agreed to hear from you. Only mark yes if you hold their agreement.</p>'
        . ap_form($csrf, 'bat_import', '<textarea name="csv" rows="5" maxlength="20000" placeholder="Ali Raza, 0300 1234567, 5, Growatt SPH 5000, 2023, yes"></textarea><div style="margin-top:.6rem"><button class="btn ghost" type="submit">Import list</button></div>')
        . '</div><div class="card"><h2>Your list</h2><div class="scroll"><table><thead><tr><th>Customer</th><th>Inverter check</th><th>Status</th><th></th></tr></thead><tbody>';
    $rows = ap_all($db, 'SELECT * FROM ap_battery WHERE company_id = ? ORDER BY id DESC LIMIT 100', [$cid]);
    if (!$rows) echo '<tr><td colspan="4" class="empty">No customers listed yet.</td></tr>';
    foreach ($rows as $b) {
        [$cls, $txt] = ap_inv_check($db, (string) $b['inverter']);
        echo '<tr><td><strong>' . h($b['name']) . '</strong><br><span class="muted small">' . h($b['system_kw'] ? $b['system_kw'] . ' kW' : '') . ' ' . h($b['installed_year'] ?: '') . '</span></td><td><span class="chip ' . $cls . '">' . h($txt) . '</span><br><span class="muted small">' . h($b['inverter']) . '</span></td><td><span class="chip ' . ($b['status'] === 'declined' ? 'bad' : ($b['status'] === 'queued' ? 'blue' : '')) . '">' . h($b['status']) . '</span><br><span class="muted small">' . ($b['opted_in'] ? 'Agreed' : 'No agreement recorded') . '</span></td><td><div class="rowbtns">';
        if ($b['status'] === 'listed') echo ap_form($csrf, 'bat_queue', '<button class="btn sm"' . ($b['opted_in'] ? '' : ' disabled title="Needs the customer’s agreement"') . ' type="submit">Queue</button>', ['id' => $b['id']]);
        if ($b['status'] !== 'declined') echo ap_form($csrf, 'bat_decline', '<button class="btn sm ghost" type="submit">Said no</button>', ['id' => $b['id']]);
        if (!$b['opted_in'] && $b['status'] === 'listed') echo ap_form($csrf, 'bat_optin', '<button class="btn sm ghost" type="submit">Agreed</button>', ['id' => $b['id']]);
        echo '</div></td></tr>';
    }
    echo '</tbody></table></div><p class="muted small" style="margin-top:.7rem">Queued messages are held here and are not sent until WhatsApp is connected and you switch sending on.</p></div></div>';
}

function ap_inv_check(PDO $db, string $inverter): array {
    $inverter = trim($inverter);
    if ($inverter === '') return ['', 'No inverter listed'];
    $row = ap_row($db, 'SELECT * FROM ap_inverters WHERE LOWER(?) LIKE ' . (sr_driver($db) === 'mysql' ? "CONCAT('%', LOWER(model), '%')" : "'%' || LOWER(model) || '%'"), [$inverter]);
    if (!$row) return ['warn', 'Not on our list, check it yourself'];
    return $row['battery_ready'] ? ['ok', 'Battery-ready (checked ' . ($row['checked_on'] ?: 'date not recorded') . ')'] : ['bad', 'Not battery-ready'];
}

function ap_v_files(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    echo '<div class="notice" style="margin-bottom:1rem">The document list below is a general starting point. Each DISCO sets its own current checklist, so confirm it with your DISCO before you submit.</div>'
        . '<div class="card" style="margin-bottom:1rem"><h2>Add a file</h2>' . ap_form($csrf, 'file_add', '<div class="formrow"><label class="f">Customer<input type="text" name="customer" required maxlength="80"></label><label class="f">DISCO<select name="disco"><option value="">Not known</option>' . ap_opts(AP_DISCOS, null) . '</select></label><button class="btn" type="submit" style="flex:0 0 auto">Add file</button></div>') . '</div>';
    $rows = ap_all($db, 'SELECT * FROM ap_files WHERE company_id = ? ORDER BY (stage = \'done\'), updated_at DESC LIMIT 60', [$cid]);
    if (!$rows) echo '<p class="empty">No files yet.</p>';
    echo '<div class="grid g2" style="align-items:start">';
    foreach ($rows as $f) {
        $docs = json_decode((string) $f['docs_json'], true) ?: [];
        $got = count(array_filter($docs));
        echo '<div class="card"><div style="display:flex;justify-content:space-between;gap:.6rem"><h3>' . h($f['customer']) . '</h3><span class="chip">' . h($f['disco'] ?: 'DISCO not set') . '</span></div>'
            . ap_form($csrf, 'file_save', '<div class="formrow"><label class="f">Stage<select name="stage">' . ap_opts(AP_FILE_STAGES, $f['stage'], true) . '</select></label><label class="f">Agreement ends<input type="date" name="agreement_end" value="' . h($f['agreement_end']) . '"></label></div>'
                . '<p class="muted small" style="margin:.6rem 0 .3rem">Documents (' . $got . ' of ' . count(AP_DOCS) . ')</p>'
                . implode('', array_map(fn($i, $d) => '<label style="display:flex;gap:.5rem;align-items:center;padding:.15rem 0"><input type="checkbox" name="docs[]" value="' . $i . '"' . (!empty($docs[$i]) ? ' checked' : '') . '> ' . h($d) . '</label>', array_keys(AP_DOCS), AP_DOCS))
                . '<label class="f" style="margin-top:.5rem">Note<input type="text" name="note" maxlength="300" value="' . h($f['note']) . '"></label><div class="rowbtns" style="margin-top:.7rem"><button class="btn sm" type="submit">Save</button></div>', ['id' => $f['id']])
            . '</div>';
    }
    echo '</div>';
}

function ap_v_after(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    echo '<div class="card" style="margin-bottom:1rem"><h2>Add an installed system</h2>' . ap_form($csrf, 'sys_add',
        '<div class="formrow"><label class="f">Customer<input type="text" name="customer" required maxlength="80"></label><label class="f">WhatsApp<input type="tel" name="phone" maxlength="20"></label><label class="f">Site<input type="text" name="site" maxlength="120"></label></div>'
        . '<div class="formrow" style="margin-top:.6rem"><label class="f">Installed on<input type="date" name="installed_on" required value="' . date('Y-m-d') . '"></label><label class="f">Warranty (years)<input type="number" name="warranty_years" min="1" max="30" value="10"></label><label class="f">Clean every (months)<input type="number" name="clean_every" min="1" max="24" value="6"></label></div>'
        . '<div class="formrow" style="margin-top:.6rem"><label class="f">Panels<input type="text" name="panels" maxlength="80"></label><label class="f">Inverter<input type="text" name="inverter" maxlength="80"></label><label class="f">Serial numbers<input type="text" name="serial" maxlength="80"></label></div><div style="margin-top:.7rem"><button class="btn" type="submit">Add system</button></div>') . '</div>';
    $rows = ap_all($db, 'SELECT * FROM ap_systems WHERE company_id = ? ORDER BY id DESC LIMIT 80', [$cid]);
    if (!$rows) echo '<p class="empty">No systems yet.</p>';
    echo '<div class="grid g2" style="align-items:start">';
    foreach ($rows as $s) {
        $faults = ap_all($db, "SELECT * FROM ap_faults WHERE company_id = ? AND system_id = ? ORDER BY id DESC LIMIT 5", [$cid, $s['id']]);
        $wEnd = date('Y-m-d', strtotime($s['installed_on'] . ' +' . (int) $s['warranty_years'] . ' years'));
        echo '<div class="card"><div style="display:flex;justify-content:space-between;gap:.6rem"><h3>' . h($s['customer']) . '</h3><span class="chip' . ($wEnd < date('Y-m-d') ? ' bad' : ' ok') . '">Warranty to ' . h($wEnd) . '</span></div><p class="muted small">' . h(trim(($s['site'] ?: '') . ' ' . ($s['inverter'] ? '· ' . $s['inverter'] : ''))) . '</p><p class="small" style="margin:.4rem 0">Next cleaning: <strong>' . h(ap_clean_due($s)) . '</strong></p><div class="rowbtns">'
            . ap_form($csrf, 'sys_clean', '<button class="btn sm ghost" type="submit">Cleaned today</button>', ['id' => $s['id']])
            . ($s['phone'] ? '<a class="btn sm wa" target="_blank" rel="noopener" href="' . h(ap_wa_link($s['phone'], 'Hi ' . $s['customer'] . ', this is ' . $me['company_name'] . '. Your solar panels are due for a cleaning visit. When suits you?')) . '">Remind on WhatsApp</a>' : '') . '</div>';
        foreach ($faults as $f) echo '<p style="margin-top:.5rem;font-size:.9rem"><span class="chip ' . ($f['status'] === 'open' ? 'warn' : 'ok') . '">' . h($f['status']) . '</span> ' . h($f['descr']) . ($f['status'] === 'open' ? ap_form($csrf, 'fault_done', '<button class="btn sm ghost" type="submit">Mark fixed</button>', ['id' => $f['id']]) : '') . '</p>';
        echo ap_form($csrf, 'fault_add', '<div class="formrow" style="margin-top:.6rem"><label class="f">Report a fault<input type="text" name="descr" required maxlength="500"></label><button class="btn sm ghost" type="submit" style="flex:0 0 auto">Log fault</button></div>', ['id' => $s['id']]) . '</div>';
    }
    echo '</div>';
}

function ap_report_text(PDO $db, int $cid, string $company): string {
    $start = (new DateTime('today', sr_tz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $n = fn($sql, $a = []) => (int) ap_val($db, $sql, array_merge([$cid], $a));
    $new = $n('SELECT COUNT(*) FROM ap_enquiries WHERE company_id = ? AND created_at >= ?', [$start]);
    $bill = $n("SELECT COUNT(*) FROM ap_enquiries WHERE company_id = ? AND stage = 'bill'");
    $quoted = $n('SELECT COUNT(*) FROM ap_quotes WHERE company_id = ? AND created_at >= ?', [$start]);
    $survey = $n("SELECT COUNT(*) FROM ap_enquiries WHERE company_id = ? AND stage = 'survey'");
    $needs = $n("SELECT COUNT(*) FROM ap_enquiries WHERE company_id = ? AND needs_you = 1 AND stage NOT IN ('won','lost')");
    $faults = $n("SELECT COUNT(*) FROM ap_faults WHERE company_id = ? AND status = 'open'");
    return $company . ' · ' . sr_today_pk() . "\nNew enquiries today: $new\nBills received (open): $bill\nQuotes built today: $quoted\nSurveys booked (open): $survey\nNeed a person: $needs\nOpen faults: $faults";
}

function ap_v_reports(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    echo '<div class="grid g2" style="align-items:start"><div class="card"><h2>Evening report</h2><pre class="wa-bub">' . h(ap_report_text($db, $cid, $me['company_name'])) . '</pre><p class="muted small" style="margin-top:.6rem">Every number comes from what is logged in the app. Delivery to your WhatsApp starts when WhatsApp is connected. Until then, copy it from here.</p></div>'
        . '<div class="card"><h2>Your data</h2><p class="muted small" style="margin-bottom:.8rem">Download everything as spreadsheet files whenever you like.</p><div class="rowbtns"><a class="btn ghost" href="' . ap_url('export', ['t' => 'enquiries']) . '">Enquiries (CSV)</a><a class="btn ghost" href="' . ap_url('export', ['t' => 'quotes']) . '">Quotes (CSV)</a><a class="btn ghost" href="' . ap_url('export', ['t' => 'systems']) . '">Warranty register (CSV)</a></div></div></div>';
}

function ap_v_settings(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $r = ap_rates($db, $cid);
    $f = fn($k, $label, $step = '1') => '<label class="f">' . h($label) . '<input type="number" step="' . $step . '" min="0" name="' . $k . '" value="' . h($r[$k] ?? '') . '"></label>';
    echo '<div class="grid g2" style="align-items:start"><div class="card" id="password"><h2>Password</h2>' . ap_form($csrf, 'pw_change', '<label class="f">Current password<input type="password" name="current" required autocomplete="current-password"></label><label class="f" style="margin-top:.6rem">New password (at least 10 characters)<input type="password" name="new" required minlength="10" autocomplete="new-password"></label><div style="margin-top:.7rem"><button class="btn" type="submit">Change password</button></div>') . '</div>';
    if ($me['must_change']) { echo '</div>'; return; }
    echo '<div class="card"><h2>Connections</h2><p style="padding:.4rem 0"><span class="chip ' . (ai_connected() ? 'ok' : 'warn') . '">' . (ai_connected() ? 'Connected' : 'Not connected yet') . '</span> AI reading and drafting</p><p style="padding:.4rem 0"><span class="chip ' . (wa_connected() ? 'ok' : 'warn') . '">' . (wa_connected() ? 'Connected' : 'Not connected yet') . '</span> WhatsApp sending and receiving</p><p class="muted small">We set these up with you. You never type a key or password into this page.</p></div>'
        . '<div class="card" id="rates"><h2>Rate sheet</h2><p class="muted small" style="margin-bottom:.6rem">Your prices in rupees. Quotes use only these. Leave a line empty to leave it out.</p>' . ap_form($csrf, 'rates_save',
            '<div class="formrow">' . $f('panel_per_w', 'Panels, Rs per watt', '0.01') . $f('inverter_per_kw', 'Inverter, Rs per kW') . '</div><div class="formrow" style="margin-top:.6rem">' . $f('structure_per_kw', 'Structure, Rs per kW') . $f('wiring_per_kw', 'Wiring, Rs per kW') . '</div><div class="formrow" style="margin-top:.6rem">' . $f('labour_per_kw', 'Labour, Rs per kW') . $f('battery_per_kwh', 'Battery, Rs per kWh') . '</div><div class="formrow" style="margin-top:.6rem">' . $f('file_fee', 'DISCO file fee, Rs') . $f('margin_pct', 'Margin, percent', '0.1') . $f('valid_days', 'Quote valid, days') . '</div><div style="margin-top:.7rem"><button class="btn" type="submit">Save rates</button></div>') . '</div>'
        . '<div class="card"><h2>Wording and limits</h2>' . ap_form($csrf, 'wording_save',
            '<label class="f">How you greet a new customer<textarea name="greeting" maxlength="500">' . h(ap_kv($db, $cid, 'greeting', '')) . '</textarea></label><label class="f" style="margin-top:.6rem">Battery follow-up message<textarea name="battery_msg" maxlength="500">' . h(ap_kv($db, $cid, 'battery_msg', '')) . '</textarea></label><label class="f" style="margin-top:.6rem">Battery messages per day<input type="number" name="battery_daily" min="1" max="200" value="' . h(ap_kv($db, $cid, 'battery_daily', '20')) . '"></label><div style="margin-top:.7rem"><button class="btn" type="submit">Save</button></div>') . '</div>';
    echo '<div class="card"><h2>Team</h2>';
    foreach (ap_all($db, 'SELECT * FROM ap_users WHERE company_id = ? ORDER BY id', [$cid]) as $u) echo '<p style="padding:.35rem 0;border-bottom:1px solid var(--line)"><strong>' . h($u['name']) . '</strong> <span class="muted small">' . h($u['email']) . ' · ' . h($u['role']) . '</span></p>';
    if ($me['role'] === 'owner') {
        echo ap_form($csrf, 'user_add', '<div class="formrow" style="margin-top:.8rem"><label class="f">Name<input type="text" name="name" required maxlength="80"></label><label class="f">Email<input type="email" name="email" required maxlength="120"></label></div><div style="margin-top:.6rem"><button class="btn ghost" type="submit">Add team member</button></div><p class="muted small" style="margin-top:.4rem">A temporary password is shown once. They must change it at first login.</p>');
        if (!empty($_SESSION['new_pw'])) { echo '<div class="notice ok" style="margin-top:.7rem">Temporary password for ' . h($_SESSION['new_pw'][0]) . ': <strong class="mono">' . h($_SESSION['new_pw'][1]) . '</strong><br>Copy it now. It will not be shown again.</div>'; unset($_SESSION['new_pw']); }
    }
    echo '</div></div>';
}

// ---------- actions (every one is scoped to the signed-in company)
function ap_handle_action(PDO $db, array $me, string $a, string $view): void {
    $cid = (int) $me['company_id'];
    $now = sr_now();
    $p = fn(string $k, int $max = 120) => sr_clean($_POST[$k] ?? '', $max);
    $num = fn(string $k) => ($_POST[$k] ?? '') === '' ? null : (float) $_POST[$k];
    $int = fn(string $k) => (int) ($_POST[$k] ?? 0);
    $owns = fn(string $table, int $id) => (bool) ap_val($db, "SELECT COUNT(*) FROM $table WHERE id = ? AND company_id = ?", [$id, $cid]);
    $stageOk = fn($s) => isset(AP_STAGES[$s]);

    if ($me['must_change'] && $a !== 'pw_change') { ap_flash('err', 'Choose your own password first.'); return; }

    switch ($a) {
        case 'pw_change':
            $cur = (string) ($_POST['current'] ?? ''); $new = (string) ($_POST['new'] ?? '');
            if (!password_verify($cur, $me['pass_hash'])) { ap_flash('err', 'The current password is not right.'); return; }
            if (strlen($new) < 10 || $new === $cur) { ap_flash('err', 'Use at least 10 characters, different from the old one.'); return; }
            $db->prepare('UPDATE ap_users SET pass_hash = ?, must_change = 0 WHERE id = ?')->execute([password_hash($new, PASSWORD_BCRYPT), $me['id']]);
            ap_flash('ok', 'Password changed.'); return;
        case 'enq_add':
            if ($p('name', 80) === '') { ap_flash('err', 'Add a name.'); return; }
            $disco = in_array($p('disco', 12), AP_DISCOS, true) ? $p('disco', 12) : null;
            $db->prepare('INSERT INTO ap_enquiries (company_id, created_at, updated_at, name, phone, city, disco, monthly_bill, sanctioned_kw, stage, source, note) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$cid, $now, $now, $p('name', 80), $p('phone', 20) ?: null, $p('city', 60) ?: null, $disco, $num('monthly_bill'), $num('sanctioned_kw'), 'new', 'manual', $p('note', 1000) ?: null]);
            ap_log($db, $cid, 'inquiry', 'New inquiry from ' . $p('name', 80) . ' added');
            ap_flash('ok', 'Enquiry added.'); return;
        case 'enq_edit':
            $id = $int('id'); if (!$owns('ap_enquiries', $id)) return;
            $disco = in_array($p('disco', 12), AP_DISCOS, true) ? $p('disco', 12) : null;
            $stage = $stageOk($p('stage', 12)) ? $p('stage', 12) : 'new';
            $db->prepare('UPDATE ap_enquiries SET name=?, phone=?, city=?, disco=?, monthly_bill=?, sanctioned_kw=?, stage=?, note=?, needs_you=?, updated_at=? WHERE id=? AND company_id=?')
                ->execute([$p('name', 80), $p('phone', 20) ?: null, $p('city', 60) ?: null, $disco, $num('monthly_bill'), $num('sanctioned_kw'), $stage, $p('note', 1000) ?: null, isset($_POST['needs_you']) ? 1 : 0, $now, $id, $cid]);
            ap_flash('ok', 'Saved.'); return;
        case 'bill_read':
            $id = $int('id'); if (!$owns('ap_enquiries', $id)) return;
            $r = ap_bill_read($db, $cid, $_FILES['bill'] ?? []);
            if (!$r['ok']) { ap_flash('err', $r['error']); return; }
            $_SESSION['bill_out'][$id] = $r['data'];
            return;
        case 'bill_apply':
            $id = $int('id'); if (!$owns('ap_enquiries', $id)) return;
            $disco = in_array($p('disco', 12), AP_DISCOS, true) ? $p('disco', 12) : null;
            $units = $num('units'); $month = $p('month', 24);
            $line = 'Bill read from photo' . ($month !== '' ? ' (' . $month . ')' : '') . ($units !== null ? ', ' . (int) $units . ' units' : '') . '.';
            $db->prepare('UPDATE ap_enquiries SET disco = COALESCE(?, disco), monthly_bill = COALESCE(?, monthly_bill), sanctioned_kw = COALESCE(?, sanctioned_kw), note = ?, updated_at = ? WHERE id = ? AND company_id = ?')
                ->execute([$disco, $num('monthly_bill'), $num('sanctioned_kw'), trim($line . ' ' . (string) ap_val($db, 'SELECT note FROM ap_enquiries WHERE id = ? AND company_id = ?', [$id, $cid])), $now, $id, $cid]);
            ap_log($db, $cid, 'bill', 'Read a bill photo for ' . (string) ap_val($db, 'SELECT name FROM ap_enquiries WHERE id = ? AND company_id = ?', [$id, $cid]));
            ap_flash('ok', 'Saved to the enquiry.'); return;
        case 'enq_stage':
            $id = $int('id'); $stage = $p('stage', 12);
            if ($owns('ap_enquiries', $id) && $stageOk($stage)) $db->prepare('UPDATE ap_enquiries SET stage=?, updated_at=? WHERE id=? AND company_id=?')->execute([$stage, $now, $id, $cid]);
            return;
        case 'msg_add':
            $id = $int('id'); $who = ($_POST['who'] ?? '') === 'team' ? 'team' : 'customer'; $body = $p('body', 2000);
            if (!$owns('ap_enquiries', $id) || $body === '') return;
            $db->prepare('INSERT INTO ap_messages (company_id, enquiry_id, ts, who, body, state) VALUES (?,?,?,?,?,?)')->execute([$cid, $id, $now, $who, $body, 'logged']);
            $db->prepare('UPDATE ap_enquiries SET updated_at=? WHERE id=? AND company_id=?')->execute([$now, $id, $cid]);
            ap_flash('ok', 'Message saved.'); return;
        case 'msg_sent':
            $id = $int('id'); $mid = $int('mid');
            if ($owns('ap_enquiries', $id)) {
                $db->prepare("UPDATE ap_messages SET state='logged' WHERE id=? AND company_id=? AND enquiry_id=? AND state='draft'")->execute([$mid, $cid, $id]);
                $en = ap_row($db, 'SELECT name FROM ap_enquiries WHERE id=? AND company_id=?', [$id, $cid]);
                ap_log($db, $cid, 'reply', 'Reply to ' . ($en['name'] ?? 'a customer') . ' approved by ' . $me['name']);
                ap_flash('ok', 'Done.');
            }
            return;
        case 'msg_skip':
            $id = $int('id'); $mid = $int('mid');
            if ($owns('ap_enquiries', $id)) $db->prepare("DELETE FROM ap_messages WHERE id=? AND company_id=? AND enquiry_id=? AND state='draft'")->execute([$mid, $cid, $id]);
            ap_flash('ok', 'Skipped.'); return;
        case 'msg_draft':
            $id = $int('id'); $e = ap_row($db, 'SELECT * FROM ap_enquiries WHERE id=? AND company_id=?', [$id, $cid]); if (!$e) return;
            $last = ap_row($db, "SELECT body FROM ap_messages WHERE company_id=? AND enquiry_id=? AND who='customer' ORDER BY ts DESC, id DESC LIMIT 1", [$cid, $id]);
            if (!$last) { ap_flash('err', 'Log the customer’s message first.'); return; }
            $res = ap_draft($db, $me, (string) $last['body'], $e);
            if (!$res['ok']) { ap_flash('err', $res['error'] === 'not_connected' ? 'AI drafting is not connected yet. Write the reply yourself and save it as “our reply”.' : 'The draft could not be made. Try again, or write it yourself.'); return; }
            $db->prepare('INSERT INTO ap_messages (company_id, enquiry_id, ts, who, body, state) VALUES (?,?,?,?,?,?)')->execute([$cid, $id, $now, 'team', $res['reply'], 'draft']);
            if ($res['needs_person']) $db->prepare('UPDATE ap_enquiries SET needs_you=1, updated_at=? WHERE id=? AND company_id=?')->execute([$now, $id, $cid]);
            foreach (['city' => 'city', 'disco' => 'disco'] as $f => $col) if (!empty($res['fields'][$f]) && empty($e[$col])) $db->prepare("UPDATE ap_enquiries SET $col=? WHERE id=? AND company_id=?")->execute([sr_clean($res['fields'][$f], 60), $id, $cid]);
            ap_log($db, $cid, 'reply', 'Drafted a reply for ' . $e['name'] . ' and held it for your OK');
            ap_flash('ok', 'Draft ready. Read it, then send it yourself.'); return;
        case 'ask':
            $q = $p('q', 300);
            require_once __DIR__ . '/_ai.php';
            if ($q === '') return;
            if (!ai_connected()) {
                $_SESSION['ask_out'] = [$q, 'I cannot follow typed questions yet, because the AI connection is not switched on for your account. Everything above works with the buttons.'];
                return;
            }
            // Answers come only from this company's own rows. The assistant here cannot send, approve or change anything.
            $enq = ap_all($db, 'SELECT name, city, disco, monthly_bill, stage, needs_you, updated_at FROM ap_enquiries WHERE company_id = ? ORDER BY updated_at DESC LIMIT 25', [$cid]);
            $qts = ap_all($db, 'SELECT customer, kw, battery_kwh, total, status, created_at FROM ap_quotes WHERE company_id = ? ORDER BY created_at DESC LIMIT 15', [$cid]);
            $act = ap_all($db, 'SELECT ts, text FROM ap_activity WHERE company_id = ? ORDER BY ts DESC LIMIT 15', [$cid]);
            $ctx = json_encode(['enquiries' => $enq, 'quotes' => $qts, 'recent_activity' => $act], JSON_UNESCAPED_UNICODE);
            $sys = 'You are the assistant of a solar installation company in Pakistan, speaking to its owner. Answer only from the data below. '
                . 'If the answer is not in the data, say you cannot tell from what you have. You cannot send messages, approve quotes or change anything: if asked to, say the owner uses the buttons for that. '
                . 'Never invent customers, prices or numbers. Plain English, under 80 words. Data: ' . $ctx;
            $r = ai_chat($db, $cid, 'ask', [['role' => 'system', 'content' => $sys], ['role' => 'user', 'content' => $q]], 300);
            $_SESSION['ask_out'] = [$q, $r['ok'] ? $r['text'] : 'I could not reach the AI service just now. Please try again in a minute.'];
            return;
        case 'test_chat':
            ap_kv_set($db, $cid, 'test_done', '1');
            $res = ap_draft($db, $me, $p('body', 1500), []);
            $_SESSION['test_out'] = $res['ok'] ? $res['reply'] : ($res['error'] === 'not_connected' ? 'AI drafting is not connected yet. It will show here once we connect it during setup.' : 'The draft could not be made. Try again.');
            return;
        case 'rates_save':
            foreach (['panel_per_w', 'inverter_per_kw', 'structure_per_kw', 'wiring_per_kw', 'labour_per_kw', 'battery_per_kwh', 'file_fee', 'margin_pct', 'valid_days'] as $k) {
                $v = $_POST[$k] ?? ''; ap_kv_set($db, $cid, 'rate_' . $k, $v === '' ? '' : (string) max(0, (float) $v));
            }
            ap_flash('ok', 'Rates saved.'); return;
        case 'wording_save':
            ap_kv_set($db, $cid, 'greeting', $p('greeting', 500)); ap_kv_set($db, $cid, 'battery_msg', $p('battery_msg', 500)); ap_kv_set($db, $cid, 'battery_daily', (string) max(1, min(200, $int('battery_daily') ?: 20)));
            ap_flash('ok', 'Saved.'); return;
        case 'quote_add':
            $kw = (float) ($_POST['kw'] ?? 0); $bat = max(0.0, (float) ($_POST['battery_kwh'] ?? 0)); $cust = $p('customer', 80);
            if ($kw < 1 || $cust === '') { ap_flash('err', 'Add the customer and a size of at least 1 kW.'); return; }
            [$lines, $total, $warn] = ap_build_quote(ap_rates($db, $cid), $kw, $bat, $num('sanctioned_kw'));
            if (!$lines) { ap_flash('err', 'Add your rate sheet first.'); return; }
            $disco = in_array($p('disco', 12), AP_DISCOS, true) ? $p('disco', 12) : null;
            $eid = $int('enquiry_id'); if ($eid && !$owns('ap_enquiries', $eid)) $eid = 0;
            $db->prepare('INSERT INTO ap_quotes (company_id, enquiry_id, created_at, customer, kw, battery_kwh, disco, lines_json, total, warnings, status) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$cid, $eid ?: null, $now, $cust, $kw, $bat, $disco, json_encode($lines), $total, json_encode($warn), 'draft']);
            $qid = (int) $db->lastInsertId();
            ap_log($db, $cid, 'quote', 'Prepared a quotation for ' . $cust . ' (' . rtrim(rtrim((string) $kw, '0'), '.') . ' kW) and held it for your OK');
            ap_go('quote', ['id' => $qid]);
        case 'quote_approve':
            $id = $int('id');
            if ($owns('ap_quotes', $id)) {
                $db->prepare("UPDATE ap_quotes SET status='approved', approved_by=?, approved_at=? WHERE id=? AND company_id=? AND status='draft'")->execute([$me['name'], $now, $id, $cid]);
                $qc = ap_val($db, 'SELECT customer FROM ap_quotes WHERE id=? AND company_id=?', [$id, $cid]);
                ap_log($db, $cid, 'quote', 'Quotation for ' . $qc . ' approved by ' . $me['name']);
            }
            ap_flash('ok', 'Quote approved. It can now be sent.'); return;
        case 'quote_del':
            $id = $int('id'); $db->prepare('DELETE FROM ap_quotes WHERE id=? AND company_id=?')->execute([$id, $cid]); ap_flash('ok', 'Deleted.'); ap_go('quotes');
        case 'bat_add':
            if ($p('name', 80) === '') return;
            $db->prepare('INSERT INTO ap_battery (company_id, created_at, updated_at, name, phone, system_kw, inverter, installed_year, opted_in, status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$cid, $now, $now, $p('name', 80), $p('phone', 20) ?: null, $num('system_kw'), $p('inverter', 60) ?: null, $int('installed_year') ?: null, isset($_POST['opted_in']) ? 1 : 0, 'listed']);
            ap_flash('ok', 'Added.'); return;
        case 'bat_import':
            $n = 0; $skipped = 0;
            foreach (preg_split('/\R/', (string) ($_POST['csv'] ?? '')) as $line) {
                $c = array_map('trim', str_getcsv($line)); if (count($c) < 2 || $c[0] === '') { if (trim($line) !== '') $skipped++; continue; }
                $yes = isset($c[5]) && in_array(strtolower($c[5]), ['yes', 'y', 'agreed'], true);
                $db->prepare('INSERT INTO ap_battery (company_id, created_at, updated_at, name, phone, system_kw, inverter, installed_year, opted_in, status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$cid, $now, $now, sr_clean($c[0], 80), sr_clean($c[1], 20) ?: null, isset($c[2]) && is_numeric($c[2]) ? (float) $c[2] : null, isset($c[3]) ? sr_clean($c[3], 60) ?: null : null, isset($c[4]) && ctype_digit($c[4]) ? (int) $c[4] : null, $yes ? 1 : 0, 'listed']);
                $n++;
                if ($n >= 500) break;
            }
            ap_flash('ok', "$n added" . ($skipped ? ", $skipped lines skipped" : '') . '. Anyone not marked yes cannot be queued.'); return;
        case 'bat_optin':
            $db->prepare("UPDATE ap_battery SET opted_in=1, updated_at=? WHERE id=? AND company_id=? AND status='listed'")->execute([$now, $int('id'), $cid]); return;
        case 'bat_decline':
            $db->prepare("UPDATE ap_battery SET status='declined', updated_at=? WHERE id=? AND company_id=?")->execute([$now, $int('id'), $cid]); ap_flash('ok', 'Marked as said no. They will not be queued again.'); return;
        case 'bat_queue':
            $limit = (int) (ap_kv($db, $cid, 'battery_daily', '') ?: 20);
            $start = (new DateTime('today', sr_tz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            if ((int) ap_val($db, "SELECT COUNT(*) FROM ap_battery WHERE company_id=? AND status='queued' AND updated_at>=?", [$cid, $start]) >= $limit) { ap_flash('err', 'Daily limit reached. Try again tomorrow.'); return; }
            $n = $db->prepare("UPDATE ap_battery SET status='queued', updated_at=? WHERE id=? AND company_id=? AND opted_in=1 AND status='listed'");
            $n->execute([$now, $int('id'), $cid]);
            if ($n->rowCount()) ap_log($db, $cid, 'bell', 'Queued a battery follow-up message for a customer who agreed to hear from you');
            ap_flash($n->rowCount() ? 'ok' : 'err', $n->rowCount() ? 'Queued. It is held until WhatsApp is connected.' : 'Only customers who agreed can be queued.'); return;
        case 'file_add':
            if ($p('customer', 80) === '') return;
            $disco = in_array($p('disco', 12), AP_DISCOS, true) ? $p('disco', 12) : null;
            $db->prepare('INSERT INTO ap_files (company_id, created_at, updated_at, customer, disco, stage, docs_json) VALUES (?,?,?,?,?,?,?)')->execute([$cid, $now, $now, $p('customer', 80), $disco, 'docs', '[]']);
            ap_flash('ok', 'File added.'); return;
        case 'file_save':
            $id = $int('id'); if (!$owns('ap_files', $id)) return;
            $docs = array_fill(0, count(AP_DOCS), false);
            foreach ((array) ($_POST['docs'] ?? []) as $i) if (isset($docs[(int) $i])) $docs[(int) $i] = true;
            $stage = isset(AP_FILE_STAGES[$p('stage', 12)]) ? $p('stage', 12) : 'docs';
            $end = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p('agreement_end', 10)) ? $p('agreement_end', 10) : null;
            $db->prepare('UPDATE ap_files SET stage=?, agreement_end=?, docs_json=?, note=?, updated_at=? WHERE id=? AND company_id=?')->execute([$stage, $end, json_encode($docs), $p('note', 300) ?: null, $now, $id, $cid]);
            ap_flash('ok', 'Saved.'); return;
        case 'sys_add':
            if ($p('customer', 80) === '') return;
            $on = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p('installed_on', 10)) ? $p('installed_on', 10) : date('Y-m-d');
            $db->prepare('INSERT INTO ap_systems (company_id, created_at, customer, phone, site, installed_on, warranty_years, panels, inverter, serial, clean_every) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$cid, $now, $p('customer', 80), $p('phone', 20) ?: null, $p('site', 120) ?: null, $on, max(1, min(30, $int('warranty_years') ?: 10)), $p('panels', 80) ?: null, $p('inverter', 80) ?: null, $p('serial', 80) ?: null, max(1, min(24, $int('clean_every') ?: 6))]);
            ap_flash('ok', 'System added.'); return;
        case 'sys_clean':
            $db->prepare('UPDATE ap_systems SET last_clean=? WHERE id=? AND company_id=?')->execute([date('Y-m-d'), $int('id'), $cid]); return;
        case 'fault_add':
            $sid = $int('id'); if (!$owns('ap_systems', $sid) || $p('descr', 500) === '') return;
            $db->prepare('INSERT INTO ap_faults (company_id, system_id, created_at, descr, status) VALUES (?,?,?,?,?)')->execute([$cid, $sid, $now, $p('descr', 500), 'open']); ap_flash('ok', 'Fault logged.'); return;
        case 'fault_done':
            $db->prepare("UPDATE ap_faults SET status='fixed' WHERE id=? AND company_id=?")->execute([$int('id'), $cid]); return;
        case 'user_add':
            if ($me['role'] !== 'owner') return;
            $email = strtolower($p('email', 120)); $name = $p('name', 80);
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { ap_flash('err', 'Add a name and a valid email.'); return; }
            if (ap_val($db, 'SELECT COUNT(*) FROM ap_users WHERE email = ?', [$email])) { ap_flash('err', 'That email already has a login.'); return; }
            $pw = ap_temp_password();
            $db->prepare('INSERT INTO ap_users (company_id, email, name, pass_hash, role, must_change, created_at) VALUES (?,?,?,?,?,?,?)')->execute([$cid, $email, $name, password_hash($pw, PASSWORD_BCRYPT), 'member', 1, $now]);
            $_SESSION['new_pw'] = [$email, $pw]; ap_flash('ok', 'Team member added.'); return;
    }
}

function ap_temp_password(): string {
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789'; $o = '';
    for ($i = 0; $i < 14; $i++) $o .= $chars[random_int(0, strlen($chars) - 1)];
    return $o;
}

function ap_draft(PDO $db, array $me, string $customerMsg, array $e): array {
    $cid = (int) $me['company_id'];
    $rates = ap_rates($db, $cid);
    $ctx = 'Company: ' . $me['company_name'] . '. Greeting style: ' . (ap_kv($db, $cid, 'greeting', '') ?: 'friendly and short') . '. Rate sheet (the only prices you may mention, in Rs): ' . json_encode(array_filter($rates, fn($v) => $v !== null)) . '.';
    if ($e) $ctx .= ' Known: city ' . ($e['city'] ?? 'unknown') . ', DISCO ' . ($e['disco'] ?? 'unknown') . ', monthly bill ' . ($e['monthly_bill'] ?? 'unknown') . ', sanctioned load ' . ($e['sanctioned_kw'] ?? 'unknown') . '.';
    $r = ai_chat($db, $cid, 'draft', [['role' => 'system', 'content' => ai_house_rules() . ' ' . $ctx], ['role' => 'user', 'content' => $customerMsg]], 400);
    if (!$r['ok']) return ['ok' => false, 'error' => $r['error'], 'reply' => '', 'needs_person' => false, 'fields' => []];
    $j = json_decode(trim(preg_replace('/^```(?:json)?|```$/m', '', $r['text'])), true);
    if (!is_array($j) || empty($j['reply']) || !is_string($j['reply'])) return ['ok' => false, 'error' => 'bad_reply', 'reply' => '', 'needs_person' => false, 'fields' => []];
    return ['ok' => true, 'error' => '', 'reply' => sr_clean($j['reply'], 700), 'needs_person' => !empty($j['needs_person']), 'fields' => is_array($j['fields'] ?? null) ? $j['fields'] : []];
}

function ap_export(PDO $db, int $cid, string $t): void {
    $map = [
        'enquiries' => ['SELECT created_at, name, phone, city, disco, monthly_bill, sanctioned_kw, stage, note FROM ap_enquiries WHERE company_id = ? ORDER BY id', ['created_at', 'name', 'phone', 'city', 'disco', 'monthly_bill', 'sanctioned_kw', 'stage', 'note']],
        'quotes' => ['SELECT created_at, customer, kw, battery_kwh, disco, total, status, approved_by FROM ap_quotes WHERE company_id = ? ORDER BY id', ['created_at', 'customer', 'kw', 'battery_kwh', 'disco', 'total', 'status', 'approved_by']],
        'systems' => ['SELECT customer, phone, site, installed_on, warranty_years, panels, inverter, serial FROM ap_systems WHERE company_id = ? ORDER BY id', ['customer', 'phone', 'site', 'installed_on', 'warranty_years', 'panels', 'inverter', 'serial']],
    ];
    if (!isset($map[$t])) { http_response_code(404); echo 'Not found'; return; }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="solarrequests-' . $t . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $map[$t][1]);
    foreach (ap_all($db, $map[$t][0], [$cid]) as $r) fputcsv($out, array_map(fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, array_values($r)));
    fclose($out);
}
