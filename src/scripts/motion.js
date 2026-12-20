// Small, always-on behaviour. No libraries. The heavy motion layer (fx.js) loads after the page has painted.
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

// Section labels and intro lines follow their heading in
$$('.band .head > .kicker, .band .head > p').forEach((el, i) => { if (!el.hasAttribute('data-reveal')) { el.setAttribute('data-reveal', ''); el.style.setProperty('--d', el.matches('.kicker') ? '0' : '2'); } });

// Cards in a row arrive one after another
$$('[data-reveal]').forEach((el) => {
  if (el.style.getPropertyValue('--d')) return;
  const sibs = [...(el.parentElement?.children || [])].filter((c) => c.hasAttribute('data-reveal'));
  if (sibs.length > 1) el.style.setProperty('--d', String(sibs.indexOf(el)));
});
// Cursor glow on dark sections
if (matchMedia('(hover: hover)').matches) {
  $$('.dark, .scenes').forEach((el) => el.addEventListener('pointermove', (e) => {
    const r = el.getBoundingClientRect();
    el.style.setProperty('--mx', e.clientX - r.left + 'px');
    el.style.setProperty('--my', e.clientY - r.top + 'px');
  }, { passive: true }));
}

// Smooth scrolling for same-page links only once the page has opened and settled,
// so opening a page never animates (see Base.astro for where a page opens)
const allowSmooth = () => setTimeout(() => document.documentElement.classList.add('can-smooth'), 600);
if (document.readyState === 'complete') allowSmooth(); else addEventListener('load', allowSmooth, { once: true });

// Reveals
const targets = $$('[data-reveal],[data-split],[data-io]');
if ('IntersectionObserver' in window) {
  const io = new IntersectionObserver((entries) => {
    for (const e of entries) if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
  }, { rootMargin: '0px 0px -10% 0px' });
  targets.forEach((el) => io.observe(el));
  window.__reveal = (el) => io.observe(el);
} else targets.forEach((el) => el.classList.add('in'));
// Looping animations (glows, pulses, flowing lines) sleep while their section is far off screen and carry on when it
// comes near. Same look, much less work for a phone while it scrolls (see .is-off in global.css).
if ('IntersectionObserver' in window) {
  const sleep = new IntersectionObserver((es) => { for (const e of es) e.target.classList.toggle('is-off', !e.isIntersecting); }, { rootMargin: '320px 0px' });
  $$('main > *, .site-foot').forEach((s) => sleep.observe(s));
}
// Section headings: words rise out of a mask. Split just before they scroll into view, so load stays light.
{
  const heads = $$('.head h2, .scenes h2').filter((h) => !h.hasAttribute('data-split') && !h.querySelector('.w') && !h.children.length);
  const doSplit = (h) => {
    const words = h.textContent.trim().split(/\s+/);
    h.setAttribute('aria-label', h.textContent.trim());
    h.innerHTML = words.map((w, i) => `<span class="w" aria-hidden="true"><span style="--i:${i}">${w}</span></span>`).join(' ');
    h.setAttribute('data-split', '');
    if (window.__reveal) window.__reveal(h); else h.classList.add('in');
  };
  if ('IntersectionObserver' in window && !reduced) {
    const pre = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { pre.unobserve(e.target); doSplit(e.target); } }), { rootMargin: '0px 0px 700px 0px' });
    heads.forEach((h) => pre.observe(h));
  }
}

// Count-ups
const ease = (x) => 1 - Math.pow(1 - x, 4);
$$('[data-count-to]').forEach((el) => {
  const from = parseFloat(el.dataset.countFrom), to = parseFloat(el.dataset.countTo), dec = +(el.dataset.dec || 0);
  const show = (v) => { el.textContent = v.toFixed(dec); };
  if (reduced || !('IntersectionObserver' in window)) { show(to); return; }
  const io = new IntersectionObserver(([e]) => {
    if (!e.isIntersecting) return; io.disconnect();
    const t0 = performance.now();
    const step = (t) => { const k = Math.min(1, (t - t0) / 1800); show(from + (to - from) * ease(k)); if (k < 1) requestAnimationFrame(step); };
    setTimeout(() => requestAnimationFrame(step), 500);
  }, { threshold: 0.6 });
  io.observe(el);
});

// Header, floating WhatsApp button
const head = $('[data-head]');
const mcta = $('[data-mcta]');
const foot = $('.site-foot');
let footVisible = false;
if (foot && 'IntersectionObserver' in window) new IntersectionObserver(([e]) => { footVisible = e.isIntersecting; onScroll(); }).observe(foot);
let ticking = false;
let lastY = scrollY;
const menuOpen = () => document.documentElement.classList.contains('menu-open');
function onScroll() {
  const y = scrollY;
  head?.classList.toggle('solid', y > 24);
  // Hide the bar while reading down, bring it back the moment the visitor scrolls up
  if (head && !menuOpen() && !head.matches(':focus-within')) {
    if (y > 420 && y > lastY + 6) head.classList.add('away');
    else if (y < lastY - 6 || y < 420) head.classList.remove('away');
  }
  lastY = y;
  const show = y > innerHeight * 0.9 && !footVisible;
  if (mcta) { mcta.classList.toggle('show', show); mcta.setAttribute('aria-hidden', String(!show)); mcta.tabIndex = show ? 0 : -1; }
  ticking = false;
}
addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
onScroll();

// Sliding marker behind the desktop links: follows the pointer, rests on the current page
const navd = $('[data-navd]');
const ink = $('[data-ink]');
if (navd && ink) {
  const to = (a) => {
    if (!a) { ink.style.opacity = '0'; return; }
    const pad = 13;
    ink.style.width = Math.max(0, a.offsetWidth - pad * 2) + 'px';
    ink.style.transform = `translateX(${a.offsetLeft + pad}px)`;
    ink.style.opacity = '1';
  };
  const rest = () => to($('a.on', navd));
  $$('a', navd).forEach((a) => { a.addEventListener('pointerenter', () => to(a)); a.addEventListener('focus', () => to(a)); });
  navd.addEventListener('pointerleave', rest);
  navd.addEventListener('focusout', (e) => { if (!navd.contains(e.relatedTarget)) rest(); });
  (document.fonts?.ready || Promise.resolve()).then(() => setTimeout(rest, 700));
  addEventListener('resize', rest, { passive: true });
  // On the home page, the menu marks the section being read
  const spies = $$('a[data-spy]', navd).map((a) => [a, document.getElementById(a.dataset.spy)]).filter(([, el]) => el);
  if (spies.length && location.pathname === '/' && 'IntersectionObserver' in window) {
    const seen = new Map();
    const io = new IntersectionObserver((es) => {
      es.forEach((e) => seen.set(e.target.id, e.isIntersecting));
      let any = false;
      spies.forEach(([a, el]) => { const on = !any && seen.get(el.id); a.classList.toggle('on', !!on); if (on) any = true; });
      if (!navd.matches(':hover')) rest();
    }, { rootMargin: '-35% 0px -55% 0px' });
    spies.forEach(([, el]) => io.observe(el));
  }
}

// Phone menu: opens as a circle from the button, closes on a link, Escape or the button
const burger = $('[data-burger]');
const sheet = $('[data-msheet]');
if (burger && sheet) {
  const setOpen = (open) => {
    burger.setAttribute('aria-expanded', String(open));
    burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    document.documentElement.classList.toggle('menu-open', open);
    head?.classList.remove('away');
    if (open) {
      sheet.hidden = false;
      requestAnimationFrame(() => requestAnimationFrame(() => sheet.classList.add('open')));
      setTimeout(() => $('a', sheet)?.focus({ preventScroll: true }), 350);
    } else {
      sheet.classList.remove('open');
      setTimeout(() => { if (!sheet.classList.contains('open')) sheet.hidden = true; }, reduced ? 0 : 650);
    }
  };
  burger.addEventListener('click', () => setOpen(burger.getAttribute('aria-expanded') !== 'true'));
  $$('a', sheet).forEach((a) => a.addEventListener('click', () => setOpen(false)));
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && menuOpen()) { setOpen(false); burger.focus(); } });
  matchMedia('(min-width: 1021px)').addEventListener('change', (e) => { if (e.matches && menuOpen()) setOpen(false); });
}

// Pointer spotlight on cards
if (matchMedia('(hover: hover)').matches) {
  $$('.spot').forEach((el) => el.addEventListener('pointermove', (e) => {
    const r = el.getBoundingClientRect();
    el.style.setProperty('--mx', e.clientX - r.left + 'px');
    el.style.setProperty('--my', e.clientY - r.top + 'px');
  }, { passive: true }));
}

// FAQ: category pills and search work together
const faqTools = $('[data-faq-tools]');
if (faqTools) {
  faqTools.hidden = false;
  const input = $('[data-faq-search]');
  const none = $('[data-faq-none]');
  let cat = 'all';
  const apply = () => {
    const q = (input?.value || '').trim().toLowerCase();
    let shown = 0;
    $$('details[data-cat]').forEach((d) => {
      const ok = (cat === 'all' || d.dataset.cat === cat) && (!q || d.textContent.toLowerCase().includes(q));
      d.hidden = !ok; if (ok) shown++;
    });
    if (none) none.hidden = shown > 0;
  };
  $('[data-pills]')?.addEventListener('click', (e) => {
    const b = e.target.closest('[data-cat]'); if (!b) return;
    cat = b.dataset.cat;
    $$('[data-cat]', faqTools).forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    apply();
  });
  input?.addEventListener('input', apply);
}

// Journey: first step on, plain list when motion is off
const journey = $('[data-journey]');
if (journey) {
  if (reduced) journey.classList.add('static'); else $('.panel', journey)?.classList.add('on');
}

// Agreement date tool (runs only in the browser, nothing is sent)
const calc = $('[data-calc]');
if (calc) {
  const input = $('[data-start]', calc), endEl = $('[data-end]', calc), leftEl = $('[data-left]', calc), datesEl = $('[data-dates]', calc);
  const prog = $('[data-prog]', calc), today = $('[data-today]', calc), line = $('.line', calc);
  const fmt = (d) => d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
  const addM = (d, m) => { const x = new Date(d.getFullYear(), d.getMonth() + m, d.getDate()); return x; };
  let endDate = null;
  const update = () => {
    if (!input.value) return;
    const [y, m, d] = input.value.split('-').map(Number);
    const start = new Date(y, m - 1, d);
    const yrs = +($('input[name=yrs]:checked', calc).value);
    const end = addM(start, yrs * 12); endDate = end;
    const marks = [start, addM(end, -6), addM(end, -3), addM(end, -1), end];
    endEl.textContent = fmt(end);
    datesEl.innerHTML = [[ '6 months before', marks[1]], ['3 months before', marks[2]], ['1 month before', marks[3]]].map(([l, dt]) => `<li><span>${l}</span><b>${fmt(dt)}</b></li>`).join('');
    const now = new Date(); now.setHours(0, 0, 0, 0);
    const days = Math.round((end - now) / 864e5);
    if (days > 0) {
      const yy = Math.floor(days / 365), mm = Math.floor((days % 365) / 30);
      leftEl.textContent = `${days.toLocaleString('en-GB')} days from today${yy || mm ? ` (about ${yy ? yy + (yy > 1 ? ' years' : ' year') : ''}${yy && mm ? ' and ' : ''}${mm ? mm + (mm > 1 ? ' months' : ' month') : ''})` : ''}.`;
    } else if (days === 0) leftEl.textContent = 'The agreement ends today.';
    else leftEl.textContent = `This agreement ended ${(-days).toLocaleString('en-GB')} days ago.`;
    // position on a schematic line: five equal stops
    let pos = 0;
    if (now >= end) pos = 100;
    else if (now > start) {
      for (let i = 0; i < 4; i++) if (now >= marks[i] && now < marks[i + 1]) pos = i * 25 + ((now - marks[i]) / (marks[i + 1] - marks[i])) * 25;
    }
    line.style.setProperty('--w', pos + '%'); line.style.setProperty('--t', pos + '%');
    prog.style.width = pos + '%'; today.style.left = pos + '%'; today.hidden = false;
  };
  calc.addEventListener('input', update); calc.addEventListener('change', update);
  update();
  const out = $('[data-copied]', calc);
  $('[data-copy]', calc).addEventListener('click', async () => {
    const text = `Hello, a quick reminder that your net metering agreement ends on ${fmt(endDate)}. If you would like to renew it or talk about your options, reply to this message and our team will help you.`;
    try { await navigator.clipboard.writeText(text); out.textContent = 'Copied. Paste it into WhatsApp.'; }
    catch { out.textContent = text; }
  });
}

// Visit tracking (listed on /privacy): page, referrer site, screen width, language, timezone, time on page,
// scroll depth, clicks on WhatsApp/call/form. No cookies, no IP stored. Skipped on the owner's trusted devices.
const track = (data) => {
  try {
    const body = JSON.stringify(data);
    if (!navigator.sendBeacon?.('/api/visit', new Blob([body], { type: 'application/json' })))
      fetch('/api/visit', { method: 'POST', body, headers: { 'content-type': 'application/json' }, keepalive: true }).catch(() => {});
  } catch {}
};
const path = location.pathname.replace(/\/$/, '') || '/';
const vid = Array.from(crypto.getRandomValues(new Uint8Array(8)), (b) => (b % 36).toString(36) + ((b >> 3) % 36).toString(36)).join('').slice(0, 16);
const own = /(?:^|; )sr_me=1/.test(document.cookie);
const landKey = 'sr_land';
const countVisit = () => {
  try {
    if (own || navigator.webdriver || location.protocol === 'file:') return;
    let landing = path, ref = '';
    try {
      landing = sessionStorage.getItem(landKey) || path; sessionStorage.setItem(landKey, landing);
      const r = document.referrer ? new URL(document.referrer).hostname.replace(/^www\./, '') : '';
      ref = r && r !== location.hostname ? r : (sessionStorage.getItem('sr_ref') || '');
      if (ref) sessionStorage.setItem('sr_ref', ref);
    } catch {}
    const q = new URLSearchParams(location.search);
    track({ t: 'pv', vid, path, landing, ref, utm: q.get('utm_source') || '', w: innerWidth, lang: navigator.language || '', tz: Intl.DateTimeFormat().resolvedOptions().timeZone || '' });
    const t0 = performance.now(); let maxScroll = 0, sent = false;
    const sc = () => { const h = document.documentElement.scrollHeight - innerHeight; maxScroll = Math.max(maxScroll, h > 0 ? Math.min(100, Math.round((scrollY / h) * 100)) : 100); };
    addEventListener('scroll', sc, { passive: true }); sc();
    const end = (force) => { if (sent || (!force && document.visibilityState === 'visible')) return; sent = true; sc(); track({ t: 'end', vid, dur: Math.round((performance.now() - t0) / 1000), scroll: maxScroll }); };
    document.addEventListener('visibilitychange', () => { end(); if (document.visibilityState === 'visible') sent = false; });
    addEventListener('pagehide', () => end(true));
    document.addEventListener('click', (e) => {
      const a = e.target.closest && e.target.closest('a[href]'); if (!a) return;
      const h = a.getAttribute('href') || '';
      if (/wa\.me|whatsapp/i.test(h)) track({ t: 'ev', vid, path, name: 'whatsapp' });
      else if (h.startsWith('tel:')) track({ t: 'ev', vid, path, name: 'call' });
    }, { capture: true });
    document.addEventListener('focusin', (e) => { if (e.target.closest && e.target.closest('form') && !window.__srForm) { window.__srForm = 1; track({ t: 'ev', vid, path, name: 'form_start' }); } }, { once: false });
    window.__srTrack = { vid, landing, ref };
  } catch {}
};
if (!own) { if ('requestIdleCallback' in window) requestIdleCallback(countVisit, { timeout: 3000 }); else setTimeout(countVisit, 1500); }

// Optional notice bar the owner switches on from the admin (holidays, new hours). Fixed position: no layout shift.
const showNotice = () => {
  fetch('/api/site').then((r) => (r.ok ? r.json() : null)).then((j) => {
    const n = j && j.n; if (!n || !n.t) return;
    const key = 'sr_notice_' + n.t.length + n.t.slice(0, 12);
    try { if (sessionStorage.getItem(key)) return; } catch {}
    const bar = document.createElement('div');
    bar.setAttribute('role', 'status');
    bar.style.cssText = 'position:fixed;left:50%;bottom:16px;z-index:60;width:min(640px,calc(100% - 24px));display:flex;gap:12px;align-items:center;justify-content:space-between;padding:12px 14px 12px 18px;border-radius:14px;background:#0f1a2e;color:#fff;font:500 14px/1.4 Geist,system-ui,sans-serif;box-shadow:0 18px 50px -12px rgba(0,0,0,.5);transform:translate(-50%,24px);opacity:0;transition:transform .5s cubic-bezier(.22,1,.36,1),opacity .4s';
    const t = document.createElement('span'); t.textContent = n.t; bar.append(t);
    if (n.l && /^(https:\/\/|\/)/.test(n.l)) { const a = document.createElement('a'); a.href = n.l; a.textContent = n.k || 'Open'; a.style.cssText = 'flex:none;color:#fff;background:#2f5bff;border-radius:9px;padding:7px 12px;font-weight:700;text-decoration:none'; if (n.l[0] !== '/') { a.target = '_blank'; a.rel = 'noopener'; } bar.append(a); }
    const x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', 'Dismiss'); x.textContent = '×'; x.style.cssText = 'flex:none;border:0;background:transparent;color:#fff;font-size:22px;line-height:1;cursor:pointer;padding:2px 6px';
    x.onclick = () => { bar.style.opacity = '0'; try { sessionStorage.setItem(key, '1'); } catch {} setTimeout(() => bar.remove(), 400); };
    bar.append(x); document.body.append(bar);
    requestAnimationFrame(() => { bar.style.transform = 'translate(-50%,0)'; bar.style.opacity = '1'; });
  }).catch(() => {});
};
if ('requestIdleCallback' in window) requestIdleCallback(showNotice, { timeout: 4000 }); else setTimeout(showNotice, 2500);

// Heavy motion layer, after the page has painted
// Weak devices, slow links and data-saver mode keep the light version of the page (everything still works)
const c = navigator.connection || {};
const lite = c.saveData || /(^|-)2g$/.test(c.effectiveType || '') || (navigator.deviceMemory && navigator.deviceMemory <= 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2);
const loadFx = () => lite ? null : import('./fx.js').then(() => document.querySelector('.field')?.classList.add('on')).catch(() => {});
// Start the motion layer on the first touch, scroll or key press (or after 5 s), so the first paint is never delayed
let fxStarted = false;
const startFx = () => { if (fxStarted) return; fxStarted = true; ['scroll', 'pointermove', 'touchstart', 'keydown', 'wheel'].forEach((t) => removeEventListener(t, startFx)); loadFx(); };
['scroll', 'pointermove', 'touchstart', 'keydown', 'wheel'].forEach((t) => addEventListener(t, startFx, { passive: true }));
setTimeout(startFx, 5000);
