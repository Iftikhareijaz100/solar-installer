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
@font-face{font-family:'Geist Mono';src:url('/fonts/geist-mono.woff2') format('woff2');font-weight:100 900;font-display:swap}
:root{--bg:#f3f5fa;--card:#fff;--card2:#f6f8fc;--inset:#f1f4fa;--line:#dde3ef;--line2:#b9c5dd;--ink:#0f1a2e;--ink2:#46556f;--ink3:#5f6e89;--sun:#2f5bff;--sun2:#1d3fcf;--sunText:#1d3fcf;--onsun:#fff;--warn:#e89a0c;--warnText:#8a4b00;--accBg:rgba(47,91,255,.10);--ok:#0a8a63;--okText:#07694c;--bad:#cf2d2d;--badText:#a31f1f;--blue:#1a68cc;--hover:rgba(15,26,46,.05);--sidebg:rgba(255,255,255,.88);--glow1:rgba(47,91,255,.10);--glow2:rgba(90,168,255,.11);--shadow:0 22px 44px -30px rgba(20,35,70,.45);--okBg:rgba(10,138,99,.11);--warnBg:rgba(255,178,30,.20);--badBg:rgba(207,45,45,.10);--blueBg:rgba(26,104,204,.10);--wa:#1fa855;--ease:cubic-bezier(.22,1,.36,1);--day:var(--bg);--day2:var(--inset);--night:var(--ink);color-scheme:light}
html[data-theme=dark]{--bg:#070b14;--card:#101a2e;--card2:#13203a;--inset:#0b1426;--line:#1f2d4a;--line2:#2d4168;--ink:#eaf0fb;--ink2:#a6b4cf;--ink3:#8394b3;--sunText:#a9bdff;--sun:#4d74ff;--sun2:#2f5bff;--warn:#ffb21e;--warnText:#ffc455;--accBg:rgba(110,140,255,.17);--ok:#35d6a0;--okText:#6fe8c3;--bad:#ff6b6b;--badText:#ff9a9a;--blue:#5aa8ff;--hover:rgba(255,255,255,.055);--sidebg:rgba(10,16,30,.84);--glow1:rgba(47,91,255,.10);--glow2:rgba(90,168,255,.08);--shadow:0 30px 60px -32px #000;--okBg:rgba(53,214,160,.13);--warnBg:rgba(255,178,30,.17);--badBg:rgba(255,107,107,.13);--blueBg:rgba(90,168,255,.15);color-scheme:dark}
*{box-sizing:border-box;margin:0}
html{-webkit-text-size-adjust:100%}
body{font:15px/1.5 'Geist',system-ui,sans-serif;color:var(--ink);background:var(--bg);min-height:100vh;-webkit-font-smoothing:antialiased;background-image:radial-gradient(900px 480px at 88% -8%,var(--glow1),transparent 62%),radial-gradient(700px 480px at -8% 6%,var(--glow2),transparent 62%);background-attachment:fixed}
h1,h2,h3{font-family:'Geist',sans-serif;letter-spacing:-.02em;line-height:1.12}
a{color:inherit}.brand,.nav a,.tabs a{text-decoration:none}
button,input,select,textarea{font:inherit;color:inherit}
:focus-visible{outline:2px solid var(--sun);outline-offset:2px}
.mono,.kpi b{font-variant-numeric:tabular-nums}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;border:0;border-radius:12px;padding:.6rem 1.05rem;font-weight:600;cursor:pointer;text-decoration:none;background:linear-gradient(135deg,var(--sun),var(--sun2));color:var(--onsun);transition:transform .25s var(--ease),box-shadow .25s,filter .2s;box-shadow:0 8px 22px -12px rgba(47,91,255,.6);min-height:40px}
.btn:hover{transform:translateY(-2px);filter:brightness(1.05)}.btn:active{transform:translateY(0) scale(.98)}
.btn.ghost{background:transparent;color:var(--ink);box-shadow:inset 0 0 0 1px var(--line2)}.btn.ghost:hover{box-shadow:inset 0 0 0 1px var(--sun);color:var(--sunText);filter:none}
.btn.ink{background:var(--ink);color:var(--bg);box-shadow:none}
.btn.wa{background:var(--wa);color:#fff;box-shadow:0 8px 22px -12px rgba(31,168,85,.9)}
.btn.sm{padding:.34rem .75rem;font-size:.85rem;min-height:34px;border-radius:10px}
.btn.danger{background:transparent;color:var(--badText);box-shadow:inset 0 0 0 1px var(--bad)}
input[type=text],input[type=password],input[type=email],input[type=search],input[type=number],input[type=date],input[type=tel],select,textarea{width:100%;background:var(--inset);border:1px solid var(--line);border-radius:12px;padding:.62rem .8rem;min-height:44px;transition:border-color .2s,box-shadow .2s,background .2s}
textarea{min-height:96px;resize:vertical}
input[type=file]{width:100%;padding:.5rem;border:1px dashed var(--line2);border-radius:12px;background:var(--inset)}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--sun);box-shadow:0 0 0 3px rgba(47,91,255,.22);background:var(--card)}
input[type=checkbox]{accent-color:var(--sun2);width:18px;height:18px}
label.f{display:grid;gap:.35rem;font-size:.84rem;color:var(--ink2);font-weight:500}
.grid{display:grid;gap:1rem}.g2{grid-template-columns:repeat(2,minmax(0,1fr))}.g3{grid-template-columns:repeat(3,minmax(0,1fr))}.g4{grid-template-columns:repeat(4,minmax(0,1fr))}
.card{background:linear-gradient(180deg,var(--card),var(--card2));border:1px solid var(--line);border-radius:20px;padding:1.25rem 1.35rem;box-shadow:var(--shadow)}
.card h2{font-size:1.15rem;margin-bottom:.8rem}.card h3{font-size:1rem;margin-bottom:.4rem}
details.card>summary{cursor:pointer;font-weight:600;list-style:none;display:flex;align-items:center;gap:.6rem}details.card>summary::-webkit-details-marker{display:none}
details.card>summary:before{content:"+";display:grid;place-items:center;width:24px;height:24px;border-radius:8px;background:var(--accBg);color:var(--sunText);font-weight:700}
details.card[open]>summary:before{content:"–"}
.muted{color:var(--ink3)}.small{font-size:.85rem}
.chip{display:inline-block;font-size:.72rem;font-weight:700;padding:.12rem .6rem;border-radius:99px;background:var(--inset);color:var(--ink2);max-width:100%;white-space:normal;line-height:1.3}
.chip.ok{background:var(--okBg);color:var(--okText)}.chip.warn{background:var(--warnBg);color:var(--warnText)}.chip.bad{background:var(--badBg);color:var(--badText)}.chip.blue{background:var(--blueBg);color:var(--blue)}
.notice{padding:.8rem 1rem;border-radius:14px;font-size:.9rem;background:var(--warnBg);border:1px solid rgba(255,178,30,.4);color:var(--ink)}
.notice.err{background:var(--badBg);border-color:rgba(207,45,45,.4);color:var(--badText)}.notice.ok{background:var(--okBg);border-color:rgba(10,138,99,.4);color:var(--okText)}
.toast{position:fixed;left:50%;top:14px;transform:translate(-50%,-30px);opacity:0;z-index:50;animation:toast 5s var(--ease) .1s forwards;max-width:92vw}
.toast .notice{background:var(--card);box-shadow:var(--shadow)}.toast .notice.ok{border-color:var(--ok)}.toast .notice.err{border-color:var(--bad)}
@keyframes toast{8%,88%{opacity:1;transform:translate(-50%,0)}100%{opacity:0;transform:translate(-50%,-30px)}}
table{width:100%;border-collapse:collapse}th{font-size:.78rem;color:var(--ink3);text-align:left;padding:.5rem .7rem;border-bottom:1px solid var(--line);font-weight:600}
td{padding:.7rem;border-bottom:1px solid var(--line);vertical-align:top}tr:last-child td{border-bottom:0}tbody tr:hover td{background:var(--hover)}
.scroll{overflow-x:auto;max-width:100%}.scroll table{min-width:480px}.grid>*{min-width:0}
hr{border:0;border-top:1px solid var(--line)}
/* brand mark */
.sun{width:34px;height:34px;border-radius:10px;flex:none;display:inline-block;background:url("data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22%3E%3Crect width=%2240%22 height=%2240%22 rx=%2210%22 fill=%22%230a1330%22/%3E%3Ccircle cx=%2220%22 cy=%2215%22 r=%229%22 fill=%22%23ffb000%22 opacity=%22.25%22/%3E%3Ccircle cx=%2220%22 cy=%2215%22 r=%226%22 fill=%22%23ffb000%22/%3E%3Cpath d=%22M5 27h30l-4 9H9z%22 fill=%22%231f46ff%22/%3E%3Cpath d=%22M15 27l-1.5 9M25 27l1.5 9M7.5 31.5h25%22 stroke=%22%230a1330%22 stroke-width=%221.3%22/%3E%3C/svg%3E") center/100% no-repeat;box-shadow:0 8px 22px -12px rgba(10,19,48,.6)}
/* shell */
.shell{display:grid;grid-template-columns:248px minmax(0,1fr);min-height:100vh}
.side{position:sticky;top:0;height:100vh;padding:1.2rem .9rem;border-right:1px solid var(--line);background:var(--sidebg);backdrop-filter:blur(14px);display:flex;flex-direction:column;gap:.9rem;overflow-y:auto}
.brand{display:flex;align-items:center;gap:.65rem;font-family:'Geist',system-ui,sans-serif;font-weight:700;font-size:1.15rem;padding:.2rem .5rem}
.nav{display:grid;gap:.15rem}
.navgrp{font-size:.78rem;color:var(--ink3);padding:.9rem .75rem .3rem;font-weight:600}
.nav a{display:flex;align-items:center;gap:.7rem;padding:.58rem .75rem;border-radius:12px;color:var(--ink2);position:relative;transition:background .2s,color .2s,transform .25s var(--ease)}
.nav a:hover{background:var(--hover);color:var(--ink);transform:translateX(3px)}
.nav a.on{background:linear-gradient(90deg,var(--accBg),transparent);color:var(--sunText);font-weight:600}
.nav a.on:before{content:"";position:absolute;left:-.9rem;top:20%;bottom:20%;width:3px;border-radius:3px;background:var(--sun)}
.nav svg{width:18px;height:18px;flex:none}
.nav .pill{margin-left:auto;background:var(--sun);color:var(--onsun);border-radius:99px;font-size:.72rem;font-weight:700;padding:.04rem .48rem}
.side .foot{margin-top:auto;display:grid;gap:.7rem}
.who{display:flex;align-items:center;gap:.65rem;padding:.6rem .65rem;border-radius:14px;background:var(--inset);border:1px solid var(--line)}
.av{width:34px;height:34px;border-radius:50%;flex:none;display:grid;place-items:center;font:700 .9rem/1 'Geist',system-ui,sans-serif;background:var(--accBg);color:var(--sunText)}
.who .av{display:grid;font-size:.9rem;color:var(--sunText);width:34px;height:34px;flex:none}.who b{display:block;font-size:.88rem;line-height:1.2}.who span{display:block;font-size:.78rem;color:var(--ink3)}
.who a{margin-left:auto;font-size:.8rem;color:var(--ink3)}.who a:hover{color:var(--bad)}
.themebar{display:flex;gap:.15rem;padding:.2rem;border-radius:12px;background:var(--inset);border:1px solid var(--line)}
.themebar button{flex:1;border:0;background:transparent;border-radius:9px;padding:.32rem .2rem;font-size:.78rem;cursor:pointer;color:var(--ink3);display:flex;align-items:center;justify-content:center;gap:.3rem}
.themebar button[aria-pressed=true]{background:var(--card);color:var(--sunText);font-weight:600;box-shadow:0 1px 0 var(--line)}
.themebar svg{width:14px;height:14px}
.main{padding:1.7rem clamp(1rem,3vw,2.4rem) 5.5rem;min-width:0;max-width:1240px;width:100%}
.top{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:.8rem;margin-bottom:1.3rem}
.top h1{font-size:clamp(1.6rem,1.2rem + 1.4vw,2.2rem)}
.top p{color:var(--ink3);font-size:.95rem;margin-top:.25rem}
.conn{display:inline-flex;align-items:center;gap:.5rem;padding:.35rem .8rem;border-radius:99px;border:1px solid var(--line);background:var(--card);font-size:.82rem;color:var(--ink2);text-decoration:none}
.conn i{width:8px;height:8px;border-radius:50%;background:var(--line2)}.conn.on i{background:var(--ok);box-shadow:0 0 0 4px var(--okBg)}.conn.wait i{background:var(--warn);box-shadow:0 0 0 4px var(--warnBg)}
.tabs{display:none}
@media(max-width:860px){
 .shell{grid-template-columns:1fr}.side{display:none}
 .main{padding-top:1.1rem}
 .tabs{display:grid;grid-template-columns:repeat(5,1fr);position:fixed;left:.6rem;right:.6rem;bottom:calc(.6rem + env(safe-area-inset-bottom));z-index:20;background:var(--sidebg);backdrop-filter:blur(16px);border:1px solid var(--line);border-radius:22px;padding:.3rem;box-shadow:var(--shadow)}
 .tabs a{display:grid;justify-items:center;gap:.1rem;padding:.4rem 0;font-size:.7rem;color:var(--ink3);border-radius:16px}
 .tabs a.on{color:var(--sunText);font-weight:700;background:var(--accBg)}
 .g2,.g3,.g4{grid-template-columns:1fr}.g4.keep,.g2.keep{grid-template-columns:repeat(2,minmax(0,1fr))}
}
/* kpi strip */
.kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--line);border-radius:20px;overflow:hidden;background:var(--card);box-shadow:var(--shadow);margin-bottom:1rem}
.kpis>div{padding:1rem 1.2rem;border-right:1px solid var(--line)}.kpis>div:last-child{border-right:0}
.kpi{display:grid;gap:.15rem}.kpi b{font:700 2rem/1 'Geist',system-ui,sans-serif}.kpi span{font-size:.82rem;color:var(--ink3)}
.kpis .hot b{color:var(--sunText)}
@media(max-width:700px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.kpis>div:nth-child(2){border-right:0}.kpis>div:nth-child(-n+2){border-bottom:1px solid var(--line)}}
/* board */
.board{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(250px,1fr);gap:.9rem;overflow-x:auto;padding-bottom:.8rem;scroll-snap-type:x proximity}
.col{background:var(--inset);border:1px solid var(--line);border-radius:20px;padding:.8rem;min-height:160px;scroll-snap-align:start}
.col h3{font-size:.88rem;display:flex;align-items:center;gap:.5rem;margin:.1rem .2rem .7rem;color:var(--ink2)}
.col h3:before{content:"";width:9px;height:9px;border-radius:50%;background:var(--sc,var(--line2))}
.col h3 .chip{margin-left:auto}
.col:nth-child(1){--sc:#5aa8ff}.col:nth-child(2){--sc:#a78bfa}.col:nth-child(3){--sc:#ffb21e}.col:nth-child(4){--sc:#ff8a1e}.col:nth-child(5){--sc:#35d6a0}.col:nth-child(6){--sc:#8394b3}
.ecard{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:.75rem .8rem;margin-bottom:.55rem;display:grid;gap:.5rem;transition:transform .25s var(--ease),box-shadow .25s,border-color .2s;position:relative}
.ecard:hover{transform:translateY(-2px);box-shadow:var(--shadow);border-color:var(--line2)}
.ecard.needs{border-color:rgba(255,178,30,.6)}.ecard.needs:before{content:"";position:absolute;left:0;top:14px;bottom:14px;width:3px;border-radius:3px;background:var(--warn)}
.eh{display:flex;gap:.6rem;align-items:center;min-width:0}.eh>div{display:grid;min-width:0}.eh .av{width:32px;height:32px;font-size:.82rem}
.ecard a.t{font-weight:600;text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ecard a.t:hover{color:var(--sunText)}
.ecard .chip{justify-self:start}.ecard .btn.sm{justify-self:start;min-height:30px;font-size:.8rem}
.thread{display:grid;gap:.55rem}
.msg{max-width:88%;padding:.6rem .8rem;border-radius:16px;font-size:.92rem;white-space:pre-wrap;overflow-wrap:anywhere}
.msg.cust{background:var(--inset);border:1px solid var(--line);justify-self:start;border-top-left-radius:6px}
.msg.team{background:var(--okBg);justify-self:end;border-top-right-radius:6px}
.msg.draft{background:var(--warnBg);border:1px dashed rgba(255,178,30,.7);justify-self:end;border-top-right-radius:6px}
.msg small{display:block;color:var(--ink3);font-size:.72rem;margin-top:.2rem}
.rowbtns{display:flex;flex-wrap:wrap;gap:.45rem}
.formrow{display:flex;flex-wrap:wrap;gap:.7rem;align-items:flex-end}.formrow>*{flex:1 1 150px}
.empty{padding:1.8rem;text-align:center;color:var(--ink3)}
.wa-bub{white-space:pre-wrap;font:inherit;background:var(--okBg);border:1px solid rgba(10,138,99,.25);padding:.9rem 1rem;border-radius:16px;border-top-left-radius:6px;line-height:1.6}
.rowlink{display:flex;align-items:center;gap:.9rem;text-decoration:none;padding:.95rem 1.1rem}.rowlink svg{color:var(--sunText)}.rowlink:after{content:"›";margin-left:auto;color:var(--ink3);font-size:1.3rem}
/* today blocks (older panels still used by a few screens) */
.blk{margin-bottom:1.5rem}.blk>h2{font-size:1.2rem;margin-bottom:.7rem}
.items{display:grid;gap:.7rem}
.item{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:1rem 1.1rem;display:grid;gap:.5rem;transition:opacity .4s,transform .4s var(--ease),border-color .3s}
.item.fin{border-color:rgba(10,138,99,.4);background:var(--okBg)}
.ih{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}.ih .muted{margin-left:auto}
.tag{font-size:.72rem;font-weight:700;padding:.14rem .6rem;border-radius:99px;background:var(--inset);color:var(--ink2)}
.t-reply{background:var(--blueBg);color:var(--blue)}.t-quotation{background:var(--warnBg);color:var(--warnText)}.t-takeover{background:var(--badBg);color:var(--badText)}.t-file{background:var(--okBg);color:var(--okText)}
.it{color:var(--ink2);overflow-wrap:anywhere}.ia{margin-top:.2rem}.inl{display:inline}
.feed{list-style:none;display:grid;padding:0}
.feed li{display:grid;grid-template-columns:34px 1fr auto;gap:.7rem;align-items:center;padding:.65rem 0;border-bottom:1px solid var(--line)}.feed li:last-child{border-bottom:0}
.fi{width:30px;height:30px;border-radius:10px;background:var(--inset);display:grid;place-items:center;color:var(--ink2)}.fi svg{width:16px;height:16px}
.setup{list-style:none;display:grid;gap:.4rem;padding:0}.setup li{display:grid;grid-template-columns:28px 1fr auto;gap:.7rem;align-items:center;padding:.4rem 0}
.setup .dot{width:24px;height:24px;border-radius:50%;box-shadow:inset 0 0 0 2px var(--line2);display:grid;place-items:center;font-size:.8rem;font-weight:700}.setup .ok .dot{background:var(--ok);color:#fff;box-shadow:none}
@media(max-width:560px){.feed li{grid-template-columns:34px 1fr}.feed li .small{grid-column:2}.ih .muted{margin-left:0;width:100%}}
/* assistant */
.as{max-width:780px;margin:0 auto;display:grid;min-height:calc(100vh - 3.4rem);grid-template-rows:auto 1fr auto}
.as-top{display:flex;align-items:center;gap:.9rem;padding:.2rem .2rem 1rem;}
.as-av{width:48px;height:48px;border-radius:50%;background:radial-gradient(circle,var(--onsun) 0 22%,transparent 24%),linear-gradient(135deg,var(--sun),var(--sun2));position:relative;flex:none;box-shadow:0 10px 28px -10px var(--sun2)}
.as-av i{display:none}
.as-av:after{content:"";position:absolute;inset:-5px;border-radius:50%;border:2px solid rgba(47,91,255,.4);animation:ring 2.6s ease-out infinite}
@keyframes ring{0%{transform:scale(.9);opacity:.9}100%{transform:scale(1.4);opacity:0}}
.as-top strong{display:block;font:700 1.25rem/1.2 'Geist',system-ui,sans-serif}
.as-st{font-size:.84rem;color:var(--ink3)}.as-st:before{content:"";display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:.45rem;background:var(--line2)}.as-st.on:before{background:var(--ok);box-shadow:0 0 0 4px var(--okBg)}
.as-thread{--avs:34px;display:grid;gap:.7rem;align-content:start;padding-bottom:1.2rem}
.bub{max-width:94%;padding:.9rem 1.05rem;border-radius:20px;display:grid;gap:.55rem;animation:pop .5s var(--ease) both;overflow-wrap:anywhere}
@keyframes pop{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
.bub.ai{background:linear-gradient(180deg,var(--card),var(--card2));border:1px solid var(--line);border-top-left-radius:6px;justify-self:start;margin-left:calc(var(--avs) + .65rem);position:relative;box-shadow:var(--shadow)}
.bub.ai:before{content:"";position:absolute;left:calc(-1*(var(--avs) + .65rem));top:0;width:var(--avs);height:var(--avs);border-radius:50%;background:radial-gradient(circle,var(--onsun) 0 22%,transparent 24%),linear-gradient(135deg,var(--sun),var(--sun2))}
.bub.ai+.bub.ai:before{display:none}
.bub.me{background:var(--ink);color:var(--bg);border-top-right-radius:6px;justify-self:end}
.bub p{line-height:1.55}.bub blockquote{background:var(--inset);border-left:3px solid var(--sun);border-radius:12px;padding:.7rem .9rem;color:var(--ink2);font-size:.93rem}
.bub.item.fin{background:var(--okBg);border-color:rgba(10,138,99,.4)}
.bub .tag{justify-self:start}
.bub .feed{border:0;padding:0;background:none}
.typing{display:flex;align-items:center;gap:.6rem;color:var(--ink3);font-size:.9rem;padding:.5rem .2rem .5rem calc(var(--avs,34px) + .65rem)}
.dots{display:inline-flex;gap:3px}.dots i{width:6px;height:6px;border-radius:50%;background:var(--ink3);animation:blink 1.2s infinite}.dots i:nth-child(2){animation-delay:.2s}.dots i:nth-child(3){animation-delay:.4s}
@keyframes blink{0%,60%,100%{opacity:.25}30%{opacity:1}}
.as-comp{position:sticky;bottom:0;background:linear-gradient(transparent,var(--bg) 30%);padding:1.4rem 0 .5rem;display:grid;gap:.6rem;z-index:6}
.chips{display:flex;gap:.45rem;overflow-x:auto;padding-bottom:.2rem;scrollbar-width:none}.chips::-webkit-scrollbar{display:none}
.chipb{flex:none;border:1px solid var(--line);background:var(--card);border-radius:99px;padding:.42rem .9rem;font-size:.86rem;cursor:pointer;text-decoration:none;color:var(--ink);white-space:nowrap;transition:transform .25s var(--ease),border-color .2s,color .2s}
.chipb:hover{transform:translateY(-2px);border-color:var(--sun);color:var(--sunText)}
.as-in{display:flex;gap:.5rem;padding:.35rem;border-radius:99px;background:var(--card);border:1px solid var(--line);box-shadow:var(--shadow)}
.as-in input{flex:1;border:0;background:transparent;border-radius:99px;padding:.6rem 1rem;min-height:44px}.as-in input:focus{box-shadow:none;background:transparent}.as-in .btn{border-radius:99px;padding-inline:1.4rem}
body.demo .main{padding-bottom:1rem}
.dm-bar{display:flex;flex-wrap:wrap;align-items:center;gap:.8rem;padding:.8rem clamp(1rem,3vw,2rem);border-bottom:1px solid var(--line);background:var(--sidebg);backdrop-filter:blur(14px)}
.dm-cta{margin-left:auto;display:flex;gap:.5rem}
@media(max-width:860px){.as{min-height:calc(100vh - 7rem)}.as-comp{bottom:76px}body.demo .as-comp{bottom:0}.bub{max-width:100%}.dm-cta{margin-left:0;width:100%}}
/* login */
.gate{min-height:100vh;display:grid;place-items:center;padding:1.2rem}
.gate-theme{position:fixed;top:14px;right:14px;z-index:5;width:210px}
.gate .box{width:min(430px,100%);background:linear-gradient(180deg,var(--card),var(--card2));border:1px solid var(--line);border-radius:24px;padding:2rem 1.8rem;box-shadow:var(--shadow);position:relative;overflow:hidden;animation:rise .8s var(--ease) both}
.gate .box:before{content:"";position:absolute;inset:-1px;border-radius:24px;padding:1px;background:conic-gradient(from var(--a,0deg),transparent 0 70%,rgba(47,91,255,.8) 85%,transparent);-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:spin 6s linear infinite;pointer-events:none}
@property --a{syntax:'<angle>';initial-value:0deg;inherits:false}
@keyframes spin{to{--a:360deg}}
@keyframes rise{from{opacity:0;transform:translateY(22px) scale(.98)}to{opacity:1;transform:none}}
.gate .sun{width:46px;height:46px;border-radius:14px;margin-bottom:.4rem}
.gate h1{font-size:1.75rem;margin:.9rem 0 .3rem}.gate form{display:grid;gap:.9rem;margin-top:1.1rem}
.gate .help{display:flex;flex-wrap:wrap;gap:.9rem;margin-top:1.2rem;font-size:.85rem}.gate .help a{color:var(--ink2)}.gate .help a:hover{color:var(--sunText)}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.toast{opacity:1;transform:translate(-50%,0)}}
.subtabs{display:flex;gap:.4rem;overflow-x:auto;margin:-.4rem 0 1.2rem;padding-bottom:.2rem;scrollbar-width:none}.subtabs::-webkit-scrollbar{display:none}
.subtabs a{flex:none;padding:.4rem .9rem;border-radius:99px;border:1px solid var(--line);background:var(--card);font-size:.88rem;color:var(--ink2);text-decoration:none;transition:border-color .2s,color .2s,transform .25s var(--ease)}
.subtabs a:hover{border-color:var(--sun);color:var(--sunText);transform:translateY(-1px)}
.subtabs a.on{background:var(--accBg);border-color:rgba(47,91,255,.4);color:var(--sunText);font-weight:600}
.helper{display:flex;gap:.7rem;align-items:flex-start;padding:.8rem 1rem;border-radius:16px;background:var(--inset);border:1px solid var(--line);color:var(--ink2);font-size:.9rem;margin-bottom:1rem}
.helper svg{width:18px;height:18px;flex:none;color:var(--sunText);margin-top:.15rem}
.clist{display:grid;border:1px solid var(--line);border-radius:20px;overflow:hidden;background:var(--card);box-shadow:var(--shadow)}
.crow{display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:.9rem;align-items:center;padding:.85rem 1.1rem;border-bottom:1px solid var(--line);text-decoration:none;position:relative;transition:background .2s}
.crow:last-child{border-bottom:0}.crow:hover{background:var(--hover)}
.crow.needs:before{content:"";position:absolute;left:0;top:14px;bottom:14px;width:3px;border-radius:3px;background:var(--warn)}
.crow .av{width:42px;height:42px;font-size:1rem}
.crow b{display:block;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.crow .muted{font-size:.85rem;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.crow .end{display:grid;justify-items:end;gap:.25rem}
.fchips{display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem}
.fchips a{padding:.38rem .85rem;border-radius:99px;border:1px solid var(--line);background:var(--card);font-size:.86rem;text-decoration:none;color:var(--ink2)}
.fchips a.on{background:var(--ink);color:var(--bg);border-color:var(--ink)}.fchips a span{opacity:.65;margin-left:.3rem}
.facts{display:grid;grid-template-columns:auto 1fr;gap:.55rem 1rem;font-size:.92rem}.facts dt{color:var(--ink3)}.facts dd{margin:0;font-weight:500;overflow-wrap:anywhere}
.chead{display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.1rem}.chead .av{width:56px;height:56px;font-size:1.3rem}.chead h2{font-size:1.5rem;margin:0}
@media(max-width:560px){.crow{grid-template-columns:38px minmax(0,1fr);}.crow .end{grid-column:2;justify-items:start;display:flex;gap:.4rem;flex-wrap:wrap}}
.mbar{display:none}
@media(max-width:860px){.mbar{display:flex;align-items:center;gap:.6rem;margin-bottom:.9rem}.mbar .brand{padding:0}.mbar .chip{margin-left:auto}}
/* ===== Website look (Dec 2026): navy sky, the sun, the blue accent, the same motion ===== */
:root{--navy:#0b1530;--navy2:#13204a;--bg:#f6f8fc;--line:#e1e7f2;--shadow:0 24px 48px -34px rgba(11,21,48,.45);--sky:radial-gradient(520px 260px at 88% 125%,rgba(255,200,110,.26),transparent 60%),radial-gradient(620px 320px at 100% -10%,rgba(61,107,255,.5),transparent 65%),linear-gradient(135deg,#101d44,#0b1530 60%)}
html[data-theme=dark]{--bg:#060a16;--line:#1c2947;--shadow:0 30px 60px -32px #000}
body{background:var(--bg);background-image:radial-gradient(1100px 520px at 100% -12%,rgba(61,107,255,.10),transparent 60%);background-attachment:fixed}
::selection{background:#cdd9ff;color:#0f1a2e}
/* sidebar: always the night sky */
.side{background:radial-gradient(240px 200px at 50% 106%,rgba(255,200,110,.24),transparent 70%),radial-gradient(380px 300px at 0% 0%,rgba(61,107,255,.3),transparent 70%),linear-gradient(180deg,#0f1b40,#0a1229);border-right:0;color:#dfe6ff;backdrop-filter:none;-webkit-backdrop-filter:none}
.side:before{content:"";position:absolute;inset:0;pointer-events:none;opacity:.55;background-image:radial-gradient(1.2px 1.2px at 22% 18%,#fff,transparent),radial-gradient(1px 1px at 72% 9%,#fff,transparent),radial-gradient(1.2px 1.2px at 84% 31%,#fff,transparent),radial-gradient(1px 1px at 14% 44%,#fff,transparent),radial-gradient(1px 1px at 63% 58%,#fff,transparent),radial-gradient(1.2px 1.2px at 35% 71%,#fff,transparent),radial-gradient(1px 1px at 88% 66%,#fff,transparent);animation:twinkle 5s ease-in-out infinite alternate}
@keyframes twinkle{to{opacity:.25}}
.side>*{position:relative}
.side .brand{color:#fff}
.nav a{color:#b4c0e4}
.nav a:hover{background:rgba(255,255,255,.07);color:#fff}
.nav a.on{background:rgba(61,107,255,.26);color:#fff;box-shadow:inset 0 0 0 1px rgba(157,181,255,.25)}
.nav a.on:before{left:auto;right:.85rem;top:50%;bottom:auto;width:7px;height:7px;margin-top:-3.5px;border-radius:50%;background:#ffd978;box-shadow:0 0 0 3px rgba(255,217,120,.18),0 0 12px #ffc04d}
.nav .pill{background:#ffd978;color:#3b2a00}
.nav a.on .pill{margin-right:1.1rem}
.side .themebar{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.1)}
.side .themebar button{color:#a9b6db}
.side .themebar button[aria-pressed=true]{background:rgba(255,255,255,.14);color:#fff;box-shadow:none}
.side .who{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.1)}
.side .who b{color:#fff}.side .who span{color:#9fb0d8}.side .who a{color:#c9d3f0}.side .who a:hover{color:#ff9a9a}
.side .who .av{background:rgba(157,181,255,.2);color:#fff}
/* page header: a small sky with the sun crossing it */
.top{position:relative;overflow:hidden;align-items:flex-start;padding:1.5rem 1.7rem 1.9rem;border-radius:26px;background:var(--sky);color:#fff;box-shadow:0 30px 60px -40px rgba(11,21,48,.85);animation:rise .7s var(--ease) both}
html[data-theme=dark] .top{box-shadow:inset 0 0 0 1px rgba(157,181,255,.14)}
.top>:not(.sky){position:relative;z-index:1}
.top h1{color:#fff;font-size:clamp(1.7rem,1.2rem + 1.6vw,2.45rem);letter-spacing:-.035em}
.top p{color:#b9c5e8;max-width:56ch}
.top .conn{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;backdrop-filter:blur(6px)}
.top .conn:hover{background:rgba(255,255,255,.16)}
.sky{position:absolute;right:-6px;bottom:-4px;width:min(46%,430px);height:auto;pointer-events:none;z-index:0}
/* everything on the page rises in, one after another */
.main>:not(.toast):not(.top):not(.mbar){animation:rise .65s var(--ease) both;animation-delay:.12s}
.grid>*,.items>*,.clist>*{animation:rise .6s var(--ease) both}
.grid>:nth-child(2),.items>:nth-child(2),.clist>:nth-child(2){animation-delay:.07s}.grid>:nth-child(3),.items>:nth-child(3),.clist>:nth-child(3){animation-delay:.14s}.grid>:nth-child(4),.items>:nth-child(4),.clist>:nth-child(4){animation-delay:.21s}.grid>:nth-child(n+5),.items>:nth-child(n+5),.clist>:nth-child(n+5){animation-delay:.28s}
/* cards */
.card{background:var(--card);border-radius:22px;transition:border-color .3s,box-shadow .4s var(--ease),translate .4s var(--ease)}
html[data-theme=dark] .card{background:linear-gradient(180deg,var(--card),var(--card2))}
.card:hover{border-color:var(--line2)}
.card h2{font-size:1.18rem;letter-spacing:-.025em}
/* buttons: pill shaped, a light rises on hover like a small sunrise */
.btn{position:relative;isolation:isolate;overflow:hidden;border-radius:99px;padding:.62rem 1.25rem;min-height:42px;transition:translate .35s var(--ease),scale .2s var(--ease),box-shadow .35s var(--ease),filter .2s}
.btn:before{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(120% 140% at 50% 130%,rgba(255,255,255,.35),transparent 62%);opacity:0;translate:0 35%;transition:opacity .5s var(--ease),translate .6s var(--ease)}
.btn:hover{transform:none;translate:0 -2px;filter:none}.btn:hover:before{opacity:1;translate:0 0}
.btn:active{transform:none;translate:0 0;scale:.97}
.btn.sm{border-radius:99px;padding:.36rem .85rem}
.btn.ghost:before{background:radial-gradient(120% 140% at 50% 130%,rgba(47,91,255,.16),transparent 62%)}
/* fields */
input[type=text],input[type=password],input[type=email],input[type=search],input[type=number],input[type=date],input[type=tel],select,textarea{border-radius:13px;min-height:46px}
/* tabs inside a section */
.subtabs a.on{background:var(--navy);border-color:var(--navy);color:#fff}
html[data-theme=dark] .subtabs a.on{background:#2f5bff;border-color:#2f5bff}
.fchips a.on{background:var(--navy);border-color:var(--navy);color:#fff}
/* the assistant on Your day gets the same sky header */
.as-top{position:relative;overflow:hidden;padding:1.2rem 1.4rem;border-radius:24px;background:var(--sky);color:#fff;margin-bottom:1rem;box-shadow:0 30px 60px -40px rgba(11,21,48,.85);animation:rise .7s var(--ease) both}
.as-top>:not(.sky){position:relative;z-index:1}
.as-top .as-st{color:#b9c5e8}.as-top .conn{background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff}
.as-top .sky{width:min(52%,380px);opacity:.85}
/* phone */
.mbar{background:var(--sky);color:#fff;padding:.55rem .7rem;border-radius:18px;box-shadow:0 20px 40px -30px rgba(11,21,48,.8)}
.mbar .brand{color:#fff}.mbar .chip{background:rgba(255,255,255,.12);color:#fff}
@media(max-width:860px){
 .tabs{background:rgba(11,21,48,.94);border-color:rgba(255,255,255,.1);box-shadow:0 20px 40px -18px rgba(0,0,0,.6)}
 .tabs a{color:#9fb0d8;transition:color .2s,background .25s}.tabs a.on{color:#fff;background:rgba(61,107,255,.32)}
 .top{padding:1.2rem 1.2rem 1.4rem;border-radius:22px}.sky{width:min(62%,300px);opacity:.6}
}
/* ===== Log in ===== */
.gate2{min-height:100vh;display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);background:var(--bg)}
.g-sky{position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:space-between;gap:2rem;padding:clamp(1.4rem,3vw,2.8rem);background:radial-gradient(600px 380px at 30% 108%,rgba(255,190,100,.3),transparent 62%),radial-gradient(700px 420px at 100% 0%,rgba(61,107,255,.42),transparent 65%),linear-gradient(160deg,#122152,#0b1530 55%,#080f24);color:#fff}
.g-sky .brand{color:#fff;position:relative;z-index:1}
.g-scene{position:absolute;inset:auto 0 0 0;width:100%;height:auto;pointer-events:none}
.g-copy{position:relative;z-index:1;max-width:30rem}
.g-copy h2{font-size:clamp(1.9rem,1.2rem + 2.4vw,3rem);line-height:1.02;letter-spacing:-.04em;margin-bottom:1.2rem}
.g-copy ul{list-style:none;display:grid;gap:.7rem;padding:0}
.g-copy li{display:flex;gap:.7rem;align-items:center;color:#c9d3f0;animation:rise .7s var(--ease) both}
.g-copy li:nth-child(2){animation-delay:.12s}.g-copy li:nth-child(3){animation-delay:.24s}
.g-copy li i{width:26px;height:26px;flex:none;border-radius:50%;display:grid;place-items:center;background:rgba(61,107,255,.35);box-shadow:inset 0 0 0 1px rgba(157,181,255,.4)}
.g-copy li i:after{content:"";width:9px;height:5px;border:2px solid #fff;border-top:0;border-right:0;transform:rotate(-45deg) translate(1px,-1px)}
.g-spacer{flex:1}
.g-form{display:grid;place-items:center;padding:clamp(1.2rem,3vw,3rem);position:relative}
.g-form .box{width:min(430px,100%);background:var(--card);border:1px solid var(--line);border-radius:26px;padding:2.1rem 1.9rem;box-shadow:0 40px 80px -50px rgba(11,21,48,.6);position:relative;overflow:hidden;animation:rise .8s var(--ease) both}
.g-form .box:before{content:"";position:absolute;inset:-1px;border-radius:26px;padding:1.5px;background:conic-gradient(from var(--a,0deg),transparent 0 70%,rgba(47,91,255,.85) 85%,transparent);-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:spin 6s linear infinite;pointer-events:none}
.g-form h1{font-size:2rem;letter-spacing:-.035em;margin-bottom:.3rem}
.g-form form{display:grid;gap:1rem;margin-top:1.3rem}
.g-form .btn{min-height:50px;font-size:1rem}
.g-form .help{display:flex;flex-wrap:wrap;gap:.5rem 1rem;margin-top:1.3rem;font-size:.86rem}.g-form .help a{color:var(--ink2);text-underline-offset:.2em}.g-form .help a:hover{color:var(--sunText)}
.pw{position:relative}.pw input{padding-right:4.6rem}
.pw button{position:absolute;right:.45rem;top:50%;transform:translateY(-50%);border:0;background:var(--accBg);color:var(--sunText);border-radius:99px;padding:.3rem .7rem;font-size:.8rem;font-weight:600;cursor:pointer}
@media(max-width:900px){.gate2{grid-template-columns:1fr}.g-sky{min-height:260px;gap:1.2rem;padding-bottom:7rem}.g-copy ul{display:none}.g-copy h2{margin:0;font-size:1.8rem}.g-form{padding-top:0;margin-top:-4.5rem;z-index:2}.gate-theme{width:auto}.gate-theme .themebar span{display:none}.gate-theme .themebar button{padding:.35rem .55rem}}
@media(prefers-reduced-motion:reduce){.sky animate,.sky animateMotion,.g-scene animate,.g-scene animateMotion{display:none}}
CSS;
}

function ap_theme_js(): string {
    return "(function(){var d=document.documentElement,m=matchMedia('(prefers-color-scheme: dark)');function pick(){var c='auto';try{c=localStorage.getItem('sr_theme')||'auto'}catch(e){}return c}function apply(){var c=pick();d.dataset.pref=c;d.dataset.theme=c==='auto'?(m.matches?'dark':'light'):c}apply();m.addEventListener&&m.addEventListener('change',apply);window.srTheme=function(c){try{localStorage.setItem('sr_theme',c)}catch(e){}apply();document.querySelectorAll('[data-theme-set]').forEach(function(b){b.setAttribute('aria-pressed',String(b.dataset.themeSet===c))})}})();";
}
function ap_themebar(): string {
    $i = [
        'auto' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
        'light' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M18.4 5.6L17 7M7 17l-1.4 1.4"/></svg>',
        'dark' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg>',
    ];
    $o = '<div class="themebar" role="group" aria-label="Theme">';
    foreach (['auto' => 'Auto', 'light' => 'Light', 'dark' => 'Dark'] as $k => $l) $o .= '<button type="button" data-theme-set="' . $k . '" aria-pressed="false" onclick="srTheme(\'' . $k . '\')" title="' . $l . ' theme">' . $i[$k] . '<span>' . $l . '</span></button>';
    return $o . '</div><script>srTheme(document.documentElement.dataset.pref||"auto")</script>';
}

function ap_sky(): string {
    static $n = 0; $n++; $id = 'skyarc' . $n;
    return '<svg class="sky" viewBox="0 0 420 170" aria-hidden="true"><defs><radialGradient id="' . $id . 'g"><stop offset="0" stop-color="#ffd978" stop-opacity=".6"/><stop offset="1" stop-color="#ffd978" stop-opacity="0"/></radialGradient><radialGradient id="' . $id . 'c" cx=".4" cy=".4"><stop offset="0" stop-color="#fffaf0"/><stop offset=".6" stop-color="#ffd978"/><stop offset="1" stop-color="#ffb648"/></radialGradient></defs>'
        . '<path id="' . $id . '" d="M20 165 C 110 10, 310 10, 400 165" fill="none" stroke="rgba(157,181,255,.38)" stroke-width="1.4" stroke-dasharray="3 8"><animate attributeName="stroke-dashoffset" from="0" to="-220" dur="14s" repeatCount="indefinite"/></path>'
        . '<g><circle r="30" fill="url(#' . $id . 'g)"/><circle r="11" fill="url(#' . $id . 'c)"/><animateMotion dur="30s" repeatCount="indefinite" keyPoints="0.12;0.88;0.12" keyTimes="0;0.5;1" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1"><mpath href="#' . $id . '"/></animateMotion></g>'
        . '<path d="M0 168 H60 l14 -11 14 11 H150 V157 h36 v11 H260 l17 -12 17 12 H360 V160 h30 v8 H420" fill="none" stroke="rgba(157,181,255,.4)" stroke-width="1.4"/>'
        . '<g fill="rgba(110,150,255,.55)"><path d="M64 160l10-7 3 2-10 7z"/><path d="M265 160l12-8 3 2-12 8z"/></g></svg>';
}

function ap_head(string $title): string {
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0b1530"><title>' . h($title) . ' · SolarRequests</title><link rel="icon" href="/favicon.svg"><script>' . ap_theme_js() . '</script><style>' . ap_css() . '</style></head>';
}

function ap_login_page(?string $err = null, string $email = ''): void {
    echo ap_head('Log in') . '<body><div class="gate-theme">' . ap_themebar() . '</div><main class="gate2">'
        . '<section class="g-sky"><a class="brand" href="/"><span class="sun" aria-hidden="true"></span>SolarRequests</a>'
        . '<div class="g-copy"><h2>Your office, ready for the day.</h2><ul><li><i aria-hidden="true"></i>Bill photos become customer records.</li><li><i aria-hidden="true"></i>Quotations wait for your OK.</li><li><i aria-hidden="true"></i>Your follow-up list is ready each morning.</li></ul></div>'
        . '<div class="g-spacer"></div>' . ap_login_scene() . '</section>'
        . '<section class="g-form"><div class="box"><h1>Log in</h1><p class="muted">The SolarRequests app for your company.</p>';
    if ($err) echo '<div class="notice err" role="alert" style="margin-top:1rem">' . h($err) . '</div>';
    echo '<form method="post" action="/app" autocomplete="on"><input type="hidden" name="a" value="login">'
        . '<label class="f">Email<input type="email" name="email" value="' . h($email) . '" required autocomplete="username" autofocus></label>'
        . '<label class="f">Password<span class="pw"><input type="password" name="password" id="ap-pw" required autocomplete="current-password"><button type="button" aria-controls="ap-pw" aria-pressed="false" onclick="var i=document.getElementById(\'ap-pw\'),s=i.type===\'password\';i.type=s?\'text\':\'password\';this.textContent=s?\'Hide\':\'Show\';this.setAttribute(\'aria-pressed\',String(s))">Show</button></span></label>'
        . '<button class="btn" type="submit">Log in</button></form>'
        . '<div class="help"><a href="/contact">Get a free setup call</a><a href="https://wa.me/923152552692?text=' . rawurlencode('Hi SolarRequests, I need help with my login.') . '" rel="noopener">Login help on WhatsApp</a><a href="/">Back to the website</a></div>'
        . '<p class="muted small" style="margin-top:1rem">Logins are created by us during setup. We never ask for your password on WhatsApp.</p></div></section></main></body></html>';
}

function ap_login_scene(): string {
    $panels = '';
    foreach ([[70, 300], [190, 290], [330, 305], [450, 292]] as [$x, $y]) {
        for ($i = 0; $i < 3; $i++) $panels .= '<path d="M' . ($x + $i * 16) . ' ' . ($y - 4) . 'l14 -9 6 3 -14 9z" fill="rgba(90,130,255,' . (0.55 + $i * 0.12) . ')"/>';
    }
    $stars = '';
    foreach ([[60, 60], [140, 30], [250, 80], [390, 40], [520, 70], [560, 20], [330, 18], [460, 120], [90, 140]] as $k => [$x, $y]) $stars .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . ($k % 3 ? 1 : 1.5) . '" fill="#fff"><animate attributeName="opacity" values="1;.25;1" dur="' . (3 + $k % 4) . 's" repeatCount="indefinite"/></circle>';
    return '<svg class="g-scene" viewBox="0 0 600 340" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><defs><radialGradient id="lgG"><stop offset="0" stop-color="#ffd978" stop-opacity=".55"/><stop offset="1" stop-color="#ffd978" stop-opacity="0"/></radialGradient><radialGradient id="lgC" cx=".4" cy=".4"><stop offset="0" stop-color="#fffaf0"/><stop offset=".6" stop-color="#ffd978"/><stop offset="1" stop-color="#ffb648"/></radialGradient></defs>'
        . $stars
        . '<path id="lgArc" d="M-10 330 C 120 60, 480 60, 610 330" fill="none" stroke="rgba(157,181,255,.35)" stroke-width="1.5" stroke-dasharray="3 9"><animate attributeName="stroke-dashoffset" from="0" to="-240" dur="14s" repeatCount="indefinite"/></path>'
        . '<g><circle r="56" fill="url(#lgG)"/><circle r="20" fill="url(#lgC)"/><animateMotion dur="28s" repeatCount="indefinite" keyPoints="0.15;0.85;0.15" keyTimes="0;0.5;1" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1"><mpath href="#lgArc"/></animateMotion></g>'
        . '<path d="M0 340 V310 H40 l30 -22 30 22 H160 V292 h60 v18 H300 l35 -26 35 26 H430 V296 h50 v14 H530 l25 -18 25 18 H600 V340z" fill="#070d20"/>'
        . $panels . '</svg>';
}

function ap_shell_paused(array $me): void {
    echo ap_head('Paused') . '<body><main class="gate"><div class="box"><div class="sun" aria-hidden="true"></div><h1>Your account is paused</h1><p class="muted" style="margin:.6rem 0 1.2rem">Nothing is being handled for ' . h($me['company_name']) . ' right now. Message us and we will switch it back on.</p><div class="rowbtns"><a class="btn wa" href="https://wa.me/923152552692">Message us on WhatsApp</a> <a class="btn ghost" href="/app/logout">Log out</a></div></div></main></body></html>';
}

function ap_nav_items(): array {
    return [['today', 'Your day', 'today'], ['enquiries', 'Customers', 'board'], ['tools', 'Workbench', 'wrench'], ['reports', 'Reports', 'report'], ['settings', 'Settings', 'gear']];
}
function ap_family(string $view): string {
    if (in_array($view, ['enquiries', 'enquiry', 'chats', 'quotes', 'quote', 'battery', 'files', 'aftersales'], true)) return 'enquiries';
    return $view === 'more' ? 'today' : $view;
}
function ap_subtabs(string $view): string {
    if ($view === 'tools') return ap_tool_tabs();
    if (ap_family($view) !== 'enquiries') return '';
    $t = [['enquiries', 'Customers', ['enquiries', 'enquiry']], ['chats', 'Conversations', ['chats']], ['quotes', 'Quotes', ['quotes', 'quote']], ['files', 'Net billing files', ['files']], ['aftersales', 'After-sales', ['aftersales']]];
    $o = '<nav class="subtabs" aria-label="Sections">';
    foreach ($t as [$k, $l, $in]) $o .= '<a href="' . ap_url($k) . '"' . (in_array($view, $in, true) ? ' class="on" aria-current="page"' : '') . '>' . h($l) . '</a>';
    return $o . '</nav>';
}

function ap_page(array $me, string $view, array $v, PDO $db, string $csrf): void {
    $cid = (int) $me['company_id'];
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    $needs = (int) ap_val($db, 'SELECT COUNT(*) FROM ap_enquiries WHERE company_id = ? AND needs_you = 1 AND stage NOT IN (\'won\',\'lost\')', [$cid]);
    $ready = ai_connected();
    $ini = strtoupper(mb_substr(trim((string) $me['company_name']) ?: 'S', 0, 1));
    echo ap_head($v['title']) . '<body><div class="shell"><aside class="side"><a class="brand" href="/app/today"><span class="sun" aria-hidden="true"></span>SolarRequests</a><nav class="nav" aria-label="App">';
    $fam = ap_family($view);
    foreach (ap_nav_items() as [$k, $label, $ic]) {
        echo '<a href="' . ap_url($k) . '"' . ($k === $fam ? ' class="on" aria-current="page"' : '') . '>' . ap_icon($ic) . h($label) . ($k === 'enquiries' && $needs ? '<span class="pill">' . $needs . '</span>' : '') . '</a>';
    }
    echo '</nav><div class="foot">' . ap_themebar() . '<div class="who"><span class="av">' . h($ini) . '</span><div><b>' . h($me['company_name']) . '</b><span>' . h($me['name']) . '</span></div><a href="/app/logout">Log out</a></div></div></aside><main class="main" id="main">';
    echo '<div class="mbar"><a class="brand" href="/app/today"><span class="sun" aria-hidden="true"></span>SolarRequests</a><span class="chip">' . h($me['company_name']) . '</span></div>';
    if ($flash) echo '<div class="toast"><div class="notice ' . ($flash[0] === 'ok' ? 'ok' : 'err') . '" role="status">' . h($flash[1]) . '</div></div>';
    if ($me['company_status'] === 'trial' && $me['trial_ends'] && $me['trial_ends'] < sr_today_pk()) {
        echo '<div class="notice" style="margin-bottom:1rem">Your 14-day trial ended on ' . h($me['trial_ends']) . '. Message us on WhatsApp to continue. Your data stays safe.</div>';
    }
    if ($me['must_change']) echo '<div class="notice" style="margin-bottom:1rem">Choose your own password to continue. The one we gave you was temporary.</div>';
    echo '<header class="top">' . ap_sky() . '<div><h1>' . h($v['title']) . '</h1>' . (!empty($v['sub']) ? '<p>' . h($v['sub']) . '</p>' : '') . '</div>'
        . '<a class="conn ' . ($ready ? 'on' : 'wait') . '" href="' . ap_url('settings') . '"><i></i>' . ($ready ? 'Photo reader on' : 'Getting set up') . '</a></header>';
    echo ap_subtabs($view);
    ($v['render'])($db, $me, $csrf);
    echo '</main></div><nav class="tabs" aria-label="App">';
    foreach (ap_nav_items() as [$k, $label, $ic]) {
        echo '<a href="' . ap_url($k) . '"' . ($k === $fam ? ' class="on"' : '') . '>' . ap_icon($ic) . ($k === 'enquiries' ? 'Customers' : h($label)) . '</a>';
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

function ap_tools_list(): array {
    return [
        'solar-setup-checker' => 'Setup checker', 'electricity-bill-checker' => 'Bill checker', 'solar-quotation-maker' => 'Quotation',
        'inverter-error-codes' => 'Inverter errors', 'load-extension-application' => 'Load extension',
    ];
}
function ap_tool_tabs(): string {
    $cur = (string) ($_GET['t'] ?? '');
    $o = '<nav class="subtabs" aria-label="Workbench"><a href="' . ap_url('tools') . '"' . ($cur === '' || !isset(ap_tools_list()[$cur]) ? ' class="on" aria-current="page"' : '') . '>All tools</a>';
    foreach (ap_tools_list() as $slug => $label) $o .= '<a href="' . ap_url('tools') . '?t=' . h($slug) . '"' . ($cur === $slug ? ' class="on" aria-current="page"' : '') . '>' . h($label) . '</a>';
    return $o . '</nav>';
}
