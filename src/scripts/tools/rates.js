import { $, h, picker, ask, say, busy } from '../ui.js';
import { priceRows, toCsv } from '../../lib/money.js';

const form = $('[data-app] form');
const sheet = $('[data-result]');
const status = $('[data-status]', form);
const photos = picker($('[data-picker=rates]', form));
const COLS = [['supplier', 'Supplier'], ['brand', 'Brand'], ['model', 'Model'], ['perWatt', 'Rs/watt', true], ['price', 'Price (Rs)', true], ['watt', 'Watts', true], ['category', 'Type']];
let rows = [];
let sort = { key: 'category', dir: 1 };

function draw() {
  sheet.hidden = !rows.length;
  const cols = COLS.filter(([k]) => k !== 'supplier' || rows.some((r) => r.supplier));
  $('[data-head]', sheet).replaceChildren(...cols.map(([k, label, isNum]) => h('th', { class: isNum ? 'num' : null, 'aria-sort': sort.key === k ? (sort.dir > 0 ? 'ascending' : 'descending') : null },
    h('button', { type: 'button', onclick: () => { sort = { key: k, dir: sort.key === k ? -sort.dir : 1 }; draw(); } }, label))));
  const sorted = [...rows].sort((a, b) => {
    const x = a[sort.key];
    const y = b[sort.key];
    if (x === null || x === undefined || x === '') return 1;
    if (y === null || y === undefined || y === '') return -1;
    return (typeof x === 'number' ? x - y : String(x).localeCompare(String(y))) * sort.dir;
  });
  $('[data-rows]', sheet).replaceChildren(...sorted.map((r) => h('tr', null, cols.map(([k, , isNum]) => h('td', { class: isNum ? 'num' : null }, r[k] === null || r[k] === undefined ? '' : isNum && k === 'price' ? r[k].toLocaleString('en-PK') : String(r[k]))))));
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const images = photos.get().map((data) => ({ label: 'price list', data }));
  if (!images.length) { say(status, 'Add a photo of the price list first.', 'warn'); return; }
  const btn = $('button[type=submit]', form);
  busy(btn, true, 'Reading the list');
  say(status, '');
  try {
    const d = await ask('rates', { images });
    const supplier = form.elements.supplier.value.trim();
    const found = priceRows((Array.isArray(d.items) ? d.items : []).slice(0, 80)).map((r) => ({ ...r, supplier }));
    rows = rows.concat(found);
    if (found.length) photos.clear();
    say(status, found.length ? `Added ${found.length} rows${d.date ? `. List dated ${d.date}` : ''}.` : 'No prices found. Take a sharper, straighter photo.', found.length ? 'ok' : 'warn');
    draw();
    if (found.length) sheet.scrollIntoView({ block: 'start' });
  } catch (err) { say(status, err.message, 'bad'); }
  finally { busy(btn, false); }
});

$('[data-csv]', sheet).addEventListener('click', () => {
  const csv = toCsv([COLS.map(([, l]) => l), ...rows.map((r) => COLS.map(([k]) => r[k]))]);
  const a = h('a', { href: URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' })), download: 'solar-price-list.csv' });
  document.body.append(a);
  a.click();
  a.remove();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
});
$('[data-clear]', sheet).addEventListener('click', () => { rows = []; draw(); say(status, ''); });
