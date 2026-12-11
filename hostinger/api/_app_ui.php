<?php
if (!defined('SR_APP')) { http_response_code(404); exit; }

if (!function_exists('h')) { function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); } }
function ap_url(string $v = 'today', array $q = []): string { return '/app/' . $v . ($q ? '?' . http_build_query($q) : ''); }

function ap_icon(string $n): string {
    static $p = [
        'today' => '<path d="M4 13h6V4H4zM14 20h6V4h-6zM4 20h6v-3H4z"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.5 7.2L4 20.5l1.4-4.6A8 8 0 1 1 21 12z"/>',
        'board' => '<path d="M4 5h5v14H4zM10 5h5v9h-5zM16 5h4v6h-4z"/>',
        'quote' => '<path d="M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5"/>',
        'bell' => '<path d="M6 17V11a6 6 0 1 1 12 0v6l2 2H4zM10 21h4"/>',
        'file' => '<path d="M6 3h9l4 4v14H6zM9 12l2 2 4-4"/>',
        'wrench' => '<path d="M14 6a4 4 0 0 0 5 5l-9 9a2.1 2.1 0 0 1-3-3zM14 6l3 3"/>',
        'report' => '<path d="M5 20V10M12 20V4M19 20v-7"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
        'more' => '<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function ap_css(): string {
    return <<<'CSS'
@font-face{font-family:'Geist';src:url('/fonts/geist.woff2') format('woff2');font-weight:100 900;font-display:swap}
@font-face{font-family:'Bricolage Grotesque';src:url('/fonts/bricolage.woff2') format('woff2');font-weight:200 800;font-display:swap}
:root{--ink:#0b1630;--ink2:#41506b;--ink3:#66748e;--day:#fffbf1;--day2:#f7f0df;--card:#fff;--line:#e6dfcc;--line2:#cfc6ad;--sun:#ffb21e;--sun2:#ff8a1e;--ok:#0a7d57;--bad:#b42323;--blue:#1a5ec2;--night:#0b1630;--ease:cubic-bezier(.22,1,.36,1)}
*{box-sizing:border-box;margin:0}
body{font:15px/1.5 'Geist',system-ui,sans-serif;color:var(--ink);background:var(--day);min-height:100vh;-webkit-font-smoothing:antialiased}
h1,h2,h3{font-family:'Bricolage Grotesque','Geist',sans-serif;letter-spacing:-.02em;line-height:1.12}
a{color:inherit}.brand,.nav a,.tabs a{text-decoration:none}
button,input,select,textarea{font:inherit;color:inherit}
:focus-visible{outline:2px solid var(--blue);outline-offset:2px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;border:0;border-radius:11px;padding:.62rem 1rem;font-weight:600;cursor:pointer;text-decoration:none;background:linear-gradient(135deg,var(--sun),var(--sun2));color:var(--ink);transition:transform .25s var(--ease),box-shadow .25s,filter .2s;box-shadow:0 6px 18px -10px #c46a00;min-height:40px}
.btn:hover{transform:translateY(-2px);filter:brightness(1.04)}.btn:active{transform:none}
.btn.ghost{background:#fff;box-shadow:inset 0 0 0 1px var(--line2)}.btn.ghost:hover{box-shadow:inset 0 0 0 1.5px var(--ink)}
.btn.ink{background:var(--night);color:#fff;box-shadow:none}
.btn.wa{background:#1fa855;color:#fff;box-shadow:none}
.btn.sm{padding:.35rem .7rem;font-size:.85rem;min-height:34px;border-radius:9px}
.btn.danger{background:#fff;color:var(--bad);box-shadow:inset 0 0 0 1px #e9b9b9}
input[type=text],input[type=password],input[type=email],input[type=search],input[type=number],input[type=date],input[type=tel],select,textarea{width:100%;background:#fff;border:1px solid var(--line2);border-radius:10px;padding:.6rem .75rem;min-height:42px}
textarea{min-height:90px;resize:vertical}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--ink);box-shadow:0 0 0 3px rgba(255,178,30,.35)}
label.f{display:grid;gap:.3rem;font-size:.84rem;color:var(--ink2);font-weight:500}
.grid{display:grid;gap:.8rem}.g2{grid-template-columns:repeat(2,minmax(0,1fr))}.g3{grid-template-columns:repeat(3,minmax(0,1fr))}.g4{grid-template-columns:repeat(4,minmax(0,1fr))}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:1.1rem 1.2rem}
.card h2{font-size:1.15rem;margin-bottom:.7rem}.card h3{font-size:1rem;margin-bottom:.4rem}
.muted{color:var(--ink3)}.small{font-size:.85rem}.mono{font-variant-numeric:tabular-nums}
.chip{display:inline-block;font-size:.72rem;font-weight:700;padding:.1rem .55rem;border-radius:99px;background:var(--day2);color:var(--ink2)}
.chip.ok{background:#dcf5ea;color:var(--ok)}.chip.warn{background:#fff0c9;color:#8a5a00}.chip.bad{background:#fde3e3;color:var(--bad)}.chip.blue{background:#e1ecfb;color:var(--blue)}
.notice{padding:.8rem 1rem;border-radius:12px;font-size:.9rem;background:#fff7e0;border:1px solid #f0d58a;color:#6b4a00}
.notice.err{background:#fde8e8;border-color:#efb7b7;color:#8d1d1d}.notice.ok{background:#e3f6ee;border-color:#a8dcc6;color:#0b5a40}
.toast{position:fixed;left:50%;top:14px;transform:translate(-50%,-30px);opacity:0;z-index:50;animation:toast 5s var(--ease) .1s forwards;max-width:92vw}
@keyframes toast{8%,88%{opacity:1;transform:translate(-50%,0)}100%{opacity:0;transform:translate(-50%,-30px)}}
table{width:100%;border-collapse:collapse}th{font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;color:var(--ink3);text-align:left;padding:.5rem .6rem;border-bottom:1px solid var(--line)}
td{padding:.65rem .6rem;border-bottom:1px solid var(--line);vertical-align:top}tr:last-child td{border-bottom:0}
.scroll{overflow-x:auto;max-width:100%}.scroll table{min-width:480px}.grid>*{min-width:0}.chip{max-width:100%;white-space:normal;line-height:1.3}
/* shell */
.shell{display:grid;grid-template-columns:230px minmax(0,1fr);min-height:100vh}
.side{position:sticky;top:0;height:100vh;padding:1.1rem .8rem;border-right:1px solid var(--line);background:#fffdf7;display:flex;flex-direction:column;gap:1rem}
.brand{display:flex;align-items:center;gap:.6rem;font-family:'Bricolage Grotesque';font-weight:700;font-size:1.1rem;padding:.2rem .5rem}
.sun{width:32px;height:32px;border-radius:10px;background:linear-gradient(135deg,var(--sun),var(--sun2));display:grid;place-items:center;flex:none}
.sun:after{content:"";width:12px;height:12px;border-radius:50%;background:var(--night)}
.nav{display:grid;gap:.15rem}
.nav a{display:flex;align-items:center;gap:.7rem;padding:.55rem .7rem;border-radius:10px;color:var(--ink2);text-decoration:none;transition:background .2s,transform .25s var(--ease)}
.nav a:hover{background:var(--day2);transform:translateX(3px)}
.nav a.on{background:var(--night);color:#fff;font-weight:600}
.nav .pill{margin-left:auto;background:var(--sun);color:var(--ink);border-radius:99px;font-size:.7rem;font-weight:700;padding:.05rem .45rem}
.side .foot{margin-top:auto;font-size:.8rem;color:var(--ink3);display:grid;gap:.4rem;padding:0 .5rem}
.main{padding:1.4rem clamp(1rem,3vw,2.2rem) 5.5rem;min-width:0;max-width:1180px;width:100%}
.top{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:.8rem;margin-bottom:1.2rem}
.top h1{font-size:clamp(1.5rem,1.1rem + 1.4vw,2.1rem)}
.top p{color:var(--ink3);font-size:.92rem}
.tabs{display:none}
@media(max-width:860px){
 .shell{grid-template-columns:1fr}.side{display:none}
 .tabs{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;left:0;right:0;bottom:0;z-index:20;background:#fffdf7;border-top:1px solid var(--line);padding:.3rem .2rem calc(.3rem + env(safe-area-inset-bottom))}
 .tabs a{display:grid;justify-items:center;gap:.1rem;padding:.35rem 0;font-size:.7rem;color:var(--ink3);text-decoration:none;border-radius:10px}
 .tabs a.on{color:var(--ink);font-weight:700}.tabs a.on svg{color:var(--sun2)}
 .g2,.g3,.g4{grid-template-columns:1fr}.g4.keep,.g2.keep{grid-template-columns:repeat(2,minmax(0,1fr))}
}
/* board */
.board{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(230px,1fr);gap:.8rem;overflow-x:auto;padding-bottom:.6rem;scroll-snap-type:x proximity}
.col{background:var(--day2);border-radius:16px;padding:.7rem;min-height:140px;scroll-snap-align:start}
.col h3{font-size:.85rem;display:flex;justify-content:space-between;margin-bottom:.6rem;color:var(--ink2)}
.ecard{background:#fff;border:1px solid var(--line);border-radius:12px;padding:.7rem .8rem;margin-bottom:.5rem;display:grid;gap:.3rem;transition:transform .25s var(--ease),box-shadow .25s}
.ecard:hover{transform:translateY(-2px);box-shadow:0 12px 24px -16px rgba(11,22,48,.5)}
.ecard a.t{font-weight:600;text-decoration:none}
.kpi{display:grid;gap:.1rem}.kpi b{font:700 2rem/1 'Bricolage Grotesque'}.kpi span{font-size:.82rem;color:var(--ink3)}
.thread{display:grid;gap:.5rem}
.msg{max-width:88%;padding:.55rem .75rem;border-radius:14px;font-size:.92rem;white-space:pre-wrap;overflow-wrap:anywhere}
.msg.cust{background:#fff;border:1px solid var(--line);justify-self:start}.msg.team{background:#dff5e6;justify-self:end}.msg.draft{background:#fff7e0;border:1px dashed #d9b24a;justify-self:end}
.msg small{display:block;color:var(--ink3);font-size:.72rem;margin-top:.15rem}
.rowbtns{display:flex;flex-wrap:wrap;gap:.4rem}
.formrow{display:flex;flex-wrap:wrap;gap:.6rem;align-items:flex-end}
.formrow>*{flex:1 1 150px}
.empty{padding:1.6rem;text-align:center;color:var(--ink3)}
/* day */
.day{background:var(--night);color:#fff;border-radius:22px;padding:1.4rem 1.5rem;margin-bottom:1.4rem;background-image:radial-gradient(520px 220px at 100% 0,rgba(255,178,30,.28),transparent 70%)}
.day .hello{color:#c9d3ea;font-size:.95rem;margin-bottom:.3rem}
.day h2{font-size:clamp(1.5rem,1.1rem + 1.6vw,2.2rem);color:#fff}.day .hl{color:var(--sun)}
.day .status{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.9rem}.day .chip{background:rgba(255,255,255,.12);color:#e8eefc}.day .chip.ok{background:rgba(31,168,85,.25);color:#b8f1d0}.day .chip.warn{background:rgba(255,178,30,.22);color:#ffd98a}
.blk{margin-bottom:1.5rem}.blk>h2{font-size:1.2rem;margin-bottom:.7rem}
.items{display:grid;gap:.7rem}
.item{background:#fff;border:1px solid var(--line);border-radius:18px;padding:1rem 1.1rem;display:grid;gap:.5rem;transition:opacity .4s,transform .4s var(--ease),border-color .3s}
.item.fin{border-color:#a8dcc6;background:#f2fbf6}
.ih{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}.ih .muted{margin-left:auto}
.tag{font-size:.7rem;font-weight:700;padding:.12rem .55rem;border-radius:99px;text-transform:uppercase;letter-spacing:.04em;background:var(--day2)}
.t-reply{background:#e1ecfb;color:var(--blue)}.t-quotation{background:#fff0c9;color:#8a5a00}.t-takeover{background:#fde3e3;color:var(--bad)}
.it{color:var(--ink2);overflow-wrap:anywhere}.ia{margin-top:.2rem}.inl{display:inline}
.feed{list-style:none;display:grid;background:#fff;border:1px solid var(--line);border-radius:18px;padding:.3rem 1rem}
.feed li{display:grid;grid-template-columns:34px 1fr auto;gap:.7rem;align-items:center;padding:.7rem 0;border-bottom:1px solid var(--line)}.feed li:last-child{border-bottom:0}
.fi{width:30px;height:30px;border-radius:9px;background:var(--day2);display:grid;place-items:center;color:var(--ink2)}.fi svg{width:16px;height:16px}
.setup{list-style:none;display:grid;gap:.5rem}.setup li{display:grid;grid-template-columns:28px 1fr auto;gap:.7rem;align-items:center;padding:.4rem 0}
.setup .dot{width:24px;height:24px;border-radius:50%;box-shadow:inset 0 0 0 2px var(--line2);display:grid;place-items:center;font-size:.8rem;font-weight:700}.setup .ok .dot{background:var(--ok);color:#fff;box-shadow:none}
@media(max-width:560px){.feed li{grid-template-columns:34px 1fr}.feed li .small{grid-column:2}.ih .muted{margin-left:0;width:100%}}
.brand{color:inherit}
/* assistant */
.as{max-width:760px;margin:0 auto;display:grid;gap:0;min-height:calc(100vh - 3rem);grid-template-rows:auto 1fr auto}
.as-top{display:flex;align-items:center;gap:.8rem;padding:.4rem .2rem 1rem;position:sticky;top:0;background:linear-gradient(var(--day) 75%,transparent);z-index:5}
.as-av{width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,var(--sun),var(--sun2));display:grid;place-items:center;position:relative;flex:none}
.as-av i{width:16px;height:16px;border-radius:50%;background:var(--night)}
.as-av:after{content:"";position:absolute;inset:-5px;border-radius:50%;border:2px solid rgba(255,178,30,.5);animation:ring 2.4s ease-out infinite}
@keyframes ring{0%{transform:scale(.9);opacity:.9}100%{transform:scale(1.35);opacity:0}}
.as-top strong{display:block;font:700 1.15rem 'Bricolage Grotesque'}
.as-st{font-size:.82rem;color:var(--ink3)}.as-st:before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:.4rem;background:var(--line2)}.as-st.on:before{background:#1fa855;box-shadow:0 0 0 4px rgba(31,168,85,.2)}
.as-thread{display:grid;gap:.7rem;align-content:start;padding-bottom:1rem}
.bub{max-width:92%;padding:.85rem 1rem;border-radius:18px;display:grid;gap:.5rem;animation:pop .5s var(--ease) both;overflow-wrap:anywhere}
@keyframes pop{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.bub.ai{background:#fff;border:1px solid var(--line);border-top-left-radius:6px;justify-self:start}
.bub.me{background:var(--night);color:#fff;border-top-right-radius:6px;justify-self:end}
.bub p{line-height:1.5}.bub blockquote{background:var(--day2);border-left:3px solid var(--sun);border-radius:10px;padding:.6rem .8rem;color:var(--ink2);font-size:.92rem}
.bub.item.fin{background:#f2fbf6;border-color:#a8dcc6}
.bub .tag{justify-self:start}
.bub .feed{border:0;padding:0;background:none}
.typing{display:flex;align-items:center;gap:.6rem;color:var(--ink3);font-size:.9rem;padding:.6rem .9rem}
.dots{display:inline-flex;gap:3px}.dots i{width:6px;height:6px;border-radius:50%;background:var(--ink3);animation:blink 1.2s infinite}.dots i:nth-child(2){animation-delay:.2s}.dots i:nth-child(3){animation-delay:.4s}
@keyframes blink{0%,60%,100%{opacity:.25}30%{opacity:1}}
.typing.busy{background:var(--day2)}
.as-comp{position:sticky;bottom:0;background:linear-gradient(transparent,var(--day) 28%);padding:1.4rem 0 .6rem;display:grid;gap:.6rem;z-index:6}
.chips{display:flex;gap:.4rem;overflow-x:auto;padding-bottom:.2rem;scrollbar-width:none}.chips::-webkit-scrollbar{display:none}
.chipb{flex:none;border:1px solid var(--line2);background:#fff;border-radius:99px;padding:.4rem .85rem;font-size:.86rem;cursor:pointer;text-decoration:none;color:var(--ink);white-space:nowrap;transition:transform .25s var(--ease),border-color .2s}
.chipb:hover{transform:translateY(-2px);border-color:var(--ink)}
.as-in{display:flex;gap:.5rem}.as-in input{flex:1;border-radius:99px;padding:.75rem 1.1rem;box-shadow:0 10px 30px -22px rgba(11,22,48,.6)}.as-in .btn{border-radius:99px;padding-inline:1.3rem}
body.demo .main{padding-bottom:1rem}
.dm-bar{display:flex;flex-wrap:wrap;align-items:center;gap:.8rem;padding:.8rem clamp(1rem,3vw,2rem);border-bottom:1px solid var(--line);background:#fffdf7}
.dm-cta{margin-left:auto;display:flex;gap:.5rem}
@media(max-width:860px){.as{min-height:calc(100vh - 8rem)}.as-comp{bottom:58px}body.demo .as-comp{bottom:0}.bub{max-width:100%}.dm-cta{margin-left:0;width:100%}}
/* login */
.gate{min-height:100vh;display:grid;place-items:center;padding:1.2rem;background:radial-gradient(800px 420px at 80% -10%,rgba(255,178,30,.28),transparent 60%),var(--day)}
.gate .box{width:min(430px,100%);background:#fff;border:1px solid var(--line);border-radius:22px;padding:2rem 1.7rem;box-shadow:0 40px 80px -50px rgba(11,22,48,.55)}
.gate h1{font-size:1.7rem;margin:.9rem 0 .3rem}.gate form{display:grid;gap:.85rem;margin-top:1rem}
.gate .help{display:flex;flex-wrap:wrap;gap:.9rem;margin-top:1.1rem;font-size:.85rem}.gate .help a{color:var(--ink2)}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.toast{opacity:1;transform:translate(-50%,0)}}
CSS;
}

function ap_head(string $title): string {
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#fffbf1"><title>' . h($title) . ' · SolarRequests</title><link rel="icon" href="/favicon.svg"><style>' . ap_css() . '</style></head>';
}

function ap_login_page(?string $err = null, string $email = ''): void {
    echo ap_head('Log in') . '<body><div class="gate"><div class="box"><div class="sun" aria-hidden="true"></div><h1>Log in</h1><p class="muted">The SolarRequests app for your company.</p>';
    if ($err) echo '<div class="notice err" role="alert" style="margin-top:1rem">' . h($err) . '</div>';
    echo '<form method="post" action="/app" autocomplete="on"><input type="hidden" name="a" value="login">'
        . '<label class="f">Email<input type="email" name="email" value="' . h($email) . '" required autocomplete="username" autofocus></label>'
        . '<label class="f">Password<input type="password" name="password" required autocomplete="current-password"></label>'
        . '<button class="btn" type="submit">Log in</button></form>'
        . '<div class="help"><a href="/trial">Start a free trial</a><a href="https://wa.me/923152552692?text=' . rawurlencode('Hi SolarRequests, I need help with my login.') . '" rel="noopener">Login help on WhatsApp</a><a href="/">Back to the website</a></div>'
        . '<p class="muted small" style="margin-top:1rem">Logins are created by us during setup. We never ask for your password on WhatsApp.</p></div></div></body></html>';
}

function ap_shell_paused(array $me): void {
    echo ap_head('Paused') . '<body><div class="gate"><div class="box"><div class="sun" aria-hidden="true"></div><h1>Your account is paused</h1><p class="muted" style="margin:.6rem 0 1rem">Nothing is being handled for ' . h($me['company_name']) . ' right now. Message us and we will switch it back on.</p><a class="btn wa" href="https://wa.me/923152552692">Message us on WhatsApp</a> <a class="btn ghost" href="/app/logout">Log out</a></div></div></body></html>';
}

function ap_nav_items(): array {
    return [
        ['today', 'Your day', 'today'], ['chats', 'Conversations', 'chat'], ['enquiries', 'Enquiries', 'board'], ['quotes', 'Quotes', 'quote'],
        ['battery', 'Battery follow-up', 'bell'], ['files', 'Net billing files', 'file'], ['aftersales', 'After-sales', 'wrench'],
        ['reports', 'Reports', 'report'], ['settings', 'Settings', 'gear'],
    ];
}

function ap_page(array $me, string $view, array $v, PDO $db, string $csrf): void {
    $cid = (int) $me['company_id'];
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    echo ap_head($v['title']) . '<body><div class="shell"><aside class="side"><a class="brand" href="/app/today"><span class="sun"></span>SolarRequests</a><nav class="nav" aria-label="App">';
    $needs = (int) ap_val($db, 'SELECT COUNT(*) FROM ap_enquiries WHERE company_id = ? AND needs_you = 1 AND stage NOT IN (\'won\',\'lost\')', [$cid]);
    foreach (ap_nav_items() as [$k, $label, $ic]) {
        echo '<a href="' . ap_url($k) . '"' . ($k === $view ? ' class="on" aria-current="page"' : '') . '>' . ap_icon($ic) . h($label) . ($k === 'enquiries' && $needs ? '<span class="pill">' . $needs . '</span>' : '') . '</a>';
    }
    echo '</nav><div class="foot"><strong style="color:var(--ink)">' . h($me['company_name']) . '</strong><span>' . h($me['name']) . '</span><a href="/app/logout">Log out</a></div></aside><main class="main" id="main">';
    if ($flash) echo '<div class="toast"><div class="notice ' . ($flash[0] === 'ok' ? 'ok' : 'err') . '" role="status">' . h($flash[1]) . '</div></div>';
    if ($me['company_status'] === 'trial' && $me['trial_ends'] && $me['trial_ends'] < sr_today_pk()) {
        echo '<div class="notice" style="margin-bottom:1rem">Your 14-day trial ended on ' . h($me['trial_ends']) . '. Message us on WhatsApp to continue. Your data stays safe.</div>';
    }
    if ($me['must_change']) echo '<div class="notice" style="margin-bottom:1rem">Choose your own password to continue. The one we gave you was temporary.</div>';
    echo '<header class="top"><div><h1>' . h($v['title']) . '</h1>' . (!empty($v['sub']) ? '<p>' . h($v['sub']) . '</p>' : '') . '</div></header>';
    ($v['render'])($db, $me, $csrf);
    echo '</main></div><nav class="tabs" aria-label="App">';
    foreach ([['today', 'Your day', 'today'], ['chats', 'Chats', 'chat'], ['enquiries', 'Enquiries', 'board'], ['quotes', 'Quotes', 'quote'], ['reports', 'More', 'more']] as [$k, $label, $ic]) {
        $on = $k === $view || ($k === 'reports' && in_array($view, ['battery', 'files', 'aftersales', 'reports', 'settings'], true));
        echo '<a href="' . ap_url($k === 'reports' ? 'more' : $k) . '"' . ($on ? ' class="on"' : '') . '>' . ap_icon($ic) . $label . '</a>';
    }
    echo '</nav></body></html>';
}

function ap_val(PDO $db, string $sql, array $args = []) { $st = $db->prepare($sql); $st->execute($args); return $st->fetchColumn(); }
function ap_all(PDO $db, string $sql, array $args = []): array { $st = $db->prepare($sql); $st->execute($args); return $st->fetchAll(); }
function ap_row(PDO $db, string $sql, array $args = []): ?array { $st = $db->prepare($sql); $st->execute($args); return $st->fetch() ?: null; }
function ap_kv(PDO $db, int $cid, string $k, string $d = ''): string { $v = ap_val($db, 'SELECT v FROM ap_kv WHERE company_id = ? AND k = ?', [$cid, $k]); return $v === false ? $d : (string) $v; }
function ap_kv_set(PDO $db, int $cid, string $k, string $v): void {
    $mysql = sr_driver($db) === 'mysql';
    $sql = $mysql ? 'INSERT INTO ap_kv (company_id, k, v) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)' : 'INSERT INTO ap_kv (company_id, k, v) VALUES (?, ?, ?) ON CONFLICT(company_id, k) DO UPDATE SET v = excluded.v';
    $db->prepare($sql)->execute([$cid, $k, $v]);
}
function ap_hidden(string $csrf, string $a, array $extra = []): string {
    $o = '<input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="a" value="' . h($a) . '">';
    foreach ($extra as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
    return $o;
}
function ap_ago(string $utc): string {
    $d = time() - strtotime($utc . ' UTC');
    if ($d < 90) return 'just now'; if ($d < 3600) return (int) ($d / 60) . ' min ago'; if ($d < 86400) return (int) ($d / 3600) . ' h ago';
    return (int) ($d / 86400) . ' d ago';
}
