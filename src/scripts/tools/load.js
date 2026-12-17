import { $, h, picker, ask, say, busy, formValues, printDoc, today, copy } from '../ui.js';
import { loadLetter } from '../../lib/bill.js';

const form = $('[data-app] form');
const out = $('[data-result]');
const status = $('[data-status]', form);
const photos = picker($('[data-picker=bill]', form));
const area = h('textarea', { rows: 24, 'aria-label': 'Application letter' });
const sheet = h('div', { class: 'panel' }, h('h2', null, 'Your letter'), h('p', { class: 'muted small' }, 'You can edit it here before printing.'), area,
  h('div', { class: 'row' }, h('button', { type: 'button', class: 'btn', onclick: () => printDoc(h('pre', null, area.value)) }, 'Print or save PDF'), h('button', { type: 'button', class: 'btn line', onclick: (e) => copy(e.target, area.value) }, 'Copy')));

function render() {
  const letter = loadLetter(formValues(form), today());
  if (!letter) { out.replaceChildren(h('div', { class: 'empty' }, h('p', null, 'Enter the new load or tick three phase. Your letter appears here.'))); return; }
  area.value = letter;
  if (!sheet.isConnected) out.replaceChildren(sheet);
}

$('[data-read]', form).addEventListener('click', async (e) => {
  const images = photos.get().map((data) => ({ label: 'bill', data }));
  if (!images.length) { say(status, 'Add a photo of the bill first.', 'warn'); return; }
  busy(e.target, true, 'Reading the bill');
  say(status, '');
  try {
    const d = await ask('bill', { images });
    const map = { disco: d.disco, reference: d.reference, name: d.name, address: d.address, tariff: d.tariff, load: d.load_kw };
    Object.entries(map).forEach(([k, v]) => { if (v !== null && v !== undefined && v !== '') form.elements[k].value = v; });
    if (d.phase === 'single') form.elements.wantThree.checked = true;
    say(status, d.phase === 'single' ? 'Filled in. This is a single phase connection, so the three phase box is ticked.' : 'Filled in. Check each box against the bill.', 'ok');
    render();
  } catch (err) { say(status, err.message, 'bad'); }
  finally { busy(e.target, false); }
});
form.addEventListener('input', render);
form.addEventListener('submit', (e) => e.preventDefault());
