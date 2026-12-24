// Monthly net billing arithmetic (NEPRA Prosumer Regulations 2026, regulation 14):
// imported units are billed at the customer's tariff, exported units are credited at the energy purchase price.
export const DAYS = 30;
export const BATTERY_KEEP = 0.9; // share of stored energy that comes back out

const num = (v) => {
  if (v === null || v === undefined || String(v).trim() === '') return null;
  const n = Number(String(v).replace(/[,\s]/g, ''));
  return Number.isFinite(n) && n >= 0 ? n : null;
};

export function netBilling(input) {
  const d = Object.fromEntries(['kw', 'load', 'perKw', 'use', 'dayShare', 'rate', 'buyback'].map((k) => [k, num(input[k])]));
  const battery = num(input.battery) || 0;
  const missing = ['kw', 'perKw', 'use', 'dayShare', 'rate', 'buyback'].filter((k) => d[k] === null);
  const notes = [];
  if (input.phase === 'single') notes.push({ level: 'bad', id: 'phase', title: 'Single phase cannot apply', detail: 'Net billing is open to three-phase 400V or 11kV consumers. The connection has to be changed first.' });
  if (d.kw !== null && d.load !== null && d.kw > d.load) notes.push({ level: 'bad', id: 'load', title: 'System is larger than the sanctioned load', detail: `${d.kw} kW against ${d.load} kW. The system must be smaller, or the load extended first.` });
  if (missing.length) return { missing, notes };

  const share = Math.min(100, d.dayShare) / 100;
  const made = d.kw * d.perKw * DAYS;
  const direct = Math.min(made, d.use * share);
  const spare = made - direct;
  const stillNeeded = d.use - direct;
  // The battery fills from spare solar and is emptied into the evening's use
  const stored = Math.min(spare, battery * DAYS, stillNeeded / BATTERY_KEEP);
  const fromBattery = stored * BATTERY_KEEP;
  const exported = spare - stored;
  const imported = Math.max(0, stillNeeded - fromBattery);
  const importCost = imported * d.rate;
  const credit = exported * d.buyback;
  const net = importCost - credit;
  return { missing, notes, made, direct, fromBattery, exported, imported, importCost, credit, net, before: d.use * d.rate, ratio: d.buyback > 0 ? d.rate / d.buyback : null };
}
