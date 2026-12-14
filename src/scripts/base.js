// Every page: menu, owner's notice bar and the anonymous visit count described on /privacy.
import { h } from './ui.js';

document.querySelectorAll('.menu a').forEach((a) => a.addEventListener('click', () => a.closest('details')?.removeAttribute('open')));
addEventListener('keydown', (e) => { if (e.key === 'Escape') document.querySelector('.menu[open]')?.removeAttribute('open'); });

fetch('/api/site').then((r) => (r.ok ? r.json() : null)).then((d) => {
  if (!d?.n) return;
  const link = d.n.l && /^(https:\/\/|\/)/.test(d.n.l) ? h('a', { href: d.n.l }, d.n.k || 'More') : null;
  document.querySelector('[data-notice]')?.replaceChildren(h('p', { class: 'wrap' }, d.n.t, ' ', link));
}).catch(() => {});

const send = (data) => {
  try {
    const body = JSON.stringify(data);
    if (!navigator.sendBeacon?.('/api/visit', new Blob([body], { type: 'application/json' })))
      fetch('/api/visit', { method: 'POST', body, headers: { 'content-type': 'application/json' }, keepalive: true }).catch(() => {});
  } catch { /* ignore */ }
};
const path = location.pathname.replace(/\/$/, '') || '/';
const vid = Array.from(crypto.getRandomValues(new Uint8Array(8)), (b) => (b % 36).toString(36) + ((b >> 3) % 36).toString(36)).join('').slice(0, 16);
if (!/(?:^|; )sr_me=1/.test(document.cookie) && !navigator.webdriver && location.protocol !== 'file:') {
  let landing = path;
  let ref = '';
  try {
    landing = sessionStorage.getItem('sr_land') || path;
    sessionStorage.setItem('sr_land', landing);
    const r = document.referrer ? new URL(document.referrer).hostname.replace(/^www\./, '') : '';
    ref = r && r !== location.hostname ? r : (sessionStorage.getItem('sr_ref') || '');
    if (ref) sessionStorage.setItem('sr_ref', ref);
  } catch { /* storage blocked */ }
  const q = new URLSearchParams(location.search);
  send({ t: 'pv', vid, path, landing, ref, utm: q.get('utm_source') || '', w: innerWidth, lang: navigator.language || '', tz: Intl.DateTimeFormat().resolvedOptions().timeZone || '' });
  const t0 = performance.now();
  let maxScroll = 0;
  let sent = false;
  const measure = () => { const max = document.documentElement.scrollHeight - innerHeight; maxScroll = Math.max(maxScroll, max > 0 ? Math.min(100, Math.round((scrollY / max) * 100)) : 100); };
  addEventListener('scroll', measure, { passive: true });
  const end = () => { if (sent) return; sent = true; measure(); send({ t: 'end', vid, dur: Math.round((performance.now() - t0) / 1000), scroll: maxScroll }); };
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') end(); else sent = false; });
  addEventListener('pagehide', end);
  document.addEventListener('click', (e) => {
    const href = e.target.closest?.('a[href]')?.getAttribute('href') || '';
    const name = href.includes('wa.me') ? 'whatsapp' : href.startsWith('tel:') ? 'call' : '';
    if (name) send({ t: 'ev', name, path, vid });
  });
  document.addEventListener('focusin', (e) => {
    if (e.target.closest?.('.cform') && !document.body.dataset.formStarted) { document.body.dataset.formStarted = '1'; send({ t: 'ev', name: 'form_start', path, vid }); }
  });
}
