import test from 'node:test';
import assert from 'node:assert/strict';
import { checkSetup } from '../src/lib/solar.js';
import { checkBill, complaintLetter, loadLetter } from '../src/lib/bill.js';
import { netBilling } from '../src/lib/netbilling.js';
import { quoteTotals, priceRows, toCsv } from '../src/lib/money.js';

const panel = { watt: 585, voc: 52.5, vmp: 44, isc: 14.1, imp: 13.3, maxsys: 1500 };
const inverter = { maxdc: 500, mpptmin: 90, mpptmax: 450, maxisc: 18, maximp: 15, maxpv: 7800, battmin: 40, battmax: 60, maxcharge: 120 };
const base = { panel, inverter, series: 8, strings: 1, mppts: 1, tmin: 0 };
const by = (res, id) => res.checks.find((c) => c.id === id);

test('a sound string passes and gives a safe panel range', () => {
  const res = checkSetup(base);
  assert.equal(res.verdict, 'pass');
  assert.equal(res.values.vocCold, 452);
  assert.equal(res.values.maxSeries, 8);
  assert.equal(res.values.minSeries, 3);
});
test('one panel too many fails on cold voltage even though 25 °C voltage is under the limit', () => {
  const res = checkSetup({ ...base, series: 9 });
  assert.ok(52.5 * 9 < 500);
  assert.equal(by(res, 'maxdc').status, 'fail');
  assert.equal(res.verdict, 'fail');
});
test('too few panels fails the MPPT minimum', () => {
  assert.equal(by(checkSetup({ ...base, series: 2 }), 'mpptmin').status, 'fail');
});
test('parallel strings above the short circuit limit fail', () => {
  assert.equal(by(checkSetup({ ...base, strings: 2 }), 'isc').status, 'fail');
});
test('missing values never give a clean pass', () => {
  assert.equal(checkSetup({ ...base, inverter: { maxdc: 500 } }).verdict, 'incomplete');
  assert.equal(checkSetup({}).verdict, 'incomplete');
});
test('a printed temperature coefficient is used, nonsense is ignored', () => {
  assert.equal(checkSetup({ ...base, panel: { ...panel, coeff: -0.25 } }).coeff, 0.25);
  assert.equal(checkSetup({ ...base, panel: { ...panel, coeff: -131 } }).coeff, 0.3);
});
test('a 51.2 V battery matches a 48 V inverter, a 25.6 V one does not', () => {
  const nominal = { ...inverter, battmin: 48, battmax: 48 };
  const ok = checkSetup({ ...base, inverter: nominal, battery: { volt: 51.2, maxcharge: 50, chem: 'lithium' } });
  assert.equal(by(ok, 'battv').status, 'pass');
  assert.match(by(ok, 'chargea').title, /50 A/);
  assert.equal(by(ok, 'chem').status, 'set');
  assert.equal(by(checkSetup({ ...base, inverter: nominal, battery: { volt: 25.6 } }), 'battv').status, 'fail');
});

test('bill: reading mismatch and missing export are flagged and go into the letter', () => {
  const bill = { previous: 1000, present: 1200, units: 260, reference: '12 34567 8901234', disco: 'LESCO' };
  const flags = checkBill(bill, { solar: true, systemKw: 10 });
  assert.deepEqual(flags.filter((f) => f.level === 'bad').map((f) => f.id), ['reading', 'export']);
  const letter = complaintLetter(bill, flags, '14 December 2026');
  assert.match(letter, /260 units/);
  assert.match(letter, /no exported units/);
  assert.match(letter, /12 34567 8901234/);
});
test('bill: a correct bill produces no letter; oversize system warns', () => {
  const flags = checkBill({ previous: '1,000', present: '1,200', units: 200, load_kw: 5 }, { systemKw: 10 });
  assert.deepEqual(flags.map((f) => [f.id, f.level]), [['reading', 'ok'], ['load', 'warn']]);
  assert.equal(complaintLetter({}, flags, 'x'), '');
});
test('load letter needs something to ask for', () => {
  assert.equal(loadLetter({}, 'x'), '');
  assert.match(loadLetter({ load: 5, wantLoad: 10, wantThree: true }, 'x'), /from 5 kW to 10 kW and change/);
});
test('quote totals skip unpriced lines and count them', () => {
  assert.deepEqual(quoteTotals([{ qty: 10, price: '18,000' }, { qty: 1, price: null }], 5000), { subtotal: 180000, discount: 5000, total: 175000, missing: 1 });
});
test('price rows work out rupees per watt; csv cannot run formulas', () => {
  assert.equal(priceRows([{ category: 'Panel', watt: 585, price: 19890 }])[0].perWatt, 34);
  assert.equal(toCsv([['=1+1', 'a,b']]), "'=1+1,\"a,b\"");
});

const nb = { phase: 'three', kw: 10, load: 10, perKw: 4, use: 900, dayShare: 40, rate: 45, buyback: 8.13, battery: 0 };
test('net billing prices imports and exports separately', () => {
  const r = netBilling(nb);
  assert.equal(r.made, 1200); assert.equal(r.direct, 360); assert.equal(r.exported, 840); assert.equal(r.imported, 540);
  assert.equal(Math.round(r.importCost), 24300); assert.equal(Math.round(r.credit), 6829); assert.equal(Math.round(r.net), 17471);
});
test('a battery moves exported units into the evening, less its losses', () => {
  const r = netBilling({ ...nb, battery: 10 });
  assert.equal(r.fromBattery, 270); assert.equal(r.exported, 540); assert.equal(r.imported, 270); assert.equal(Math.round(r.net), 7760);
});
test('energy always adds up and never goes negative', () => {
  for (const battery of [0, 5, 50, 500]) for (const dayShare of [0, 40, 100, 250]) for (const kw of [0, 1, 10, 60]) {
    const r = netBilling({ ...nb, battery, dayShare, kw });
    for (const k of ['direct', 'fromBattery', 'exported', 'imported']) assert.ok(r[k] >= 0, k);
    assert.ok(Math.abs(r.direct + r.fromBattery + r.imported - 900) < 1e-6);
    assert.ok(Math.abs(r.direct + r.fromBattery / 0.9 + r.exported - r.made) < 1e-6);
  }
});
test('net billing warns about phase and sanctioned load, and asks for missing numbers', () => {
  const r = netBilling({ ...nb, phase: 'single', kw: 12, rate: '' });
  assert.deepEqual(r.notes.map((n) => n.id), ['phase', 'load']); assert.deepEqual(r.missing, ['rate']);
});
