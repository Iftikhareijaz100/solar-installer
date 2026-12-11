<?php
if (!defined('SR_APP')) { http_response_code(404); exit; }

// Activity log: one plain-language line for everything done on the company's behalf.
function ap_log(PDO $db, int $cid, string $kind, string $text): void {
    try { $db->prepare('INSERT INTO ap_activity (company_id, ts, kind, text) VALUES (?,?,?,?)')->execute([$cid, sr_now(), $kind, mb_substr($text, 0, 200)]); } catch (Throwable $e) { /* never break an action over the log */ }
}

function ap_hello(string $name): string {
    $h = (int) (new DateTime('now', sr_tz()))->format('G');
    $g = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
    $first = trim(explode(' ', trim($name))[0] ?? '');
    return $g . ($first !== '' ? ', ' . $first : '') . '.';
}

// What needs a person's OK: drafted replies, drafted quotations, and chats the rules handed over.
function ap_needs_ok(PDO $db, int $cid, string $csrf): array {
    $out = [];
    $rows = ap_all($db, "SELECT m.id, m.body, m.ts, e.id AS eid, e.name, e.phone FROM ap_messages m JOIN ap_enquiries e ON e.id = m.enquiry_id AND e.company_id = m.company_id WHERE m.company_id = ? AND m.state = 'draft' ORDER BY m.ts DESC LIMIT 10", [$cid]);
    foreach ($rows as $r) {
        $wa = $r['phone'] ? ap_wa_link($r['phone'], (string) $r['body']) : '';
        $send = ap_form($csrf, 'msg_sent', '<button class="btn sm" type="submit">' . ($wa ? 'Send on WhatsApp' : 'Mark as sent') . '</button>', ['id' => $r['eid'], 'mid' => $r['id']], 'inl')
            ;
        if ($wa) $send = str_replace('<form method="post" class="inl">', '<form method="post" class="inl" onsubmit="window.open(' . h(json_encode($wa)) . ',\'_blank\',\'noopener\')">', $send);
        $out[] = ['type' => 'Reply', 'who' => $r['name'], 'meta' => ap_ago($r['ts']), 'text' => $r['body'],
            'actions' => $send . '<a class="btn sm ghost" href="' . ap_url('enquiry', ['id' => $r['eid']]) . '">Edit</a>' . ap_form($csrf, 'msg_skip', '<button class="btn sm ghost" type="submit">Skip</button>', ['id' => $r['eid'], 'mid' => $r['id']], 'inl')];
    }
    foreach (ap_all($db, "SELECT * FROM ap_quotes WHERE company_id = ? AND status = 'draft' ORDER BY created_at DESC LIMIT 10", [$cid]) as $q) {
        $w = json_decode((string) $q['warnings'], true) ?: [];
        $out[] = ['type' => 'Quotation', 'who' => $q['customer'], 'meta' => ap_ago($q['created_at']),
            'text' => rtrim(rtrim((string) $q['kw'], '0'), '.') . ' kW' . ((float) $q['battery_kwh'] > 0 ? ' with battery' : '') . ', Rs ' . number_format((int) $q['total']) . ($w ? '. Check first: ' . $w[0] : ''),
            'actions' => ap_form($csrf, 'quote_approve', '<button class="btn sm" type="submit">Approve</button>', ['id' => $q['id']], 'inl') . '<a class="btn sm ghost" href="' . ap_url('quote', ['id' => $q['id']]) . '">Review</a>'];
    }
    foreach (ap_all($db, "SELECT * FROM ap_enquiries WHERE company_id = ? AND needs_you = 1 AND stage NOT IN ('won','lost') ORDER BY updated_at DESC LIMIT 8", [$cid]) as $e) {
        $out[] = ['type' => 'Take over', 'who' => $e['name'], 'meta' => ap_ago($e['updated_at']), 'text' => 'We stopped here on purpose' . ($e['city'] ? ' (' . $e['city'] . ')' : '') . ': this needs a person, such as a price, a promise or something we should not guess.',
            'actions' => '<a class="btn sm" href="' . ap_url('enquiry', ['id' => $e['id']]) . '">Open chat</a>'];
    }
    return $out;
}

function ap_sample_day(): array {
    return [
        'needs' => [
            ['type' => 'Reply', 'who' => 'Bilal Ahmed, Lahore', 'meta' => '12 min ago', 'text' => 'Assalam o Alaikum Bilal. Thank you for writing. For a 10 kW system we need three things: a photo of your latest bill, your DISCO, and your sanctioned load. A person from our team will confirm the price after that.', 'actions' => [['Send on WhatsApp', 'Reply sent.'], ['Skip', 'Skipped.']]],
            ['type' => 'Quotation', 'who' => 'Sana Malik, Karachi', 'meta' => '1 h ago', 'text' => '8 kW with battery, Rs 1,152,800. Check first: the sanctioned load is 5 kW, so the size is capped at 5 kW.', 'actions' => [['Approve', 'Approved.'], ['Review', 'Opened.']]],
            ['type' => 'Take over', 'who' => 'Imran Sheikh, Faisalabad', 'meta' => '2 h ago', 'text' => 'Sent a voice note about his roof. We cannot answer that for you.', 'actions' => [['Open chat', 'Opened.']]],
        ],
        'done' => [
            ['reply', 'Replied to 6 new inquiries and asked each for a bill photo, city and DISCO', '6:42 pm'],
            ['file', 'Read 4 bill photos and filled in the monthly bill for each customer', '5:15 pm'],
            ['quote', 'Prepared 2 quotations from your rate sheet and held them for your approval', '3:30 pm'],
            ['file', 'Chased 3 customers for a missing CNIC copy on their net billing files', '1:05 pm'],
            ['reply', 'Handed 1 voice-note chat to you, because we do not guess what was said', '11:20 am'],
            ['bell', 'Reminded 2 customers that their panel cleaning visit is due this month', '9:00 am'],
        ],
    ];
}

function ap_setup_steps(PDO $db, int $cid): array {
    return [
        ['Add your rates', ap_kv($db, $cid, 'rate_panel_per_w', '') !== '', ap_url('settings'), 'Open settings'],
        ['Connect WhatsApp', wa_connected(), 'https://wa.me/923152552692?text=' . rawurlencode('Hi SolarRequests, please connect our WhatsApp number.'), 'We do this with you'],
        ['Try one test message', ap_kv($db, $cid, 'test_done', '') === '1', ap_url('chats'), 'Try it'],
    ];
}

function ap_v_today(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $sample = ($_GET['sample'] ?? '') === '1';
    $start = (new DateTime('today', sr_tz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

    if ($sample) {
        $d = ap_sample_day();
        $needs = $d['needs']; $done = $d['done']; $doneCount = 16; $mode = 'sample';
    } else {
        $needs = ap_needs_ok($db, $cid, $csrf);
        $done = array_map(fn($r) => [$r['kind'], $r['text'], (new DateTime($r['ts'] . ' UTC'))->setTimezone(sr_tz())->format('g:i a')],
            ap_all($db, 'SELECT kind, text, ts FROM ap_activity WHERE company_id = ? AND ts >= ? ORDER BY ts DESC LIMIT 12', [$cid, $start]));
        $doneCount = (int) ap_val($db, 'SELECT COUNT(*) FROM ap_activity WHERE company_id = ? AND ts >= ?', [$cid, $start]);
        $mode = 'real';
    }
    $nNeeds = count($needs);

    if ($sample) echo '<div class="notice" style="margin-bottom:1rem"><strong>This is an example day with made-up customers.</strong> Tap the buttons to see what each one does. <a href="' . ap_url('today') . '">Back to my day</a></div>';

    echo '<section class="day"><p class="hello">' . h(ap_hello((string) $me['name'])) . '</p><h2><span id="dcount">' . $doneCount . '</span> ' . ($doneCount === 1 ? 'thing' : 'things') . ' handled today.<br><span class="hl">' . ($nNeeds ? '<span id="ncount">' . $nNeeds . '</span> ' . ($nNeeds === 1 ? 'needs' : 'need') . ' your OK.' : 'Nothing needs you right now.') . '</span></h2><div class="status">';
    $st = [['Replying to new inquiries', $sample || ai_connected() && wa_connected()], ['WhatsApp', $sample || wa_connected()], ['Quotations wait for your OK', true]];
    foreach ($st as [$l, $on]) echo '<span class="chip ' . ($on ? 'ok' : 'warn') . '">' . h($l) . ': ' . ($on ? 'on' : 'not connected yet') . '</span>';
    echo '</div></section>';

    echo '<section class="blk"><h2>Needs your OK</h2><div class="items" id="items">';
    if (!$needs) echo '<p class="empty">All clear. When a reply, a quotation or a chat needs you, it appears here with one button.</p>';
    foreach ($needs as $n) {
        echo '<article class="item"><div class="ih"><span class="tag t-' . h(strtolower(str_replace(' ', '', $n['type']))) . '">' . h($n['type']) . '</span><strong>' . h($n['who']) . '</strong><span class="muted small">' . h($n['meta']) . '</span></div><p class="it">' . h($n['text']) . '</p><div class="rowbtns ia">';
        if ($mode === 'sample') foreach ($n['actions'] as [$bl, $msg]) echo '<button type="button" class="btn sm' . (in_array($bl, ['Skip', 'Review', 'Open chat'], true) ? ' ghost' : '') . '" data-demo="' . h($msg) . '">' . h($bl) . '</button>';
        else echo $n['actions'];
        echo '</div></article>';
    }
    echo '</div></section>';

    echo '<section class="blk"><h2>Done for you today</h2>';
    if (!$done) echo '<div class="card"><p class="muted">Nothing yet today. Once WhatsApp is connected, everything we do for you shows up here in plain words: who we replied to, what we prepared, what we chased.</p>' . (!$sample ? '<p style="margin-top:.8rem"><a class="btn sm ink" href="' . ap_url('today', ['sample' => 1]) . '">See an example day</a></p>' : '') . '</div>';
    else {
        echo '<ul class="feed">';
        $ic = ['reply' => 'chat', 'quote' => 'quote', 'file' => 'file', 'bell' => 'bell', 'inquiry' => 'board'];
        foreach ($done as [$k, $t, $at]) echo '<li><span class="fi">' . ap_icon($ic[$k] ?? 'today') . '</span><span>' . h($t) . '</span><span class="muted small">' . h($at) . '</span></li>';
        echo '</ul>';
    }
    echo '</section>';

    if (!$sample) {
        $steps = ap_setup_steps($db, $cid); $doneN = count(array_filter($steps, fn($s) => $s[1]));
        if ($doneN < count($steps)) {
            echo '<section class="blk"><div class="card"><h2>Get set up: ' . $doneN . ' of ' . count($steps) . ' done</h2><ol class="setup">';
            foreach ($steps as [$l, $ok, $href, $btn]) echo '<li class="' . ($ok ? 'ok' : '') . '"><span class="dot">' . ($ok ? '✓' : '') . '</span><span>' . h($l) . '</span>' . ($ok ? '<span class="chip ok">Done</span>' : '<a class="btn sm ghost" href="' . h($href) . '"' . (str_starts_with($href, 'http') ? ' target="_blank" rel="noopener"' : '') . '>' . h($btn) . '</a>') . '</li>';
            echo '</ol><p class="muted small" style="margin-top:.7rem">You do this once. After that it runs, and you only tap OK on what appears above. <a href="' . ap_url('today', ['sample' => 1]) . '">See an example day</a></p></div></section>';
        }
        echo '<p class="small muted" style="margin-top:1.2rem">Everything we are handling, if you want to look: <a href="' . ap_url('enquiries') . '">Customers</a> · <a href="' . ap_url('quotes') . '">Quotations</a> · <a href="' . ap_url('files') . '">Net billing files</a> · <a href="' . ap_url('aftersales') . '">After-sales</a> · <a href="' . ap_url('reports') . '">Report</a></p>';
    }
    if ($sample) echo '<script>(function(){var n=document.getElementById("ncount"),d=document.getElementById("dcount");document.querySelectorAll("[data-demo]").forEach(function(b){b.addEventListener("click",function(){var it=b.closest(".item");if(!it||it.dataset.done)return;it.dataset.done=1;it.classList.add("fin");it.querySelector(".ia").innerHTML="<span class=\"chip ok\">"+b.dataset.demo+" In your real day this goes out on WhatsApp.</span>";if(n){n.textContent=Math.max(0,+n.textContent-1)}if(d){d.textContent=+d.textContent+1}})})})();</script>';
}
