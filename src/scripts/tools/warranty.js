import { $, $$, h, picker, ask, say, busy, remember, formValues, printDoc, today } from '../ui.js';

const form = $('[data-app] form');
const body = $('[data-lines]', form);
const table = $('[data-table]', form);
const status = $('[data-status]', form);
const photos = picker($('[data-picker=serials]', form));
remember(form, 'sr_company');
if (form.elements.co_name.value) $('[data-company]', form).open = false;
const now = new Date();
form.elements.date.value = new Date(now - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10);

function addLine(item = {}) {
  const input = (f, label) => h('input', { 'data-f': f, value: item[f] ?? '', 'aria-label': label, maxlength: 60, autocapitalize: f === 'serial' ? 'characters' : null, spellcheck: 'false' });
  const type = h('select', { 'data-f': 'type', 'aria-label': 'Item' }, ['Panel', 'Inverter', 'Battery', 'Other'].map((t) => h('option', null, t)));
  type.value = ['Panel', 'Inverter', 'Battery', 'Other'].includes(item.type) ? item.type : 'Panel';
  const row = h('tr', null,
    h('td', { 'data-l': 'Item' }, type),
    h('td', { 'data-l': 'Brand' }, input('brand', 'Brand')),
    h('td', { 'data-l': 'Model' }, input('model', 'Model')),
    h('td', { 'data-l': 'Serial number', class: 'full' }, input('serial', 'Serial number')),
    h('td', null, h('button', { type: 'button', class: 'x', 'aria-label': 'Remove line', onclick: () => { row.remove(); table.hidden = !body.children.length; } }, '×')));
  body.append(row);
  table.hidden = false;
}
const lines = () => $$('tr', body).map((tr) => Object.fromEntries($$('[data-f]', tr).map((i) => [i.dataset.f, i.value.trim()]))).filter((l) => l.serial || l.model || l.brand);

$('[data-add]', form).addEventListener('click', () => addLine());
$('[data-read]', form).addEventListener('click', async (e) => {
  const images = photos.get().map((data) => ({ label: 'serial label', data }));
  if (!images.length) { say(status, 'Add a photo of a serial label first.', 'warn'); return; }
  busy(e.target, true, 'Reading serial numbers');
  say(status, '');
  try {
    const d = await ask('serials', { images });
    const found = Array.isArray(d.items) ? d.items.slice(0, 60) : [];
    const have = new Set(lines().map((l) => l.serial));
    const fresh = found.filter((i) => !i.serial || !have.has(String(i.serial)));
    fresh.forEach(addLine);
    if (fresh.length) photos.clear();
    say(status, fresh.length ? `Added ${fresh.length}. Compare each serial number with its label.` : 'No new serial number found. Take a closer, sharper photo.', fresh.length ? 'ok' : 'warn');
  } catch (err) { say(status, err.message, 'bad'); }
  finally { busy(e.target, false); }
});

$('[data-print]', form).addEventListener('click', () => {
  const v = formValues(form);
  const items = lines();
  const note = $('[data-print-status]', form);
  if (!v.customer || !items.length) { say(note, 'Add the customer’s name and at least one item first.', 'warn'); return; }
  say(note, '');
  const periods = [['Installation work', v.w_work], ['Panels', v.w_panel], ['Inverter', v.w_inverter], ['Battery', v.w_battery]].filter(([, y]) => y);
  const date = v.date ? new Date(`${v.date}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }) : today();
  printDoc(
    h('div', { class: 'doc-head' },
      h('div', null, h('h1', null, v.co_name || 'Installer'), h('p', null, [v.co_address, v.co_phone].filter(Boolean).join(', '))),
      h('div', null, h('h2', null, 'Warranty card'), h('p', null, `Installed ${date}`))),
    h('p', null, `Customer: ${[v.customer, v.phone, v.address].filter(Boolean).join(', ')}`),
    h('table', null,
      h('thead', null, h('tr', null, ['Item', 'Brand', 'Model', 'Serial number'].map((x) => h('th', null, x)))),
      h('tbody', null, items.map((l) => h('tr', null, [l.type, l.brand, l.model, l.serial].map((x) => h('td', null, x)))))),
    periods.length ? h('table', null, h('tbody', null, periods.map(([k, y]) => h('tr', null, h('th', null, k), h('td', null, `${y} year${Number(y) === 1 ? '' : 's'} from the installation date`))))) : null,
    v.conditions ? h('div', null, h('h2', null, 'Conditions'), h('pre', null, v.conditions)) : null,
    h('p', { class: 'fine' }, 'This card is the installer’s record and promise. Equipment warranties from the makers follow the makers’ own terms.'),
    h('div', { class: 'sign' }, h('span', null, `For ${v.co_name || 'the installer'}`), h('span', null, 'Customer')));
});
form.addEventListener('submit', (e) => e.preventDefault());
