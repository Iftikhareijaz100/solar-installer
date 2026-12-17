import { $, $$, h, ask, say, busy, remember, formValues, printDoc, today, copy } from '../ui.js';
import { quoteTotals, num, rs } from '../../lib/money.js';

const app = $('[data-app]');
const form = $('form', app);
const sheet = $('[data-quote]', app);
const body = $('[data-lines]', sheet);
const status = $('[data-status]', form);
remember(app, 'sr_company');
if (form.elements.co_name.value) $('[data-company]', form).open = false;

const cell = (label, child, cls) => h('td', { 'data-l': label, class: cls }, child);
function addLine(item = {}) {
  const input = (name, value, mode, label) => h('input', { 'data-f': name, value: value ?? '', inputmode: mode, 'aria-label': label });
  const row = h('tr', null,
    cell('Item', input('name', item.name, 'text', 'Item'), 'full'),
    cell('Qty', input('qty', item.qty ?? 1, 'decimal', 'Quantity')),
    cell('Unit', input('unit', item.unit ?? 'pc', 'text', 'Unit')),
    cell('Price each (Rs)', input('price', item.price ?? '', 'decimal', 'Price each')),
    cell('Amount', h('span', { 'data-amount': true }), 'num'),
    h('td', null, h('button', { type: 'button', class: 'x', 'aria-label': 'Remove line', onclick: () => { row.remove(); total(); } }, '×')));
  body.append(row);
}
const lines = () => $$('tr', body).map((tr) => Object.fromEntries($$('[data-f]', tr).map((i) => [i.dataset.f, i.value.trim()]))).filter((l) => l.name || l.price);

function total() {
  $$('tr', body).forEach((tr) => {
    const q = num($('[data-f=qty]', tr).value);
    const p = num($('[data-f=price]', tr).value);
    $('[data-amount]', tr).textContent = q !== null && p !== null ? rs(q * p) : '';
  });
  const t = quoteTotals(lines(), sheet.querySelector('[name=discount]').value);
  $('[data-total]', sheet).textContent = rs(t.total);
  say($('[data-missing]', sheet), t.missing ? `${t.missing} line${t.missing > 1 ? 's have' : ' has'} no price and is not in the total.` : '', 'warn');
  return t;
}

function open(d = {}) {
  sheet.hidden = false;
  body.replaceChildren();
  (d.items?.length ? d.items.slice(0, 40) : [{}]).forEach(addLine);
  const set = (n, v) => { sheet.querySelector(`[name=${n}]`).value = v ?? ''; };
  set('customer', d.customer); set('city', d.city); set('kw', d.kw);
  const now = new Date();
  set('number', `Q-${now.toISOString().slice(2, 10).replace(/-/g, '')}-${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}`);
  total();
  sheet.scrollIntoView({ block: 'start' });
}

$('[data-make]', form).addEventListener('click', async (e) => {
  const note = form.elements.note.value.trim();
  if (note.length < 10) { say(status, 'Describe the job first.', 'warn'); return; }
  const rates = form.elements.rates.value.trim();
  busy(e.target, true, 'Making the quotation');
  say(status, '');
  try {
    const d = await ask('quote', { text: rates ? `${note}\n\nMy rate list:\n${rates}` : note });
    open(d);
    say(status, 'Done. Check every line and price below.', 'ok');
  } catch (err) { say(status, err.message, 'bad'); }
  finally { busy(e.target, false); }
});
$('[data-blank]', form).addEventListener('click', () => open());
$('[data-add]', sheet).addEventListener('click', () => { addLine(); total(); });
sheet.addEventListener('input', total);
form.addEventListener('submit', (e) => e.preventDefault());

const data = () => {
  const c = formValues(form);
  const q = formValues(sheet);
  return { c, q, items: lines(), t: total() };
};

$('[data-print]', sheet).addEventListener('click', () => {
  const { c, q, items, t } = data();
  printDoc(
    h('div', { class: 'doc-head' },
      h('div', null, h('h1', null, c.co_name || 'Solar quotation'), h('p', null, [c.co_address, c.co_phone].filter(Boolean).join(', '))),
      h('div', null, h('h2', null, 'Quotation'), h('p', null, q.number), h('p', null, today()))),
    h('p', null, `For: ${[q.customer, q.city].filter(Boolean).join(', ') || '-'}${q.kw ? `. System size: ${q.kw} kW` : ''}`),
    h('table', null,
      h('thead', null, h('tr', null, ['#', 'Item', 'Qty', 'Unit', 'Price each', 'Amount'].map((x) => h('th', null, x)))),
      h('tbody', null, items.map((l, i) => {
        const p = num(l.price);
        const n = num(l.qty);
        return h('tr', null, [i + 1, l.name, l.qty, l.unit, p === null ? '' : rs(p), p === null || n === null ? 'To be confirmed' : rs(p * n)].map((x) => h('td', null, String(x))));
      })),
      h('tfoot', null,
        t.discount ? h('tr', null, h('th', { colspan: 5 }, 'Discount'), h('td', null, `- ${rs(t.discount)}`)) : null,
        h('tr', null, h('th', { colspan: 5 }, t.missing ? 'Total of priced items' : 'Total'), h('th', null, rs(t.total))))),
    q.terms ? h('div', null, h('h2', null, 'Terms'), h('pre', null, q.terms)) : null,
    h('div', { class: 'sign' }, h('span', null, `For ${c.co_name || 'the installer'}`), h('span', null, 'Customer')));
});

$('[data-copy]', sheet).addEventListener('click', (e) => {
  const { c, q, items, t } = data();
  const text = [
    `${c.co_name || 'Solar quotation'}: quotation ${q.number}`,
    q.customer ? `For ${q.customer}${q.kw ? `, ${q.kw} kW system` : ''}` : q.kw ? `${q.kw} kW system` : '',
    '',
    ...items.map((l) => `- ${l.name} x ${l.qty} ${l.unit}`),
    '',
    `${t.missing ? 'Total of priced items' : 'Total'}: ${rs(t.total)}`,
    q.terms,
    c.co_phone ? `Contact: ${c.co_phone}` : '',
  ].filter((l, i) => l !== '' || i === 2).join('\n');
  copy(e.target, text);
});
