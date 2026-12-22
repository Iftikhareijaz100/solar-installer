<?php
const ADM_LOGO = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="10" fill="#0a1330"/><circle cx="20" cy="15" r="9" fill="#ffb000" opacity=".25"/><circle cx="20" cy="15" r="6" fill="#ffb000"/><path d="M5 27h30l-4 9H9z" fill="#1f46ff"/><path d="M15 27l-1.5 9M25 27l1.5 9M7.5 31.5h25" stroke="#0a1330" stroke-width="1.3"/></svg>';
if (!defined('SR_ADMIN')) { http_response_code(404); exit; }

function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function adm_css(): string {
    return <<<'CSS'
@font-face{font-family:'Geist';src:url('/fonts/geist.woff2') format('woff2');font-weight:100 900;font-display:swap}
@font-face{font-family:'Geist Mono';src:url('/fonts/geist-mono.woff2') format('woff2');font-weight:100 900;font-display:swap}

:root{--bg:#070b14;--bg2:#0c1322;--card:#101a2e;--card2:#142039;--card3:var(--card3);--inset:var(--inset);--line:#1f2d4a;--line2:var(--line2);--ink:#eaf0fb;--ink2:#a6b4cf;--ink3:#7384a3;--sun:#4d74ff;--sun2:#2f5bff;--sunText:#a9bdff;--onsun:#fff;--ok:#35d6a0;--okText:var(--okText);--bad:#ff6b6b;--badText:var(--badText);--blue:#5aa8ff;--vio:#a78bfa;--waText:var(--waText);--hover:var(--hover);--sidebg:var(--sidebg);--sidebg2:#080d18;--glow1:rgba(77,116,255,.10);--glow2:rgba(90,168,255,.08);--shadow:0 40px 80px -30px #000;--c1:#4d74ff;--c2:#5aa8ff;--r:16px;--ease:cubic-bezier(.22,1,.36,1);color-scheme:dark}
html[data-theme=light]{--bg:#f3f5fa;--bg2:#e9edf5;--card:#ffffff;--card2:#f1f4fa;--card3:#fbfcfe;--inset:#f1f4fa;--line:#dde3ef;--line2:#b9c5dd;--ink:#0f1a2e;--ink2:#46556f;--ink3:#5f6e89;--sun:#2f5bff;--sun2:#1d3fcf;--sunText:#1d3fcf;--onsun:#fff;--ok:#0a8a63;--okText:#07694c;--bad:#cf2d2d;--badText:#a31f1f;--blue:#1a68cc;--vio:#6a49d6;--waText:#0b7a3d;--hover:rgba(15,26,46,.045);--sidebg:rgba(255,255,255,.85);--sidebg2:#ffffff;--glow1:rgba(77,116,255,.14);--glow2:rgba(90,168,255,.10);--shadow:0 30px 60px -28px rgba(20,35,70,.35);--c1:#2f5bff;--c2:#1a68cc;color-scheme:light}
*{box-sizing:border-box;margin:0}
body{font:15px/1.5 'Geist',system-ui,sans-serif;background:var(--bg);color:var(--ink);min-height:100vh;-webkit-font-smoothing:antialiased;background-image:radial-gradient(900px 500px at 85% -10%,var(--glow1),transparent 60%),radial-gradient(700px 500px at -10% 10%,var(--glow2),transparent 60%)}
a{color:inherit;text-decoration:none}
h1,h2,h3{font-family:'Geist',sans-serif;letter-spacing:-.02em;line-height:1.1}
.mono{font-family:'Geist Mono',ui-monospace,monospace;font-variant-numeric:tabular-nums}
button,input,select,textarea{font:inherit;color:inherit}
:focus-visible{outline:2px solid var(--sun);outline-offset:2px}
.btn{display:inline-flex;align-items:center;gap:.5rem;border:0;border-radius:11px;padding:.62rem 1rem;font-weight:600;cursor:pointer;background:linear-gradient(135deg,var(--sun),var(--sun2));color:var(--onsun);transition:transform .25s var(--ease),box-shadow .25s,filter .2s;box-shadow:0 6px 20px -8px rgba(47,91,255,.7)}
.btn:hover{transform:translateY(-2px);filter:brightness(1.06)}.btn:active{transform:translateY(0) scale(.98)}
.btn.ghost{background:transparent;color:var(--ink);box-shadow:inset 0 0 0 1px var(--line)}
.btn.ghost:hover{box-shadow:inset 0 0 0 1px var(--sun);color:var(--sunText)}
.btn.sm{padding:.4rem .75rem;font-size:.85rem;border-radius:9px}
.btn.danger{background:transparent;color:var(--bad);box-shadow:inset 0 0 0 1px rgba(255,107,107,.4)}
.btn.wa{background:#1fa855;color:#fff;box-shadow:0 6px 20px -8px rgba(31,168,85,.7)}
input[type=text],input[type=password],input[type=email],input[type=search],input[type=number],input[type=date],select,textarea{width:100%;background:var(--inset);border:1px solid var(--line);border-radius:11px;padding:.65rem .8rem;transition:border-color .2s,box-shadow .2s}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--sun);box-shadow:0 0 0 3px rgba(77,116,255,.25)}
label.f{display:grid;gap:.35rem;font-size:.85rem;color:var(--ink2)}
.toast{position:fixed;left:50%;top:18px;transform:translate(-50%,-30px);opacity:0;padding:.7rem 1.1rem;border-radius:12px;background:var(--card2);border:1px solid var(--line);z-index:50;animation:toast 5s var(--ease) .1s forwards;max-width:92vw}
.toast.ok{border-color:rgba(53,214,160,.5)}.toast.err{border-color:rgba(255,107,107,.55)}
@keyframes toast{8%,88%{opacity:1;transform:translate(-50%,0)}100%{opacity:0;transform:translate(-50%,-30px)}}
/* login */
.gate{min-height:100vh;display:grid;place-items:center;padding:1.2rem}
.gate .box{width:min(430px,100%);background:linear-gradient(180deg,var(--card),var(--bg2));border:1px solid var(--line);border-radius:22px;padding:2rem 1.7rem;box-shadow:var(--shadow);animation:rise .8s var(--ease) both;position:relative;overflow:hidden}
.gate .box:before{content:"";position:absolute;inset:-1px;border-radius:22px;padding:1px;background:conic-gradient(from var(--a,0deg),transparent 0 70%,rgba(77,116,255,.8) 85%,transparent);-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;animation:spin 6s linear infinite;pointer-events:none}
@property --a{syntax:'<angle>';initial-value:0deg;inherits:false}
@keyframes spin{to{--a:360deg}}
.sun img{display:block;width:100%;height:100%;border-radius:inherit}.sun{width:46px;height:46px;border-radius:14px;overflow:hidden;background:#0a1330;display:grid;place-items:center;margin-bottom:1.1rem;box-shadow:0 10px 30px -10px var(--sun2)}
.gate h1{font-size:1.7rem;margin-bottom:.35rem}.gate p.s{color:var(--ink2);margin-bottom:1.3rem;font-size:.95rem}
.gate form{display:grid;gap:.9rem}
.gate .code{font-size:1.9rem;letter-spacing:.5em;text-align:center;padding-left:.8em}
.steps{display:flex;gap:.4rem;margin-bottom:1.1rem}.steps i{height:4px;flex:1;border-radius:4px;background:var(--line)}.steps i.on{background:var(--sun)}
.msg{padding:.6rem .8rem;border-radius:10px;font-size:.88rem;margin-bottom:.9rem}.msg.err{background:rgba(255,107,107,.1);border:1px solid rgba(255,107,107,.35);color:var(--badText)}.msg.ok{background:rgba(53,214,160,.1);border:1px solid rgba(53,214,160,.35);color:var(--okText)}
.fine{color:var(--ink3);font-size:.78rem;margin-top:1rem;line-height:1.5}
@keyframes rise{from{opacity:0;transform:translateY(22px) scale(.98)}to{opacity:1;transform:none}}
/* shell */
.app{display:grid;grid-template-columns:240px 1fr;min-height:100vh}
.side{position:sticky;top:0;height:100vh;padding:1.2rem .9rem;border-right:1px solid var(--line);background:var(--sidebg);backdrop-filter:blur(12px);display:flex;flex-direction:column;gap:1.1rem}
.brand{display:flex;align-items:center;gap:.65rem;padding:.2rem .5rem;font-family:'Geist';font-weight:700;font-size:1.15rem}
.brand .sun{width:34px;height:34px;margin:0;border-radius:10px}
.nav{display:grid;gap:.2rem}
.nav a{display:flex;align-items:center;gap:.7rem;padding:.6rem .7rem;border-radius:11px;color:var(--ink2);transition:background .2s,color .2s,transform .25s var(--ease);position:relative}
.nav a:hover{background:var(--hover);color:var(--ink);transform:translateX(3px)}
.nav a.on{background:linear-gradient(90deg,rgba(77,116,255,.18),transparent);color:var(--sunText);font-weight:600}
.nav a.on:before{content:"";position:absolute;left:-.9rem;top:20%;bottom:20%;width:3px;border-radius:3px;background:var(--sun)}
.nav svg{width:18px;height:18px;flex:none}
.nav .pill{margin-left:auto;background:var(--sun);color:var(--onsun);border-radius:99px;font-size:.72rem;font-weight:700;padding:.05rem .45rem}
.side .foot{margin-top:auto;display:grid;gap:.6rem;font-size:.8rem;color:var(--ink3)}
.live{display:flex;align-items:center;gap:.5rem;padding:.55rem .7rem;border-radius:11px;background:rgba(53,214,160,.08);border:1px solid rgba(53,214,160,.25);color:var(--okText);font-size:.85rem}
.dot{width:8px;height:8px;border-radius:50%;background:var(--ok);box-shadow:0 0 0 0 rgba(53,214,160,.6);animation:pulse 2s infinite}
@keyframes pulse{70%{box-shadow:0 0 0 9px rgba(53,214,160,0)}100%{box-shadow:0 0 0 0 rgba(53,214,160,0)}}
.main{padding:1.6rem clamp(1rem,3vw,2.4rem) 4rem;min-width:0}
.top{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-bottom:1.4rem}
.top h1{font-size:clamp(1.6rem,3vw,2.2rem)}.top p{color:var(--ink2);margin-top:.3rem}
.seg{display:inline-flex;background:var(--inset);border:1px solid var(--line);border-radius:11px;padding:3px}
.seg a{padding:.35rem .8rem;border-radius:8px;color:var(--ink2);font-size:.86rem;transition:background .2s,color .2s}.seg a.on{background:var(--card);color:var(--sunText);font-weight:600;box-shadow:0 1px 3px rgba(0,0,0,.18)}
.grid{display:grid;gap:1rem}.g4{grid-template-columns:repeat(4,1fr)}.g3{grid-template-columns:repeat(3,1fr)}.g2{grid-template-columns:repeat(2,1fr)}.g21{grid-template-columns:2fr 1fr}
.card{background:linear-gradient(180deg,var(--card),var(--card3));border:1px solid var(--line);border-radius:var(--r);padding:1.1rem 1.2rem;min-width:0;animation:rise .7s var(--ease) both;animation-delay:calc(var(--i,0)*60ms);transition:border-color .25s,transform .3s var(--ease)}
.card:hover{border-color:var(--line2)}
.card h3{font-size:1rem;margin-bottom:.8rem;display:flex;justify-content:space-between;align-items:center;gap:.5rem}
.card h3 small{font:500 .78rem 'Geist';color:var(--ink3)}
.kpi .l{color:var(--ink2);font-size:.84rem;display:flex;justify-content:space-between}
.kpi .v{font-family:'Geist';font-size:2.15rem;font-weight:700;letter-spacing:-.03em;margin:.25rem 0}
.kpi .d{font-size:.8rem;color:var(--ink3)}.up{color:var(--ok)}.down{color:var(--bad)}
.kpi.hot{background:linear-gradient(135deg,rgba(77,116,255,.14),var(--card))}
.chart{width:100%;height:230px;display:block}
.chart .a{fill:url(#ga);opacity:0;animation:fade .9s .5s forwards}.chart .ln{fill:none;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:var(--len);stroke-dashoffset:var(--len);animation:draw 1.5s var(--ease) .15s forwards}
.chart .grid line{stroke:var(--line);stroke-dasharray:3 5}.chart text{fill:var(--ink3);font:11px 'Geist Mono'}
@keyframes draw{to{stroke-dashoffset:0}}@keyframes fade{to{opacity:1}}
.legend{display:flex;gap:1rem;font-size:.8rem;color:var(--ink2)}.legend i{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:.35rem}
.bars{display:grid;gap:.55rem}.bar{display:grid;grid-template-columns:minmax(70px,1.2fr) 2fr auto;gap:.7rem;align-items:center;font-size:.88rem}
.bar .t{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.bar .tr{height:8px;border-radius:8px;background:var(--inset);overflow:hidden}
.bar .fl{height:100%;border-radius:8px;background:linear-gradient(90deg,var(--sun2),var(--sun));width:0;animation:grow 1.1s var(--ease) .3s forwards}
@keyframes grow{to{width:var(--w)}}
.funnel{display:grid;gap:.5rem}.fs{position:relative;padding:.7rem .9rem;border-radius:12px;background:var(--inset);border:1px solid var(--line);overflow:hidden;display:flex;justify-content:space-between;gap:1rem}
.fs:before{content:"";position:absolute;inset:0;width:0;background:linear-gradient(90deg,rgba(77,116,255,.22),rgba(77,116,255,.04));animation:grow 1.2s var(--ease) .3s forwards}.fs span{position:relative}
.hours{display:grid;grid-template-columns:repeat(24,1fr);gap:3px;align-items:end;height:90px}.hours i{background:linear-gradient(0deg,var(--sun2),var(--sun));border-radius:4px 4px 0 0;min-height:3px;height:0;animation:up .9s var(--ease) .3s forwards;opacity:.85}
@keyframes up{to{height:var(--h)}}
.hl{display:grid;grid-template-columns:repeat(24,1fr);gap:3px;font:10px 'Geist Mono';color:var(--ink3);text-align:center;margin-top:.3rem}
table{width:100%;border-collapse:collapse;font-size:.88rem}th{color:var(--ink3);font-weight:500;text-align:left;padding:.45rem .5rem;font-size:.78rem;text-transform:uppercase;letter-spacing:.06em}td{padding:.55rem .5rem;border-top:1px solid var(--line);vertical-align:top}
tr.row{transition:background .2s}tr.row:hover{background:var(--hover)}
.tagc{display:inline-block;padding:.12rem .55rem;border-radius:99px;font-size:.74rem;font-weight:600;background:var(--inset);border:1px solid var(--line);color:var(--ink2);white-space:nowrap}
.tagc.new{color:var(--onsun);background:var(--sun);border-color:var(--sun)}.tagc.contacted{color:var(--blue);border-color:rgba(90,168,255,.4)}.tagc.in_talks{color:var(--vio);border-color:rgba(167,139,250,.4)}.tagc.customer{color:var(--ok);border-color:rgba(53,214,160,.4)}.tagc.not_now{color:var(--ink3)}
.tagc.wa{color:var(--waText);border-color:rgba(31,168,85,.5)}.tagc.call{color:var(--blue)}.tagc.f{color:var(--sunText)}
.pipe{display:grid;grid-template-columns:repeat(5,1fr);gap:.6rem;margin-bottom:1rem}.pipe a{padding:.7rem .8rem;border-radius:13px;background:var(--card);border:1px solid var(--line);transition:transform .25s var(--ease),border-color .2s}.pipe a:hover,.pipe a.on{border-color:var(--sun);transform:translateY(-2px)}.pipe b{display:block;font:700 1.5rem 'Geist'}.pipe span{font-size:.8rem;color:var(--ink2)}
details.lead{background:linear-gradient(180deg,var(--card),var(--card3));border:1px solid var(--line);border-radius:var(--r);margin-bottom:.7rem;transition:border-color .2s;scroll-margin-top:1rem}
details.lead[open]{border-color:var(--line2)}details.lead summary{list-style:none;cursor:pointer;padding:.9rem 1.1rem;display:grid;grid-template-columns:1fr auto;gap:.5rem;align-items:center}
details.lead summary::-webkit-details-marker{display:none}.lead .who b{font-family:'Geist';font-size:1.08rem}.lead .who span{color:var(--ink2);font-size:.88rem}
.lead .body{padding:0 1.1rem 1.1rem;display:grid;gap:1rem;grid-template-columns:1fr 1fr}
.kv{display:grid;grid-template-columns:auto 1fr;gap:.35rem .9rem;font-size:.88rem}.kv dt{color:var(--ink3)}.kv dd{margin:0;word-break:break-word}
.msgbox{background:var(--inset);border:1px solid var(--line);border-radius:12px;padding:.8rem;white-space:pre-wrap;word-break:break-word;font-size:.92rem}
.journey{display:grid;gap:.35rem;font-size:.84rem}.journey div{display:flex;gap:.6rem;align-items:baseline}.journey time{color:var(--ink3);font:.75rem 'Geist Mono';flex:none;width:44px}
.feed{display:grid;gap:.1rem;max-height:420px;overflow:auto}.feed div{display:grid;grid-template-columns:52px 1fr;gap:.6rem;padding:.5rem .2rem;border-bottom:1px solid var(--line);font-size:.86rem;animation:rise .5s var(--ease) both}.feed time{color:var(--ink3);font:.75rem 'Geist Mono';padding-top:.15rem}
.empty{color:var(--ink3);padding:1.2rem .2rem;text-align:center;font-size:.9rem}
.sess{border-top:1px solid var(--line);padding:.8rem .2rem;display:grid;gap:.35rem}.sess .path{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;font-size:.84rem;color:var(--ink2)}.sess .path i{color:var(--ink3);font-style:normal}
.filters{display:flex;gap:.6rem;flex-wrap:wrap;margin-bottom:1rem}.filters>*{flex:1;min-width:130px}.filters .btn{flex:none}
.note{color:var(--ink3);font-size:.82rem;line-height:1.5}
.sw{display:flex;gap:.8rem;align-items:flex-start;padding:.7rem 0;border-top:1px solid var(--line)}.sw:first-child{border-top:0}.sw input[type=checkbox]{margin-top:.25rem;width:18px;height:18px}input[type=checkbox]{accent-color:var(--sun)}
.menu-btn{display:none}
@media(max-width:1000px){.g4{grid-template-columns:repeat(2,1fr)}.g21,.g3{grid-template-columns:1fr}.lead .body{grid-template-columns:1fr}}
@media(max-width:760px){.app{grid-template-columns:1fr}.side{position:fixed;inset:0 25% 0 0;z-index:30;transform:translateX(-102%);transition:transform .4s var(--ease);background:var(--sidebg2)}.side.open{transform:none;box-shadow:0 0 0 100vmax rgba(0,0,0,.6)}.menu-btn{display:inline-flex}.g2,.g3,.g4{grid-template-columns:1fr 1fr}.pipe{grid-template-columns:repeat(2,1fr)}.main{padding-top:1rem}th:nth-child(n+5),td:nth-child(n+5){display:none}}
@media(max-width:520px){.g4,.g2,.g3{grid-template-columns:1fr}.kpi .v{font-size:1.9rem}.bar{grid-template-columns:1fr 1.4fr auto}}
@media(prefers-reduced-motion:reduce){*,*:before{animation-duration:.001s!important;animation-delay:0s!important;transition:none!important}.chart .ln{stroke-dashoffset:0}.bar .fl,.fs:before{width:var(--w)}.hours i{height:var(--h)}.chart .a{opacity:1}}

.gate form{grid-template-columns:minmax(0,1fr)}.gate input{min-width:0}.gate .code{font-size:1.7rem;letter-spacing:.35em;padding-left:.9rem;padding-right:.5rem}
.themebar{display:inline-flex;background:var(--inset);border:1px solid var(--line);border-radius:10px;padding:2px;gap:2px}
.themebar button{border:0;background:transparent;color:var(--ink2);border-radius:8px;padding:.3rem .55rem;font-size:.78rem;cursor:pointer;display:inline-flex;align-items:center;gap:.3rem;transition:background .2s,color .2s}
.themebar button[aria-pressed=true]{background:var(--card);color:var(--sunText);font-weight:600;box-shadow:0 1px 3px rgba(0,0,0,.18)}
.themebar svg{width:14px;height:14px}
.gate-theme{position:fixed;top:14px;right:14px;z-index:5}
.chartwrap{overflow-x:auto}.chartwrap .chart{min-width:560px}
.lrow{display:grid;grid-template-columns:auto 1fr;gap:.6rem;align-items:start;margin-bottom:.7rem}.lrow details.lead{margin:0}.lrow>input{margin-top:1.15rem;width:18px;height:18px;accent-color:var(--sun)}
.lrow .flag{display:inline-flex;gap:.4rem;margin-left:.3rem;vertical-align:middle}
.due{color:var(--badText);background:rgba(207,45,45,.1);border-color:rgba(207,45,45,.35)}
.star{background:none;border:0;cursor:pointer;font-size:1.15rem;line-height:1;color:var(--ink3);padding:.1rem .3rem;border-radius:8px;transition:transform .2s var(--ease),color .2s}.star:hover{transform:scale(1.2)}.star.on{color:var(--sun)}
.bulk{display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-bottom:.8rem;padding:.6rem .8rem;background:var(--card);border:1px solid var(--line);border-radius:12px}.bulk select{width:auto;flex:1;min-width:150px}
.add{margin-bottom:1rem}.add summary{cursor:pointer;list-style:none;display:inline-flex}.add summary::-webkit-details-marker{display:none}
.formgrid{display:grid;grid-template-columns:repeat(2,1fr);gap:.7rem;margin-top:.9rem}.formgrid .full{grid-column:1/-1}
.sub{margin-top:.9rem;border-top:1px dashed var(--line);padding-top:.8rem}.sub>summary{cursor:pointer;color:var(--sunText);font-weight:600;font-size:.88rem}
.attn{display:grid;gap:.5rem}.attn a{display:flex;justify-content:space-between;gap:.8rem;padding:.6rem .8rem;border-radius:11px;background:var(--inset);border:1px solid var(--line);transition:border-color .2s,transform .25s var(--ease)}.attn a:hover{border-color:var(--sun);transform:translateX(3px)}
.pager{display:flex;gap:.5rem;justify-content:center;margin-top:1rem;align-items:center;color:var(--ink2)}
.kbd{font:.72rem 'Geist Mono';border:1px solid var(--line);border-radius:6px;padding:.05rem .35rem;color:var(--ink3)}
.preview{border-radius:12px;padding:.7rem 1rem;background:#0f1a2e;color:#fff;display:flex;gap:.8rem;align-items:center;justify-content:space-between;font-size:.9rem}.preview a{color:#4d74ff;font-weight:600}
@media(max-width:760px){.formgrid{grid-template-columns:1fr}.themebar button span{display:none}}
/* ===== Website look (Dec 2026) ===== */
:root{--navy:#0b1530;--sky:radial-gradient(520px 260px at 88% 125%,rgba(255,200,110,.26),transparent 60%),radial-gradient(620px 320px at 100% -10%,rgba(61,107,255,.5),transparent 65%),linear-gradient(135deg,#101d44,#0b1530 60%)}
html[data-theme=light]{--bg:#f6f8fc;--line:#e1e7f2}
.side{background:radial-gradient(240px 200px at 50% 106%,rgba(255,200,110,.22),transparent 70%),radial-gradient(380px 300px at 0% 0%,rgba(61,107,255,.3),transparent 70%),linear-gradient(180deg,#0f1b40,#0a1229);border-right:0;color:#dfe6ff;backdrop-filter:none}
.side:before{content:"";position:absolute;inset:0;pointer-events:none;opacity:.5;background-image:radial-gradient(1.2px 1.2px at 22% 18%,#fff,transparent),radial-gradient(1px 1px at 72% 9%,#fff,transparent),radial-gradient(1.2px 1.2px at 84% 31%,#fff,transparent),radial-gradient(1px 1px at 14% 44%,#fff,transparent),radial-gradient(1px 1px at 63% 58%,#fff,transparent),radial-gradient(1px 1px at 88% 66%,#fff,transparent);animation:twinkle 5s ease-in-out infinite alternate}
@keyframes twinkle{to{opacity:.2}}
.side>*{position:relative}.side .brand{color:#fff}
.nav a{color:#b4c0e4}.nav a:hover{background:rgba(255,255,255,.07);color:#fff}
.nav a.on{background:rgba(61,107,255,.26);color:#fff;box-shadow:inset 0 0 0 1px rgba(157,181,255,.25)}
.nav a.on:before{left:auto;right:.85rem;top:50%;bottom:auto;width:7px;height:7px;margin-top:-3.5px;border-radius:50%;background:#ffd978;box-shadow:0 0 0 3px rgba(255,217,120,.18),0 0 12px #ffc04d}
.nav .pill{background:#ffd978;color:#3b2a00}.nav a.on .pill{margin-right:1.1rem}
.side .foot{color:#9fb0d8}.side .live{background:rgba(53,214,160,.1);border-color:rgba(53,214,160,.3);color:#7ff0c8}
.side .themebar{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.1)}.side .themebar button{color:#a9b6db}.side .themebar button[aria-pressed=true]{background:rgba(255,255,255,.14);color:#fff;box-shadow:none}
.side .btn.ghost{color:#dfe6ff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.2)}
.top{position:relative;overflow:hidden;align-items:flex-start;padding:1.5rem 1.7rem 1.9rem;border-radius:26px;background:var(--sky);color:#fff;box-shadow:0 30px 60px -40px rgba(0,0,0,.8),inset 0 0 0 1px rgba(157,181,255,.12);animation:rise .7s var(--ease) both}
.top>:not(.sky){position:relative;z-index:1}
.top h1{color:#fff;font-size:clamp(1.7rem,1.2rem + 1.6vw,2.45rem);letter-spacing:-.035em}.top p{color:#b9c5e8}
.top .seg{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16)}.top .seg a{color:#c9d3f0}.top .seg a.on{background:rgba(255,255,255,.16);color:#fff;box-shadow:none}
.top .btn.ghost{color:#fff;box-shadow:inset 0 0 0 1px rgba(255,255,255,.3)}
.sky{position:absolute;right:-6px;bottom:-4px;width:min(42%,430px);height:auto;pointer-events:none;z-index:0}
.card{border-radius:20px}
.btn{position:relative;isolation:isolate;overflow:hidden;border-radius:99px;padding:.62rem 1.2rem;transition:translate .35s var(--ease),scale .2s var(--ease),box-shadow .35s var(--ease)}
.btn:before{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(120% 140% at 50% 130%,rgba(255,255,255,.35),transparent 62%);opacity:0;translate:0 35%;transition:opacity .5s var(--ease),translate .6s var(--ease)}
.btn:hover{transform:none;filter:none;translate:0 -2px}.btn:hover:before{opacity:1;translate:0 0}.btn:active{transform:none;translate:0 0;scale:.97}
.btn.sm{border-radius:99px;padding:.4rem .85rem}
input[type=text],input[type=password],input[type=email],input[type=search],input[type=number],input[type=date],select,textarea{border-radius:13px;min-height:44px}
/* sign in */
.gate2{min-height:100vh;display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr)}
.g-sky{position:relative;overflow:hidden;display:flex;flex-direction:column;gap:2rem;padding:clamp(1.4rem,3vw,2.8rem);background:radial-gradient(600px 380px at 30% 108%,rgba(255,190,100,.3),transparent 62%),radial-gradient(700px 420px at 100% 0%,rgba(61,107,255,.42),transparent 65%),linear-gradient(160deg,#122152,#0b1530 55%,#080f24);color:#fff}
.g-sky .brand{position:relative;z-index:1;color:#fff}
.g-scene{position:absolute;inset:auto 0 0 0;width:100%;height:auto;pointer-events:none}
.g-copy{position:relative;z-index:1;max-width:30rem}
.g-copy h2{font-size:clamp(1.9rem,1.2rem + 2.4vw,3rem);line-height:1.02;letter-spacing:-.04em;margin-bottom:1.2rem}
.g-copy ul{list-style:none;display:grid;gap:.7rem;padding:0}
.g-copy li{display:flex;gap:.7rem;align-items:center;color:#c9d3f0;animation:rise .7s var(--ease) both}.g-copy li:nth-child(2){animation-delay:.12s}.g-copy li:nth-child(3){animation-delay:.24s}
.g-copy li i{width:26px;height:26px;flex:none;border-radius:50%;display:grid;place-items:center;background:rgba(61,107,255,.35);box-shadow:inset 0 0 0 1px rgba(157,181,255,.4)}
.g-copy li i:after{content:"";width:9px;height:5px;border:2px solid #fff;border-top:0;border-right:0;transform:rotate(-45deg) translate(1px,-1px)}
.gate2 .gate{min-height:0;padding:clamp(1.2rem,3vw,3rem)}
.gate2 .box{border-radius:26px;background:var(--card)}
@media(max-width:900px){.gate2{grid-template-columns:1fr}.g-sky{min-height:240px;padding-bottom:6rem}.g-copy ul{display:none}.g-copy h2{margin:0;font-size:1.8rem}.gate2 .gate{padding-top:0;margin-top:-4rem;position:relative;z-index:2}.gate-theme .themebar span{display:none}}
@media(max-width:760px){.top{padding:1.2rem 1.2rem 1.4rem;border-radius:22px}.sky{width:min(62%,300px);opacity:.6}.side{background:linear-gradient(180deg,#0f1b40,#0a1229)}}
@media(prefers-reduced-motion:reduce){.sky animate,.sky animateMotion,.g-scene animate,.g-scene animateMotion{display:none}}
.side-toggle{display:none}
/* ===== Collapsible sidebar (desktop and tablet) ===== */
@media(min-width:761px){
.app{grid-template-columns:240px minmax(0,1fr)}
html[data-side=min] .app{grid-template-columns:72px minmax(0,1fr)}
.side{overflow-x:hidden;overflow-y:auto;scrollbar-width:none;white-space:nowrap}.side>*{flex:none}
.side .foot{grid-template-columns:minmax(0,1fr)}.side .who{overflow:hidden;text-overflow:ellipsis}
.side .brand{overflow:hidden}.side .brand .sun,.live .dot{flex:none}
.nav a,.side-toggle{overflow:hidden;padding-left:.78rem}
.nav .lb,.side-toggle .lb,.side .brand .lb,.live .lb,.side .who,.side .out .lb{transition:opacity .2s ease,visibility .2s}
.side-toggle{display:flex;align-items:center;gap:.7rem;width:100%;border:0;background:transparent;border-radius:11px;padding-top:.6rem;padding-bottom:.6rem;margin-top:-.7rem;color:#8d9cc8;cursor:pointer;transition:background .2s,color .2s}
.side-toggle:hover{background:rgba(255,255,255,.07);color:#fff}
.side-toggle svg{width:18px;height:18px;flex:none;transition:rotate .35s var(--ease)}
html[data-side=min] .side-toggle svg{rotate:180deg}
html[data-side=min] :is(.nav .lb,.side-toggle .lb,.side .brand .lb,.live .lb,.side .who,.side .out .lb){opacity:0;visibility:hidden}
html[data-side=min] .side .brand{padding-left:.28rem;padding-right:0}
html[data-side=min] .nav a:hover{transform:none}
html[data-side=min] .nav a.on:before{display:none}
html[data-side=min] .nav .pill{position:absolute;right:2px;top:2px;margin:0;font-size:.62rem;padding:0 .3rem;line-height:1.5}
html[data-side=min] .live{overflow:hidden;padding-left:.55rem;padding-right:0;gap:.4rem;font-size:.75rem}
html[data-side=min] .side .who{height:0;overflow:hidden}
html[data-side=min] .side .themebar{flex-direction:column;align-self:center;justify-self:center}
html[data-side=min] .side .themebar button span{display:none}
html[data-side=min] .side .out{justify-self:center;width:38px;height:38px;padding:0;justify-content:center;gap:0}
html[data-side=min] .side .out .lb{display:none}
html.side-anim .app{transition:grid-template-columns .36s var(--ease)}
html.side-anim :is(.side .brand,.live,.nav a){transition:padding .36s var(--ease),background .2s,color .2s}
}
.side .out svg{width:16px;height:16px;display:none}
html[data-side=min] .side .out svg{display:block}
@media(max-width:760px){html[data-side=min] .side .out svg{display:none}}
CSS;
}

function adm_icon(string $n): string {
    $p = [
        'home' => '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'inbox' => '<path d="M3 13l3-8h12l3 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zM3 13h5l1 3h6l1-3h5"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7M17 4a4 4 0 0 1 0 8M22 21c0-3-2-5.5-5-6.4"/>',
        'building' => '<path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 10h4a1 1 0 0 1 1 1v10M2 21h20M8 8h3M8 12h3M8 16h3"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
        'sun' => '<circle cx="12" cy="12" r="4" fill="#1a1100" stroke="none"/><path stroke="#1a1100" stroke-width="2" stroke-linecap="round" d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
    ];
    $stroke = $n === 'sun' ? '' : ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
    return '<svg viewBox="0 0 24 24"' . $stroke . ' aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function adm_theme_boot(): string {
    return "try{if(localStorage.getItem('sr_side')==='min')document.documentElement.dataset.side='min'}catch(e){}(function(){var d=document.documentElement,m=matchMedia('(prefers-color-scheme: light)');function pick(){var c='auto';try{c=localStorage.getItem('sr_theme')||'auto'}catch(e){}return c}function apply(){var c=pick();d.dataset.pref=c;d.dataset.theme=c==='auto'?(m.matches?'light':'dark'):c}apply();m.addEventListener&&m.addEventListener('change',apply);window.srTheme=function(c){try{localStorage.setItem('sr_theme',c)}catch(e){}apply();document.querySelectorAll('[data-theme-set]').forEach(function(b){b.setAttribute('aria-pressed',String(b.dataset.themeSet===c))})}})();";
}
function adm_themebar(): string {
    $i = ['auto' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
          'light' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.4 1.4M17.6 17.6L19 19M19 5l-1.4 1.4M6.4 17.6L5 19"/></svg>',
          'dark' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 13a8 8 0 1 1-10-10 6.5 6.5 0 0 0 10 10z"/></svg>'];
    $o = '<div class="themebar" role="group" aria-label="Theme">';
    foreach (['auto' => 'Auto', 'light' => 'Light', 'dark' => 'Dark'] as $k => $l) $o .= '<button type="button" data-theme-set="' . $k . '" aria-pressed="false" onclick="srTheme(\'' . $k . '\')" title="' . $l . ' theme">' . $i[$k] . '<span>' . $l . '</span></button>';
    return $o . '</div><script>srTheme(document.documentElement.dataset.pref||"auto")</script>';
}
function adm_head(string $title): void {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<meta name="robots" content="noindex,nofollow,noarchive"><meta name="theme-color" content="#070b14"><title>' . h($title) . '</title>'
       . '<script>' . adm_theme_boot() . '</script><link rel="icon" href="/favicon.svg"><link rel="preload" href="/fonts/geist.woff2" as="font" type="font/woff2" crossorigin><style>' . adm_css() . '</style></head>';
}

function adm_sky(): string {
    return '<svg class="sky" viewBox="0 0 420 170" aria-hidden="true"><defs><radialGradient id="asG"><stop offset="0" stop-color="#ffd978" stop-opacity=".6"/><stop offset="1" stop-color="#ffd978" stop-opacity="0"/></radialGradient><radialGradient id="asC" cx=".4" cy=".4"><stop offset="0" stop-color="#fffaf0"/><stop offset=".6" stop-color="#ffd978"/><stop offset="1" stop-color="#ffb648"/></radialGradient></defs>'
        . '<path id="asArc" d="M20 165 C 110 10, 310 10, 400 165" fill="none" stroke="rgba(157,181,255,.38)" stroke-width="1.4" stroke-dasharray="3 8"><animate attributeName="stroke-dashoffset" from="0" to="-220" dur="14s" repeatCount="indefinite"/></path>'
        . '<g><circle r="30" fill="url(#asG)"/><circle r="11" fill="url(#asC)"/><animateMotion dur="30s" repeatCount="indefinite" keyPoints="0.12;0.88;0.12" keyTimes="0;0.5;1" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1"><mpath href="#asArc"/></animateMotion></g>'
        . '<path d="M0 168 H60 l14 -11 14 11 H150 V157 h36 v11 H260 l17 -12 17 12 H360 V160 h30 v8 H420" fill="none" stroke="rgba(157,181,255,.4)" stroke-width="1.4"/></svg>';
}
function adm_scene(): string {
    $stars = '';
    foreach ([[60, 60], [140, 30], [250, 80], [390, 40], [520, 70], [560, 20], [330, 18], [460, 120], [90, 140]] as $k => [$x, $y]) $stars .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . ($k % 3 ? 1 : 1.5) . '" fill="#fff"><animate attributeName="opacity" values="1;.25;1" dur="' . (3 + $k % 4) . 's" repeatCount="indefinite"/></circle>';
    return '<svg class="g-scene" viewBox="0 0 600 340" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><defs><radialGradient id="agG"><stop offset="0" stop-color="#ffd978" stop-opacity=".55"/><stop offset="1" stop-color="#ffd978" stop-opacity="0"/></radialGradient><radialGradient id="agC" cx=".4" cy=".4"><stop offset="0" stop-color="#fffaf0"/><stop offset=".6" stop-color="#ffd978"/><stop offset="1" stop-color="#ffb648"/></radialGradient></defs>'
        . $stars . '<path id="agArc" d="M-10 330 C 120 60, 480 60, 610 330" fill="none" stroke="rgba(157,181,255,.35)" stroke-width="1.5" stroke-dasharray="3 9"><animate attributeName="stroke-dashoffset" from="0" to="-240" dur="14s" repeatCount="indefinite"/></path>'
        . '<g><circle r="56" fill="url(#agG)"/><circle r="20" fill="url(#agC)"/><animateMotion dur="28s" repeatCount="indefinite" keyPoints="0.15;0.85;0.15" keyTimes="0;0.5;1" calcMode="spline" keySplines=".45 0 .55 1;.45 0 .55 1"><mpath href="#agArc"/></animateMotion></g>'
        . '<path d="M0 340 V310 H40 l30 -22 30 22 H160 V292 h60 v18 H300 l35 -26 35 26 H430 V296 h50 v14 H530 l25 -18 25 18 H600 V340z" fill="#070d20"/></svg>';
}

function adm_page_login(string $err, string $stage, string $ok = '', string $csrf = '', string $masked = ''): void {
    if ($csrf === '') $csrf = (string) ($_SESSION['csrf'] ?? '');
    adm_head('Sign in');
    echo '<body><div class="gate-theme">' . adm_themebar() . '</div><div class="gate2"><section class="g-sky"><div class="brand"><span class="sun"><img src="data:image/svg+xml,' . rawurlencode(ADM_LOGO) . '" alt="" width="34" height="34"></span>SolarRequests</div>'
       . '<div class="g-copy"><h2>Owner console.</h2><ul><li><i aria-hidden="true"></i>Requests from the website.</li><li><i aria-hidden="true"></i>Companies and their trials.</li><li><i aria-hidden="true"></i>A code by email for every new device.</li></ul></div>' . adm_scene() . '</section><main class="gate"><div class="box"><div class="sun"><img src="data:image/svg+xml,' . rawurlencode(ADM_LOGO) . '" alt="" width="46" height="46"></div>';
    echo '<div class="steps"><i class="on"></i><i class="' . ($stage === 'code' ? 'on' : '') . '"></i></div>';
    if ($err) echo '<div class="msg err" role="alert">' . h($err) . '</div>';
    if ($ok) echo '<div class="msg ok" role="status">' . h($ok) . '</div>';
    if ($stage === 'code') {
        echo '<h1>Check your email</h1><p class="s">We sent a 6-digit code to ' . h($masked ?: 'your alert email') . '. This device or address is new, so we need it once.</p>'
           . '<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="action" value="verify">'
           . '<input class="code mono" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required autofocus aria-label="6-digit code">'
           . '<button class="btn" type="submit">Verify and sign in</button></form>'
           . '<form method="post" style="display:flex;gap:.6rem;margin-top:.8rem"><input type="hidden" name="csrf" value="' . h($csrf) . '">'
           . '<button class="btn ghost sm" name="action" value="resend">Send a new code</button><button class="btn ghost sm" name="action" value="cancel">Start over</button></form>'
           . '<p class="fine">The code works once and expires in 10 minutes. After this, this device and address sign in with the password only.</p>';
    } else {
        echo '<h1>Sign in</h1><p class="s">Owner sign-in. Private page.</p>'
           . '<form method="post" autocomplete="off"><input type="hidden" name="csrf" value="' . h($csrf) . '"><input type="hidden" name="action" value="login">'
           . '<label class="f">Password<input type="password" name="password" autocomplete="current-password" required autofocus maxlength="200"></label>'
           . '<button class="btn" type="submit">Continue</button></form>'
           . '<p class="fine">Signing in from a new device or address also needs a code we email to you.</p>';
    }
    echo '</div></main></div></body></html>';
}

function adm_shell_start(string $page, array $ctx, array $badges): void {
    $items = ['overview' => ['Overview', 'home'], 'leads' => ['Requests', 'inbox'], 'visitors' => ['Visitors', 'users'], 'companies' => ['Companies', 'building'], 'security' => ['Security', 'shield'], 'settings' => ['Settings', 'gear']];
    adm_head(($items[$page][0] ?? 'Admin') . ' · SolarRequests');
    echo '<body><div class="app"><aside class="side" id="side"><div class="brand"><span class="sun"><img src="data:image/svg+xml,' . rawurlencode(ADM_LOGO) . '" alt="" width="34" height="34"></span><span class="lb">SolarRequests</span></div><nav class="nav" aria-label="Admin">';
    foreach ($items as $k => [$label, $icon]) {
        echo '<a href="/admin?v=' . $k . '" class="' . ($page === $k ? 'on' : '') . '"' . ($page === $k ? ' aria-current="page"' : '') . '>' . adm_icon($icon) . '<span class="lb">' . h($label) . '</span>';
        if ($k === 'leads' && !empty($badges['new'])) echo '<span class="pill">' . (int) $badges['new'] . '</span>';
        echo '</a>';
    }
    echo '</nav><button class="side-toggle" type="button" data-side-toggle aria-controls="side" aria-expanded="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 7l-5 5 5 5M18 7l-5 5 5 5"/></svg><span class="lb">Hide menu</span></button><div class="foot"><div class="live" title="Visitors active in the last 5 minutes"><span class="dot"></span><span><b id="live" class="mono">' . (int) ($badges['online'] ?? 0) . '</b><span class="lb"> on the site now</span></span></div>'
       . '<div class="who">Signed in from<br><span class="mono">' . h($ctx['ip']) . '</span></div>' . adm_themebar()
       . '<form method="post"><input type="hidden" name="csrf" value="' . h($ctx['csrf']) . '"><input type="hidden" name="action" value="logout"><button class="btn ghost sm out" type="submit" title="Sign out" aria-label="Sign out"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h10"/></svg><span class="lb">Sign out</span></button></form></div></aside><main class="main">';
    if ($ctx['ok']) echo '<div class="toast ok" role="status">' . h($ctx['ok']) . '</div>';
    if ($ctx['err']) echo '<div class="toast err" role="alert">' . h($ctx['err']) . '</div>';
}

function adm_shell_end(): void {
    echo '</main></div><script>' . <<<'JS'
(function(){
var s=document.getElementById('side');
document.addEventListener('click',function(e){var b=e.target.closest('[data-menu]');if(b){s.classList.toggle('open');return}if(s&&s.classList.contains('open')&&!e.target.closest('#side'))s.classList.remove('open')});
var d=document.documentElement,t=document.querySelector('[data-side-toggle]');
function side(min){if(min)d.dataset.side='min';else delete d.dataset.side;if(!t)return;t.setAttribute('aria-expanded',String(!min));t.setAttribute('aria-label',min?'Show menu':'Hide menu');t.title=min?'Show menu':'';
  s.querySelectorAll('.nav a').forEach(function(a){a.title=min?a.querySelector('.lb').textContent:''})}
if(t){side(d.dataset.side==='min');t.addEventListener('click',function(){var min=d.dataset.side!=='min';d.classList.add('side-anim');side(min);try{localStorage.setItem('sr_side',min?'min':'full')}catch(e){}})}
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&s)s.classList.remove('open')});
var rm=matchMedia('(prefers-reduced-motion: reduce)').matches;
document.querySelectorAll('[data-count]').forEach(function(el){
  var to=parseFloat(el.dataset.count),dec=parseInt(el.dataset.dec||'0',10),suf=el.dataset.suf||'';
  var fmt=function(v){return v.toLocaleString('en-US',{minimumFractionDigits:dec,maximumFractionDigits:dec})+suf};
  if(rm||!isFinite(to)){el.textContent=fmt(to);return}
  var t0=null;function f(t){if(!t0)t0=t;var p=Math.min(1,(t-t0)/1100);el.textContent=fmt(to*(1-Math.pow(1-p,3)));if(p<1)requestAnimationFrame(f)}requestAnimationFrame(f)});
document.querySelectorAll('[data-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!f.querySelector('input[name=confirm]:checked')){e.preventDefault();alert('Tick the box first.')}})});
var live=document.getElementById('live');
if(live){setInterval(function(){if(document.hidden)return;fetch('/admin?v=live',{credentials:'same-origin'}).then(function(r){return r.ok?r.json():null}).then(function(j){if(j&&typeof j.online==='number')live.textContent=j.online}).catch(function(){})},30000)}
})();
JS . '</script></body></html>';
}
