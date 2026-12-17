import { $, h, picker, ask, say, busy, formValues, printDoc, today } from '../ui.js';
import { checkSetup } from '../../lib/solar.js';

const form = $('[data-app] form');
const out = $('[data-result]');
const status = $('[data-status]', form);
const photos = ['panel', 'inverter', 'battery'].map((id) => [id, picker($(`[data-picker=${id}]`, form))]);
const ICON = { pass: '✓', fail: '✕', warn: '!', set: '⚙', skip: '?' };
const HEAD = { pass: 'Looks safe on these numbers', warn: 'Check before you install', fail: 'Do not connect it this way', incomplete: 'More numbers needed' };

// On a phone the result sits below the form, so keep the verdict in sight while typing
let inView = false;
const jump = h('button', { type: 'button', hidden: true, onclick: () => out.scrollIntoView({ block: 'start' }) });
document.body.append(jump);
new IntersectionObserver(([e]) => { inView = e.isIntersecting; jump.hidden = inView || !out.querySelector('.plate'); }, { rootMargin: '0px 0px -80px 0px' }).observe(out);

function read() {
  const v = formValues(form);
  const group = (p) => Object.fromEntries(Object.entries(v).filter(([k]) => k.startsWith(p)).map(([k, x]) => [k.slice(2), x]));
  return { panel: group('p_'), inverter: group('i_'), battery: group('b_'), series: v.series, strings: v.strings, mppts: v.mppts, tmin: v.tmin };
}

function specs(r) {
  const v = r.values;
  const range = v.minSeries && v.maxSeries !== undefined ? (v.maxSeries >= v.minSeries ? `${v.minSeries} to ${v.maxSeries}` : 'None fits') : v.maxSeries !== undefined ? `Up to ${v.maxSeries}` : null;
  return [
    ['Cold morning voltage', v.vocCold && `${v.vocCold} V`],
    ['Working voltage', v.vmp && `${v.vmp} V`],
    ['Short circuit current', v.isc && `${v.isc} A`],
    ['Panels in series that fit', range],
    ['Panel power', v.watts && `${(v.watts / 1000).toFixed(2)} kW`],
  ].filter(([, x]) => x);
}

const note = (r) => `Calculated from the numbers shown, with a coldest temperature of ${r.tmin} °C and a Voc change of ${r.coeff}% per °C${r.coeffPrinted ? '' : ' (assumed)'}. Confirm with the makers’ datasheets. Cables, breakers, earthing and shading are not checked.`;

function render() {
  const input = read();
  if (!Object.values(input.panel).some(Boolean) && !Object.values(input.inverter).some(Boolean)) {
    out.replaceChildren(h('div', { class: 'empty' }, h('p', null, 'Fill in the panel, inverter and panels in series. The result appears here as you type.')));
    jump.hidden = true;
    return;
  }
  const r = checkSetup(input);
  jump.textContent = `${HEAD[r.verdict]}. See details`;
  jump.className = `jump ${r.verdict}`;
  jump.hidden = inView;
  out.replaceChildren(h('div', { class: 'plate' },
    h('div', { class: `plate-head ${r.verdict}` }, h('h2', null, HEAD[r.verdict]), h('button', { type: 'button', class: 'btn sm line', onclick: () => print(r, input) }, 'Print or save PDF')),
    h('div', { class: 'plate-body' },
      specs(r).length ? h('dl', { class: 'specs' }, specs(r).map(([k, x]) => h('div', null, h('dt', null, k), h('dd', null, x)))) : null,
      h('ul', { class: 'checks' }, r.checks.map((c) => h('li', { class: c.status }, h('i', { 'aria-hidden': 'true' }, ICON[c.status]), h('div', null, h('b', null, c.title), h('span', null, c.detail))))),
      h('p', { class: 'muted small' }, note(r)))));
}

function print(r, input) {
  const word = { pass: 'OK', fail: 'Fails', warn: 'Warning', set: 'Setting', skip: 'Not checked' };
  const model = (id) => form.dataset[id] || 'not named';
  printDoc(
    h('div', { class: 'doc-head' }, h('div', null, h('h1', null, 'Solar design check'), h('p', null, HEAD[r.verdict])), h('p', null, today())),
    h('p', null, `Panel: ${model('panel')}. Inverter: ${model('inverter')}. ${input.series || '-'} panels in series, ${input.strings || 1} parallel per MPPT.`),
    h('table', null, h('tbody', null, specs(r).map(([k, x]) => h('tr', null, h('th', null, k), h('td', null, x))))),
    h('table', null, h('tbody', null, r.checks.map((c) => h('tr', null, h('td', null, word[c.status]), h('td', null, `${c.title}. ${c.detail}`))))),
    h('p', { class: 'fine' }, `${note(r)} Made with the free checker at solarrequests.com.`));
}

const set = (name, value) => { const f = form.elements[name]; if (f && value !== null && value !== undefined && value !== '') f.value = value; };

$('[data-read]', form).addEventListener('click', async (e) => {
  const images = photos.flatMap(([id, p]) => p.get().map((data) => ({ label: id, data })));
  if (!images.length) { say(status, 'Add at least one label photo first.', 'warn'); return; }
  busy(e.target, true, 'Reading the labels');
  say(status, '');
  try {
    const d = await ask('labels', { images });
    const models = {};
    let filled = 0;
    for (const [id, prefix] of [['panel', 'p_'], ['inverter', 'i_'], ['battery', 'b_']]) {
      if (!images.some((i) => i.label === id)) continue;
      for (const [k, v] of Object.entries(d[id] || {})) {
        if (v === null || v === '') continue;
        if (k === 'model') { models[id] = String(v).slice(0, 60); continue; }
        if (k === 'chem') { set('b_chem', v); continue; }
        if (form.elements[prefix + k] && Number.isFinite(Number(v))) { set(prefix + k, Math.abs(Number(v))); filled++; }
      }
    }
    Object.entries(models).forEach(([id, m]) => { form.dataset[id] = m; });
    say(status, filled ? `Filled ${filled} numbers. Compare them with the labels, then enter your design below.` : 'No numbers could be read. Try a sharper, closer photo or type them in.', filled ? 'ok' : 'warn');
    render();
  } catch (err) { say(status, err.message, 'bad'); }
  finally { busy(e.target, false); }
});

$('[data-example]', form).addEventListener('click', () => {
  const ex = { p_voc: 52.5, p_vmp: 44, p_isc: 14.1, p_imp: 13.3, p_watt: 585, p_maxsys: 1500, i_maxdc: 500, i_mpptmin: 90, i_mpptmax: 450, i_maxisc: 18, i_maximp: 15, i_maxpv: 7800, i_battmin: 40, i_battmax: 60, i_maxcharge: 120, b_chem: 'lithium', b_volt: 51.2, b_maxcharge: 50, series: 9 };
  Object.entries(ex).forEach(([k, v]) => { form.elements[k].value = v; });
  say(status, 'Example numbers filled in with one panel too many. Change panels in series to 8 and watch the result.', 'warn');
  render();
  if (matchMedia('(max-width: 920px)').matches) out.scrollIntoView({ block: 'start' });
});

form.addEventListener('input', render);
form.addEventListener('submit', (e) => e.preventDefault());
