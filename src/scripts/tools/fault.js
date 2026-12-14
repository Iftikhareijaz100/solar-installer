import { $, h, picker, ask, say, busy, printDoc } from '../ui.js';

const form = $('[data-app] form');
const out = $('[data-result]');
const status = $('[data-status]', form);
const photos = picker($('[data-picker=fault]', form));
const list = (v) => (Array.isArray(v) ? v.slice(0, 8).map(String) : []);

function render(d, lang) {
  const ur = lang === 'ur';
  const head = ur ? { causes: 'عام وجوہات', checks: 'محفوظ طریقے سے دیکھیں' } : { causes: 'Usual causes', checks: 'Safe things to check' };
  const block = (title, items) => (items.length ? h('div', null, h('h3', null, title), h('ul', { style: 'padding-inline-start:1.2rem' }, items.map((i) => h('li', null, i)))) : null);
  const content = () => h('div', { dir: ur ? 'rtl' : 'ltr', lang: ur ? 'ur' : 'en', style: 'display:grid;gap:1rem' },
    h('p', null, String(d.meaning || '')), block(head.causes, list(d.causes)), block(head.checks, list(d.checks)));
  const title = [d.brand, d.code].filter(Boolean).join(' ') || 'Your error';
  out.replaceChildren(h('div', { class: 'plate' },
    h('div', { class: `plate-head ${d.danger ? 'fail' : ''}` }, h('h2', null, title), h('button', { type: 'button', class: 'btn sm line', onclick: () => printDoc(h('h1', null, title), content()) }, 'Print or save PDF')),
    h('div', { class: 'plate-body' },
      d.danger ? h('p', { class: 'msg bad' }, 'This can be dangerous. Do not touch the system. Call a qualified technician now.') : null,
      d.confidence !== 'high' ? h('p', { class: 'msg warn' }, 'This code is not certain for this brand. Compare it with the manual before acting.') : null,
      content(),
      h('p', { class: 'muted small' }, 'Written by AI and can be wrong. The inverter’s manual and a qualified technician come first. Never open the inverter or touch solar wiring.'))));
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const images = photos.get().map((data) => ({ label: 'inverter screen', data }));
  const brand = form.elements.brand.value.trim();
  const what = form.elements.what.value.trim();
  if (!images.length && !what) { say(status, 'Add a photo of the screen or type the code.', 'warn'); return; }
  const btn = $('button[type=submit]', form);
  busy(btn, true, 'Looking it up');
  say(status, '');
  try {
    const lang = form.elements.lang.value;
    render(await ask('fault', { images, lang, text: `${brand ? `Inverter: ${brand}\n` : ''}${what}` }), lang);
    if (matchMedia('(max-width: 920px)').matches) out.scrollIntoView({ block: 'start' });
  } catch (err) { say(status, err.message, 'bad'); }
  finally { busy(btn, false); }
});
