// Quotation totals, price list sorting and CSV export.
const num = (v) => {
  if (v === null || v === undefined || v === '') return null;
  const n = Number(String(v).replace(/[,\s]|rs\.?/gi, ''));
  return Number.isFinite(n) && n >= 0 ? n : null;
};
export { num };
export const rs = (n) => (n === null || n === undefined ? '' : `Rs ${Math.round(n).toLocaleString('en-PK')}`);

export function quoteTotals(items, discount = 0) {
  let subtotal = 0;
  let missing = 0;
  for (const it of items) {
    const q = num(it.qty);
    const p = num(it.price);
    if (q === null || p === null) { missing++; continue; }
    subtotal += q * p;
  }
  const d = Math.min(num(discount) || 0, subtotal);
  return { subtotal, discount: d, total: subtotal - d, missing };
}

export function priceRows(items) {
  return items.map((it) => {
    const price = num(it.price);
    const watt = num(it.watt);
    let perWatt = num(it.per_watt);
    if (perWatt === null && price !== null && watt && it.category === 'Panel') perWatt = Math.round((price / watt) * 100) / 100;
    return { ...it, price, watt, perWatt };
  });
}

// Spreadsheet programs run text that starts with = + - @ as a formula, so those cells get a leading apostrophe
export function toCsv(rows) {
  const cell = (v) => {
    let s = v === null || v === undefined ? '' : String(v);
    if (/^[=+\-@\t\r]/.test(s)) s = `'${s}`;
    return /[",\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
  };
  return rows.map((row) => row.map(cell).join(',')).join('\r\n');
}
