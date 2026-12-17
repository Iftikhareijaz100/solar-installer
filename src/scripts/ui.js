import { svg, iconFor } from './icons.js';
// Small shared helpers for the tools. Text from the AI or from the visitor is only ever added as text, never as HTML.
export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];

export function h(tag, attrs, ...kids) {
  const el = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs || {})) {
    if (v === null || v === undefined || v === false) continue;
    if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
    else if (k === 'value') el.value = v;
    else el.setAttribute(k, v === true ? '' : v);
  }
  for (const kid of kids.flat()) if (kid !== null && kid !== undefined && kid !== false) el.append(kid);
  return el;
}

export const today = () => new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

export function say(el, text, kind = '') {
  if (!el) return;
  el.textContent = text || '';
  el.className = `msg ${kind}`.trim();
}

export function busy(btn, on, label) {
  if (on) { btn.dataset.label = btn.textContent; btn.textContent = label; }
  else if (btn.dataset.label) btn.textContent = btn.dataset.label;
  btn.classList.toggle('busy', on);
  btn.disabled = on;
  btn.closest('.panel')?.classList.toggle('reading', on);
}

export function store(key, value) {
  try {
    if (value === undefined) return JSON.parse(localStorage.getItem(key));
    localStorage.setItem(key, JSON.stringify(value));
  } catch { /* private mode or blocked storage: the tool still works */ }
  return null;
}

// Keeps fields such as the company name filled in on this device for next time
export function remember(root, key) {
  const saved = store(key) || {};
  $$('[data-keep]', root).forEach((f) => {
    if (saved[f.name] !== undefined) f.value = saved[f.name];
    f.addEventListener('input', () => { const s = store(key) || {}; s[f.name] = f.value; store(key, s); });
  });
}

export const formValues = (root) => Object.fromEntries($$('input[name], select[name], textarea[name]', root).map((f) => [f.name, f.type === 'checkbox' ? f.checked : f.value.trim()]));

// ---------- photos
const readAsDataUrl = (file) => new Promise((res, rej) => { const r = new FileReader(); r.onload = () => res(r.result); r.onerror = rej; r.readAsDataURL(file); });
async function decode(file) {
  try { return await createImageBitmap(file, { imageOrientation: 'from-image' }); }
  catch {
    const img = new Image();
    img.src = await readAsDataUrl(file);
    await img.decode();
    return img;
  }
}
export async function shrink(file, max = 1600) {
  const img = await decode(file);
  for (const [size, q] of [[max, 0.84], [1280, 0.74], [1000, 0.7]]) {
    const k = Math.min(1, size / Math.max(img.width, img.height));
    const c = document.createElement('canvas');
    c.width = Math.round(img.width * k);
    c.height = Math.round(img.height * k);
    const g = c.getContext('2d');
    g.fillStyle = '#fff';
    g.fillRect(0, 0, c.width, c.height);
    g.drawImage(img, 0, 0, c.width, c.height);
    const url = c.toDataURL('image/jpeg', q);
    if (url.length < 900000) return url;
    if (size === 1000) return url;
  }
  return '';
}

export function picker(root) {
  const input = $('input[type=file]', root);
  const list = $('.thumbs', root);
  const note = $('[data-picker-note]', root);
  const max = Number(root.dataset.max || 1);
  let photos = [];
  const draw = () => {
    list.replaceChildren(...photos.map((url, i) => h('li', null,
      h('img', { src: url, alt: `Photo ${i + 1}` }),
      h('button', { type: 'button', 'aria-label': `Remove photo ${i + 1}`, onclick: () => { photos.splice(i, 1); draw(); } }, '×'))));
  };
  const add = async (files) => {
    say(note, '');
    for (const file of files) {
      if (!file.type.startsWith('image/')) { say(note, 'Choose a photo file.', 'bad'); continue; }
      try {
        const url = await shrink(file);
        if (max === 1) photos = [url]; else if (photos.length < max) photos.push(url); else say(note, `Up to ${max} photos.`, 'warn');
      } catch { say(note, 'This photo could not be opened. Take a new one or choose a JPG.', 'bad'); }
    }
    draw();
  };
  input.addEventListener('change', async () => { await add([...input.files]); input.value = ''; });
  const drop = $('.drop', root);
  ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', (e) => add([...e.dataTransfer.files]));
  return { get: () => photos, clear: () => { photos = []; draw(); } };
}

// ---------- the AI reader
export async function ask(task, { images = [], text = '', lang = 'en' } = {}) {
  if (images.reduce((n, i) => n + i.data.length, 0) > 6500000) throw new Error('Those photos are too large together. Use fewer photos.');
  let res;
  try {
    res = await fetch('/api/tool', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-SR-Tool': '1' }, body: JSON.stringify({ task, images, text, lang }) });
  } catch { throw new Error('No connection. Check your internet and try again.'); }
  const data = await res.json().catch(() => null);
  if (!res.ok || !data?.ok) throw new Error(data?.error || 'The photo reader is not available right now. You can still type the details yourself.');
  track('calc', task);
  return data.data;
}

// ---------- tracking, copy, print
export function track(name, label) {
  try {
    const path = location.pathname.replace(/\/$/, '') || '/';
    if (navigator.webdriver || /(?:^|; )sr_me=1/.test(document.cookie)) return;
    navigator.sendBeacon?.('/api/visit', new Blob([JSON.stringify({ t: 'ev', name, path, label })], { type: 'application/json' }));
  } catch { /* counting never matters more than the tool */ }
}

export async function copy(btn, text) {
  const label = btn.textContent;
  try { await navigator.clipboard.writeText(text); btn.textContent = 'Copied'; }
  catch { btn.textContent = 'Could not copy'; }
  setTimeout(() => { btn.textContent = label; }, 2000);
}

export function printDoc(...nodes) {
  $('.print-root')?.remove();
  const root = h('div', { class: 'print-root' }, h('div', { class: 'doc' }, ...nodes));
  document.body.append(root);
  document.body.classList.add('printing');
  addEventListener('afterprint', () => { document.body.classList.remove('printing'); root.remove(); }, { once: true });
  setTimeout(() => window.print(), 50);
}


// Long forms: fold-able step blocks with a "filled" counter (display only, never changes any value)
export function stepCards(root = document) {
  root.querySelectorAll('.panel fieldset.group').forEach((fs) => {
    const lg = fs.querySelector(':scope > legend');
    if (!lg || lg.dataset.sc) return;
    lg.dataset.sc = '1'; lg.tabIndex = 0; lg.setAttribute('role', 'button');
    const cnt = document.createElement('span'); cnt.className = 'cnt';
    const tg = document.createElement('span'); tg.className = 'tg'; tg.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
    lg.append(cnt, tg);
    const fields = () => [...fs.querySelectorAll('input:not([type=checkbox]):not([type=hidden]), select')];
    const upd = () => { const f = fields(); if (!f.length) { cnt.remove(); return; } const n = f.filter((i) => String(i.value).trim() !== '').length; cnt.textContent = n + ' of ' + f.length; cnt.classList.toggle('full', n === f.length); };
    const toggle = () => { const s = fs.classList.toggle('shut'); lg.setAttribute('aria-expanded', String(!s)); };
    lg.setAttribute('aria-expanded', 'true');
    lg.addEventListener('click', toggle);
    lg.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
    fs.addEventListener('input', upd); fs.addEventListener('change', upd);
    new MutationObserver(upd).observe(fs, { attributes: true, subtree: true, attributeFilter: ['value'] });
    upd(); setInterval(upd, 1200);
  });
}
if (typeof document !== 'undefined') { const go = () => stepCards(); document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', go) : go(); }


// ---------- polish: icons, units, hints, counts, reveals (display only, never changes a value or a calculation)
const TIPS = {
  p_voc: 'Open-circuit voltage: the highest the panel gives with nothing connected. Printed on the panel label.',
  p_vmp: 'Voltage at maximum power. Printed on the panel label.',
  p_isc: 'Short-circuit current. Printed on the panel label.',
  p_imp: 'Current at maximum power. Printed on the panel label.',
  p_watt: 'Rated power of one panel.',
  p_maxsys: 'The highest system voltage the panel is certified for.',
  p_coeff: 'How much Voc rises as it gets colder. It is on the datasheet. Many panels are about 0.25 to 0.30.',
  i_maxdc: 'The highest DC voltage the inverter can take. Never go above it, even on the coldest morning.',
  i_mpptmin: 'The bottom of the voltage range where the inverter tracks the panels.',
  i_mpptmax: 'The top of the voltage range where the inverter tracks the panels.',
  i_maxisc: 'The largest short-circuit current one MPPT input is built for.',
  i_maximp: 'The largest working current one MPPT input can use.',
  i_maxpv: 'The most panel power the inverter accepts in total.',
  i_battmin: 'Lowest battery voltage the inverter works with.',
  i_battmax: 'Highest battery voltage the inverter works with.',
  i_maxcharge: 'The most charging current the inverter can give the battery.',
  b_volt: 'Nominal voltage of the battery bank.',
  b_maxcharge: 'The most charging current the battery maker allows.',
  b_chargev: 'The charging voltage the battery maker recommends.',
  series: 'How many panels are wired one after another in a single string.',
  strings: 'How many strings are joined side by side on one MPPT input.',
  mppts: 'How many MPPT inputs of the inverter you are using.',
  tmin: 'The coldest morning at the site. 0 °C suits most of the plains.',
};
function decorate(root = document) {
  // heading icons
  root.querySelectorAll('.panel .group > h2, .panel .group > h3, .panel fieldset.group > legend, .panel details > summary').forEach((hd) => {
    if (hd.querySelector('.gi')) return;
    const i = document.createElement('span'); i.className = 'gi'; i.setAttribute('aria-hidden', 'true'); i.innerHTML = svg(iconFor(hd.textContent), 18);
    hd.prepend(i);
  });
  // units go inside the box, the label stays short
  root.querySelectorAll('.panel .field').forEach((f) => {
    if (f.dataset.pl) return; f.dataset.pl = '1';
    const input = f.querySelector(':scope > input:not([type=checkbox]):not([type=date]):not([type=hidden])');
    const lab = f.querySelector(':scope > span');
    if (!lab) return;
    const m = lab.textContent.match(/^(.*?)\s*\(([^()]{1,8})\)\s*$/);
    if (m && input) {
      lab.textContent = m[1];
      const w = document.createElement('div'); w.className = 'inp';
      input.replaceWith(w); w.append(input);
      const u = document.createElement('em'); u.className = 'u'; u.textContent = m[2]; w.append(u);
    }
    const tip = input && TIPS[input.name];
    if (tip) {
      const b = document.createElement('button'); b.type = 'button'; b.className = 'tip'; b.dataset.tip = tip; b.setAttribute('aria-label', 'What is this? ' + tip); b.innerHTML = svg('info', 15);
      lab.append(b);
    }
  });
}
function countUp(el) {
  const m = el.textContent.trim().match(/^(-?\d[\d,]*(?:\.\d+)?)(.*)$/);
  if (!m || / to /.test(el.textContent)) return;
  const end = parseFloat(m[1].replace(/,/g, '')); const dec = (m[1].split('.')[1] || '').length; const rest = m[2];
  if (!isFinite(end) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  const t0 = performance.now(), dur = 700;
  const step = (t) => { const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3); el.textContent = (end * e).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + rest; if (k < 1) requestAnimationFrame(step); else el.textContent = m[1] + rest; };
  requestAnimationFrame(step);
}
function watch() {
  const out = document.querySelectorAll('[data-result]');
  out.forEach((o) => new MutationObserver((ms) => { for (const m of ms) for (const n of m.addedNodes) if (n.nodeType === 1) n.querySelectorAll?.('.specs dd').forEach(countUp); if (!o.querySelector('.plate')) return; }).observe(o, { childList: true }));
  const io = 'IntersectionObserver' in window ? new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' }) : null;
  document.querySelectorAll('.tp .how, .tp .more li, .tp .lead, .tp .faq details').forEach((el) => { if (io) { el.classList.add('rv'); io.observe(el); } });
}
if (typeof document !== 'undefined') {
  const go = () => { decorate(); watch(); };
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', go) : go();
}
