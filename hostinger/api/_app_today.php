<?php
// Example day: the public, made-up screen of the assistant. No database, no sign-in, no real data.
if (!defined('SR_APP')) { http_response_code(404); exit; }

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

function ap_demo_page(): void {
    $d = ap_sample_day(); $d['online'] = true; $d['status'] = 'Example: working';
    echo ap_head('Example day') . '<body class="demo"><header class="dm-bar"><a class="brand" href="/"><span class="sun"></span>SolarRequests</a><span class="chip warn">Example with made-up customers</span><span class="dm-cta"><a class="btn sm" href="/trial">Start free trial</a><a class="btn sm wa" href="https://wa.me/923152552692?text=' . rawurlencode('Hi SolarRequests, I saw the example day and want to see this for my company.') . '" rel="noopener">Chat with us</a></span></header><main class="main" style="margin-inline:auto">';
    ap_assistant($d, 'sample');
    echo '</main></body></html>';
}
