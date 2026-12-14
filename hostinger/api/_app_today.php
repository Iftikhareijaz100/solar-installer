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
        if ($r['phone'] && wa_connected()) $send = ap_form($csrf, 'msg_send_wa', '<button class="btn sm" type="submit">Send</button>', ['id' => $r['eid'], 'mid' => $r['id']], 'inl');
        elseif ($wa) $send = str_replace('<form method="post" class="inl">', '<form method="post" class="inl" onsubmit="window.open(' . h(json_encode($wa)) . ',\'_blank\',\'noopener\')">', $send);
        $out[] = ['type' => 'Reply', 'who' => $r['name'], 'meta' => ap_ago($r['ts']), 'text' => $r['body'], 'lead' => $r['name'] . ' wrote in. I drafted this reply. Shall I send it?',
            'actions' => $send . '<a class="btn sm ghost" href="' . ap_url('enquiry', ['id' => $r['eid']]) . '">Edit</a>' . ap_form($csrf, 'msg_skip', '<button class="btn sm ghost" type="submit">Skip</button>', ['id' => $r['eid'], 'mid' => $r['id']], 'inl')];
    }
    foreach (ap_all($db, "SELECT * FROM ap_quotes WHERE company_id = ? AND status = 'draft' ORDER BY created_at DESC LIMIT 10", [$cid]) as $q) {
        $w = json_decode((string) $q['warnings'], true) ?: [];
        $out[] = ['type' => 'Quotation', 'who' => $q['customer'], 'meta' => ap_ago($q['created_at']), 'lead' => 'I prepared a quotation for ' . $q['customer'] . ' from your rate sheet. Approve it?',
            'text' => rtrim(rtrim((string) $q['kw'], '0'), '.') . ' kW' . ((float) $q['battery_kwh'] > 0 ? ' with battery' : '') . ', Rs ' . number_format((int) $q['total']) . ($w ? '. Check first: ' . $w[0] : ''),
            'actions' => ap_form($csrf, 'quote_approve', '<button class="btn sm" type="submit">Approve</button>', ['id' => $q['id']], 'inl') . '<a class="btn sm ghost" href="' . ap_url('quote', ['id' => $q['id']]) . '">Review</a>'];
    }
    foreach (ap_all($db, "SELECT * FROM ap_enquiries WHERE company_id = ? AND needs_you = 1 AND stage NOT IN ('won','lost') ORDER BY updated_at DESC LIMIT 8", [$cid]) as $e) {
        $out[] = ['type' => 'Take over', 'who' => $e['name'], 'meta' => ap_ago($e['updated_at']), 'lead' => 'I stopped on ' . $e['name'] . '’s chat on purpose. Can you take this one?', 'text' => 'We stopped here on purpose' . ($e['city'] ? ' (' . $e['city'] . ')' : '') . ': this needs a person, such as a price, a promise or something we should not guess.',
            'actions' => '<a class="btn sm" href="' . ap_url('enquiry', ['id' => $e['id']]) . '">Open chat</a>'];
    }
    return $out;
}


function ap_sample_day(): array {
    return [
        'hello' => 'Good evening, Ali.',
        'brief' => 'Today I answered 9 new inquiries, read 5 bill photos, prepared 2 quotations and chased 3 missing documents. Three things need you, and then you are done for the day.',
        'needs' => [
            ['type' => 'Reply', 'who' => 'Bilal Ahmed, Lahore', 'meta' => '12 min ago', 'lead' => 'Bilal wrote “price for 10 kW?”. I drafted this reply. Shall I send it?', 'text' => 'Assalam o Alaikum Bilal. Thank you for writing. For a 10 kW system we need three things: a photo of your latest bill, your DISCO, and your sanctioned load. A person from our team will confirm the price after that.', 'actions' => [['Send it', 'Sent to Bilal on WhatsApp. I will tell you as soon as he replies.', 1], ['Change it', 'Opened the draft so you can edit it. I will wait.', 0], ['Skip', 'Skipped. I will not message Bilal until you say so.', 0]]],
            ['type' => 'Quotation', 'who' => 'Sana Malik, Karachi', 'meta' => '1 h ago', 'lead' => 'I prepared a quotation for Sana from your rate sheet. One thing to check first.', 'text' => '8 kW with battery, Rs 1,152,800. Her sanctioned load is 5 kW, so the size is capped at 5 kW. I left that for you to decide.', 'actions' => [['Approve', 'Approved with your name on it. It is ready to send.', 1], ['Review', 'Opened the quotation so you can change the size.', 0]]],
            ['type' => 'Take over', 'who' => 'Imran Sheikh, Faisalabad', 'meta' => '2 h ago', 'lead' => 'Imran sent a voice note about his roof. I did not guess what it says. Can you take this one?', 'text' => '', 'actions' => [['Open chat', 'Opened. Everything he has sent so far is in one place.', 1]]],
        ],
        'done' => [
            ['reply', 'Replied to 9 new inquiries and asked each for a bill photo, city and DISCO', '6:42 pm'],
            ['file', 'Read 5 bill photos and filled in the monthly bill for each customer', '5:15 pm'],
            ['quote', 'Prepared 2 quotations from your rate sheet and held them for your OK', '3:30 pm'],
            ['file', 'Chased 3 customers for a missing CNIC copy on their net billing files', '1:05 pm'],
            ['bell', 'Reminded 2 customers that their panel cleaning visit is due this month', '9:00 am'],
        ],
        'working' => ['Reading a bill photo from Mr Raza', 'Preparing a quotation for Mrs Khan', 'Waiting for the next message', 'Checking which net billing files are stuck'],
        'asks' => [
            ['What needs me?', 'Three things: Bilal’s reply, Sana’s quotation and Imran’s voice note. They are right above.'],
            ['Change panel rate to Rs 45 per watt', 'Done. New quotations use Rs 45 per watt from now on. The 2 I already prepared keep the old rate until you ask me to redo them.'],
            ['Why did you stop on Imran?', 'He sent a voice note, and I never guess what a voice note says. A person should listen to it.'],
            ['Send me the evening report', 'Here it is: 9 inquiries answered, 5 bills read, 2 quotations waiting for you, 3 files chased, 3 customers need you.'],
        ],
        'counts' => [16, 3],
    ];
}

// The assistant-first screen: a conversation, not a dashboard. Used for the public example and for each company's own day.
function ap_assistant(array $d, string $mode, string $csrf = ''): void {
    $sample = $mode === 'sample';
    $needs = $d['needs']; $nNeeds = count($needs);
    echo '<div class="as"><header class="as-top"><span class="as-av" aria-hidden="true"><i></i></span><div><strong>Your assistant</strong><span class="as-st ' . (!empty($d['online']) ? 'on' : 'off') . '">' . h($d['status'] ?? '') . '</span></div>' . ($sample ? '' : '<a class="conn ' . (!empty($d['online']) ? 'on' : 'wait') . '" style="margin-left:auto" href="' . h(ap_url('settings')) . '"><i></i>' . (!empty($d['online']) ? 'Working' : 'Getting set up') . '</a>') . '</header><div class="as-thread" id="thread" aria-live="polite">';
    if (!empty($d['setup'])) {
        echo '<div class="bub ai"><p>Before I can start working, I need three things. You do them once.</p><ol class="setup">';
        foreach ($d['setup'] as [$l, $ok, $href, $btn]) echo '<li class="' . ($ok ? 'ok' : '') . '"><span class="dot">' . ($ok ? '✓' : '') . '</span><span>' . h($l) . '</span>' . ($ok ? '<span class="chip ok">Done</span>' : '<a class="btn sm ghost" href="' . h($href) . '"' . (str_starts_with($href, 'http') ? ' target="_blank" rel="noopener"' : '') . '>' . h($btn) . '</a>') . '</li>';
        echo '</ol><p class="muted small">Want to see how a finished day feels first? <a href="' . h(ap_url('demo')) . '" target="_blank" rel="noopener">Open the example day</a>.</p></div>';
    }
    echo '<div class="bub ai"><p><strong>' . h($d['hello']) . '</strong> ' . h($d['brief']) . '</p></div>';
    foreach ($needs as $n) {
        echo '<div class="bub ai item"><span class="tag t-' . h(strtolower(str_replace(' ', '', $n['type']))) . '">' . h($n['type']) . '</span><p>' . h($n['lead']) . '</p>';
        if (($n['text'] ?? '') !== '') echo '<blockquote>' . h($n['text']) . '</blockquote>';
        echo '<div class="rowbtns ia">';
        if ($sample) foreach ($n['actions'] as [$bl, $after, $counts]) echo '<button type="button" class="btn sm' . ($counts ? '' : ' ghost') . '" data-after="' . h($after) . '" data-count="' . (int) $counts . '" data-label="' . h($bl) . '">' . h($bl) . '</button>';
        else echo $n['actions'];
        echo '</div></div>';
    }
    if (!$needs) echo '<div class="bub ai"><p>' . (!empty($d['online']) ? 'Nothing needs you right now. I will tell you when something does.' : 'Nothing needs you yet. Once WhatsApp is connected, replies and quotations I prepare will appear here for your OK.') . '</p></div>';
    if ($d['done']) {
        echo '<div class="bub ai"><p><strong>What I did today</strong></p><ul class="feed">';
        $ic = ['reply' => 'chat', 'quote' => 'quote', 'file' => 'file', 'bell' => 'bell', 'inquiry' => 'board'];
        foreach ($d['done'] as [$k, $t, $at]) echo '<li><span class="fi">' . ap_icon($ic[$k] ?? 'today') . '</span><span>' . h($t) . '</span><span class="muted small">' . h($at) . '</span></li>';
        echo '</ul></div>';
    }
    if (!empty($d['ask_out'])) echo '<div class="bub me"><p>' . h($d['ask_out'][0]) . '</p></div><div class="bub ai"><p>' . h($d['ask_out'][1]) . '</p></div>';
    echo '<div class="bub ai typing" id="working" aria-live="off"><span class="dots" aria-hidden="true"><i></i><i></i><i></i></span><span id="wtxt">' . h($d['working'][0] ?? '') . '</span></div>';
    echo '</div><div class="as-comp"><div class="chips">';
    foreach ($d['asks'] as $a) echo $sample ? '<button type="button" class="chipb" data-ask="' . h($a[0]) . '" data-reply="' . h($a[1]) . '">' . h($a[0]) . '</button>' : '<a class="chipb" href="' . h($a[1]) . '">' . h($a[0]) . '</a>';
    echo '</div>';
    if ($sample) echo '<form class="as-in" id="askf" onsubmit="return false"><input type="text" id="askt" placeholder="Tell me what to do, in your own words" aria-label="Tell your assistant what to do" autocomplete="off"><button class="btn" type="submit">Send</button></form>';
    else echo ap_form($csrf, 'ask', '<input type="text" name="q" maxlength="300" placeholder="Tell me what to do, in your own words" aria-label="Tell your assistant what to do" autocomplete="off" required><button class="btn" type="submit">Send</button>', [], 'as-in');
    echo '</div></div>';
    if ($sample) {
        $w = json_encode($d['working']);
        echo '<script>(function(){var th=document.getElementById("thread"),wk=document.getElementById("working"),wt=document.getElementById("wtxt"),W=' . $w . ',wi=0,left=' . (int) $d['counts'][1] . ';
function bub(c,t){var b=document.createElement("div");b.className="bub "+c;var p=document.createElement("p");p.textContent=t;b.appendChild(p);th.insertBefore(b,wk);b.scrollIntoView({behavior:"smooth",block:"center"});return b}
function say(me,ai){bub("me",me);wk.classList.add("busy");setTimeout(function(){wk.classList.remove("busy");bub("ai",ai)},900)}
setInterval(function(){wi=(wi+1)%W.length;wt.textContent=W[wi]},2600);
document.querySelectorAll("[data-after]").forEach(function(b){b.addEventListener("click",function(){var it=b.closest(".item");if(it.dataset.done)return;it.dataset.done=1;it.classList.add("fin");it.querySelector(".ia").innerHTML="<span class=\"chip ok\">"+b.dataset.label+"</span>";say(b.dataset.label,b.dataset.after)})});
document.querySelectorAll("[data-ask]").forEach(function(b){b.addEventListener("click",function(){say(b.dataset.ask,b.dataset.reply)})});
document.getElementById("askf").addEventListener("submit",function(){var i=document.getElementById("askt"),v=i.value.trim();if(!v)return;i.value="";say(v,"In your own account I understand this once your AI connection is on. For now, try one of the suggestions above.")});
})();</script>';
    }
}

function ap_v_today(PDO $db, array $me, string $csrf): void {
    $cid = (int) $me['company_id'];
    $start = (new DateTime('today', sr_tz()))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $needs = ap_needs_ok($db, $cid, $csrf);
    $done = array_map(fn($r) => [$r['kind'], $r['text'], (new DateTime($r['ts'] . ' UTC'))->setTimezone(sr_tz())->format('g:i a')],
        ap_all($db, 'SELECT kind, text, ts FROM ap_activity WHERE company_id = ? AND ts >= ? ORDER BY ts DESC LIMIT 12', [$cid, $start]));
    $n = count($done); $k = count($needs);
    $steps = ap_setup_steps($db, $cid);
    $allSet = !array_filter($steps, fn($s) => !$s[1]);
    $online = ai_connected() && wa_connected();
    $brief = $n ? 'Today I handled ' . $n . ($n === 1 ? ' thing' : ' things') . '. ' . ($k ? $k . ($k === 1 ? ' needs' : ' need') . ' your OK.' : 'Nothing else needs you.') : ($k ? $k . ($k === 1 ? ' thing needs' : ' things need') . ' your OK.' : 'I have not worked on anything yet today.');
    $d = ['hello' => ap_hello((string) $me['name']), 'brief' => $brief, 'needs' => $needs, 'done' => $done,
        'setup' => $allSet ? null : $steps, 'online' => $online, 'status' => $online ? 'Working for you' : 'Not connected yet',
        'working' => [$online ? 'Waiting for the next message' : 'Waiting to be connected'],
        'asks' => [['Show the evening report', ap_url('reports')], ['My customers', ap_url('enquiries')], ['Quotations', ap_url('quotes')], ['Net billing files', ap_url('files')]], 'ask_out' => null];
    if (!empty($_SESSION['ask_out'])) { $d['ask_out'] = $_SESSION['ask_out']; unset($_SESSION['ask_out']); }
    echo '<style>.top{display:none}</style>';
    ap_assistant($d, 'real', $csrf);
}

function ap_demo_page(): void {
    $d = ap_sample_day(); $d['online'] = true; $d['status'] = 'Example: working';
    echo ap_head('Example day') . '<body class="demo"><header class="dm-bar"><a class="brand" href="/"><span class="sun"></span>SolarRequests</a><span class="chip warn">Example with made-up customers</span><span class="dm-cta"><a class="btn sm" href="/trial">Start free trial</a><a class="btn sm wa" href="https://wa.me/923152552692?text=' . rawurlencode('Hi SolarRequests, I saw the example day and want to see this for my company.') . '" rel="noopener">Chat with us</a></span></header><main class="main" style="margin-inline:auto">';
    ap_assistant($d, 'sample');
    echo '</main></body></html>';
}

function ap_setup_steps(PDO $db, int $cid): array {
    return [
        ['Add your rates', ap_kv($db, $cid, 'rate_panel_per_w', '') !== '', ap_url('settings'), 'Open settings'],
        ['Connect WhatsApp', wa_connected(), 'https://wa.me/923152552692?text=' . rawurlencode('Hi SolarRequests, please connect our WhatsApp number.'), 'We do this with you'],
        ['Try one test message', ap_kv($db, $cid, 'test_done', '') === '1', ap_url('chats'), 'Try it'],
    ];
}

