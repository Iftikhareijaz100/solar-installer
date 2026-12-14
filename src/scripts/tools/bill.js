import { $, h, picker, ask, say, busy, formValues, printDoc, today, copy } from '../ui.js';
import { checkBill, complaintLetter } from '../../lib/bill.js';

const form = $('[data-app] form');
const out = $('[data-result]');
const status = $('[data-status]', form);
const photos = picker($('[data-picker=bill]', form));
const ICON = { ok: '✓', bad: '✕', warn: '!' };
const NUMS = ['previous', 'present', 'multiplier', 'units', 'export_units', 'load_kw', 'arrears', 'amount', 'disco', 'month', 'reference', 'name', 'address'];
let ai = null;

function render() {
  const v = formValues(form);
  $('[data-solar]', form).hidden = !v.solar;
  const flags = checkBill(v, { solar: v.solar, systemKw: v.solar ? v.systemKw : null });
  if (!flags.length && !ai) return;
  const letter = complaintLetter(v, flags, today());
  const bad = flags.some((f) => f.level === 'bad');
  const warn = flags.some((f) => f.level === 'warn');
  const rtl = form.elements.lang.value === 'ur';
  const area = letter ? h('textarea', { rows: 16, 'aria-label': 'Correction letter', value: letter }) : null;
  const money = Number(String(v.amount).replace(/,/g, ''));
  out.replaceChildren(h('div', { class: 'plate' },
    h('div', { class: `plate-head ${bad ? 'fail' : warn ? 'warn' : 'pass'}` }, h('h2', null, bad ? 'Something does not add up' : warn ? 'Worth a closer look' : 'No problem found in these checks')),
    h('div', { class: 'plate-body' },
      v.amount || v.units ? h('dl', { class: 'specs' },
        v.amount ? h('div', null, h('dt', null, 'Amount payable'), h('dd', null, Number.isFinite(money) ? `Rs ${money.toLocaleString('en-PK')}` : v.amount)) : null,
        v.units ? h('div', null, h('dt', null, 'Units charged'), h('dd', null, v.units)) : null,
        v.export_units ? h('div', null, h('dt', null, 'Units exported'), h('dd', null, v.export_units)) : null,
        ai?.due ? h('div', null, h('dt', null, 'Due date'), h('dd', null, /^\d{4}-\d{2}-\d{2}$/.test(ai.due) ? new Date(`${ai.due}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : String(ai.due))) : null) : null,
      ai?.summary?.length ? h('div', { dir: rtl ? 'rtl' : 'ltr', lang: rtl ? 'ur' : 'en' }, h('h3', null, rtl ? 'بل کی وضاحت' : 'What your bill says'), ai.summary.slice(0, 7).map((s) => h('p', null, String(s)))) : null,
      flags.length ? h('ul', { class: 'checks' }, flags.map((f) => h('li', { class: f.level }, h('i', { 'aria-hidden': 'true' }, ICON[f.level]), h('div', null, h('b', null, f.title), h('span', null, f.detail))))) : h('p', { class: 'muted' }, 'Add the meter readings and units so they can be compared.'),
      ai?.charges?.length ? h('details', null, h('summary', null, 'Charges on the bill'), h('div', { class: 'tablewrap' }, h('table', null, h('tbody', null, ai.charges.slice(0, 30).map((c) => h('tr', null, h('td', null, String(c.label ?? '')), h('td', { class: 'num' }, String(c.amount ?? '')))))))) : null,
      letter ? h('div', { class: 'group' }, h('h3', null, 'Correction letter'), h('p', { class: 'muted small' }, 'Edit it if you like, then take it with a copy of the bill to your electricity office.'), area,
        h('div', { class: 'row' }, h('button', { type: 'button', class: 'btn sm', onclick: (e) => copy(e.target, area.value) }, 'Copy letter'), h('button', { type: 'button', class: 'btn sm line', onclick: () => printDoc(h('pre', null, area.value)) }, 'Print or save PDF'))) : null)));
}

$('[data-read]', form).addEventListener('click', async (e) => {
  const images = photos.get().map((data) => ({ label: 'bill', data }));
  if (!images.length) { say(status, 'Add a photo of the bill first.', 'warn'); return; }
  busy(e.target, true, 'Reading your bill');
  say(status, '');
  try {
    ai = await ask('bill', { images, lang: form.elements.lang.value });
    NUMS.forEach((k) => { form.elements[k].value = ai[k] ?? ''; });
    if (ai.import_units !== null && ai.import_units !== undefined) form.elements.units.value = ai.import_units;
    if (ai.export_units > 0) form.elements.solar.checked = true;
    $('[data-numbers]', form).open = true;
    say(status, 'Done. Compare the numbers with your bill and correct any that are wrong.', 'ok');
    render();
    if (matchMedia('(max-width: 920px)').matches) out.scrollIntoView({ block: 'start' });
  } catch (err) {
    $('[data-numbers]', form).open = true;
    say(status, err.message, 'bad');
  } finally { busy(e.target, false); }
});

form.addEventListener('input', (e) => { if (e.target.name !== 'lang') render(); });
form.addEventListener('submit', (e) => e.preventDefault());
