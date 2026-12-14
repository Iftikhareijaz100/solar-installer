// Design checks for a solar string, inverter and battery. Pure functions so they can be tested.
export const DEFAULT_COEFF = 0.3; // Voc change in % per °C when the label does not print it
const VMP_COEFF = 0.35; // working voltage change in % per °C
const HOT_CELL = 70; // cell temperature on a hot summer day, °C

const num = (v) => {
  if (v === null || v === undefined || v === '') return null;
  const n = Number(v);
  return Number.isFinite(n) && n > 0 ? n : null;
};
const r = (n, d = 0) => Math.round(n * 10 ** d) / 10 ** d;

export function checkSetup(input) {
  const p = input.panel || {};
  const i = input.inverter || {};
  const b = input.battery || {};
  const P = Object.fromEntries(['watt', 'voc', 'vmp', 'isc', 'imp', 'maxsys'].map((k) => [k, num(p[k])]));
  const I = Object.fromEntries(['maxdc', 'mpptmin', 'mpptmax', 'maxisc', 'maximp', 'maxpv', 'battmin', 'battmax', 'maxcharge'].map((k) => [k, num(i[k])]));
  const B = Object.fromEntries(['volt', 'ah', 'maxcharge', 'chargev'].map((k) => [k, num(b[k])]));
  const chem = b.chem || '';
  const series = Math.floor(num(input.series) || 0);
  const strings = Math.floor(num(input.strings) || 1);
  const mppts = Math.floor(num(input.mppts) || 1);
  const t = Number(input.tmin);
  const tmin = input.tmin === '' || input.tmin === null || input.tmin === undefined || !Number.isFinite(t) ? 0 : t;
  const printed = Math.abs(Number(p.coeff));
  const coeffPrinted = printed > 0.1 && printed < 0.6;
  const coeff = coeffPrinted ? printed : DEFAULT_COEFF;

  const coldFactor = 1 + (coeff / 100) * Math.max(0, 25 - tmin);
  const hotFactor = 1 - (VMP_COEFF / 100) * (HOT_CELL - 25);
  const checks = [];
  const add = (id, status, title, detail, key = false) => checks.push({ id, status, title, detail, key });

  const values = {};
  if (P.voc && series) values.vocCold = r(P.voc * series * coldFactor);
  if (P.vmp && series) { values.vmp = r(P.vmp * series); values.vmpHot = r(P.vmp * series * hotFactor); }
  if (P.isc) values.isc = r(P.isc * strings, 1);
  if (P.imp) values.imp = r(P.imp * strings, 1);
  if (P.watt && series) values.watts = r(P.watt * series * strings * mppts);
  if (P.voc && I.maxdc) values.maxSeries = Math.floor(I.maxdc / (P.voc * coldFactor));
  if (P.voc && P.maxsys) values.maxSeries = Math.min(values.maxSeries ?? Infinity, Math.floor(P.maxsys / (P.voc * coldFactor)));
  if (P.vmp && I.mpptmin) values.minSeries = Math.ceil(I.mpptmin / (P.vmp * hotFactor));

  if (values.vocCold && I.maxdc) {
    const used = values.vocCold / I.maxdc;
    if (used > 1) add('maxdc', 'fail', 'Voltage is too high for the inverter', `On a cold morning this string can reach ${values.vocCold} V. The inverter allows ${I.maxdc} V. Use fewer panels in series.`, true);
    else if (used > 0.95) add('maxdc', 'warn', 'Voltage is very close to the inverter limit', `Cold morning voltage ${values.vocCold} V against a limit of ${I.maxdc} V. One panel fewer is safer.`, true);
    else add('maxdc', 'pass', 'Voltage is inside the inverter limit', `Cold morning voltage ${values.vocCold} V, limit ${I.maxdc} V.`, true);
  } else add('maxdc', 'skip', 'Inverter voltage limit not checked', 'Needs panel Voc, panels in series and inverter max DC voltage.', true);

  if (values.vocCold && P.maxsys && values.vocCold > P.maxsys)
    add('maxsys', 'fail', 'Voltage is too high for the panels', `${values.vocCold} V is above the panel’s maximum system voltage of ${P.maxsys} V.`);

  if (values.vmp && I.mpptmin) {
    if (values.vmp < I.mpptmin) add('mpptmin', 'fail', 'String voltage is too low to run the MPPT', `Working voltage is about ${values.vmp} V. The MPPT starts at ${I.mpptmin} V. Add panels in series.`, true);
    else if (values.vmpHot < I.mpptmin) add('mpptmin', 'warn', 'Voltage can drop out on hot days', `Hot day voltage about ${values.vmpHot} V, MPPT minimum ${I.mpptmin} V. Add a panel if the voltage limit allows.`, true);
    else add('mpptmin', 'pass', 'Enough voltage, even on hot days', `Hot day voltage about ${values.vmpHot} V, MPPT minimum ${I.mpptmin} V.`, true);
  } else add('mpptmin', 'skip', 'MPPT minimum not checked', 'Needs panel Vmp and the inverter MPPT voltage range.', true);

  if (values.vmp && I.mpptmax && values.vmp > I.mpptmax)
    add('mpptmax', 'warn', 'Working voltage is above the MPPT range', `About ${values.vmp} V against an MPPT maximum of ${I.mpptmax} V. The inverter cannot track the best point.`);

  if (values.isc && I.maxisc) {
    if (values.isc > I.maxisc) add('isc', 'fail', 'Short circuit current is too high', `${values.isc} A into one MPPT. The limit is ${I.maxisc} A. Use fewer strings in parallel.`, true);
    else add('isc', 'pass', 'Short circuit current is safe', `${values.isc} A into one MPPT, limit ${I.maxisc} A.`, true);
  } else add('isc', 'skip', 'Short circuit current not checked', 'Needs panel Isc and the inverter’s max short circuit current.', true);

  if (values.imp && I.maximp) {
    if (values.imp > I.maximp) add('imp', 'warn', 'Some power will be clipped', `Strings can deliver ${values.imp} A, the MPPT uses up to ${I.maximp} A. Safe if the short circuit check passes, but power is lost.`);
    else add('imp', 'pass', 'Working current fits the MPPT', `${values.imp} A, limit ${I.maximp} A.`);
  }

  if (values.watts && I.maxpv) {
    if (values.watts > I.maxpv) add('maxpv', 'warn', 'More panel power than the inverter lists', `${values.watts} W of panels against a maximum of ${I.maxpv} W. Check the maker’s allowed oversizing.`);
    else add('maxpv', 'pass', 'Panel power is inside the inverter limit', `${values.watts} W of panels, limit ${I.maxpv} W.`);
  }

  const hasBattery = Object.values(B).some(Boolean) || chem;
  if (hasBattery) {
    let lo = I.battmin;
    let hi = I.battmax;
    const nominal = lo && hi ? (lo === hi ? lo : null) : lo || hi;
    if (nominal) { lo = nominal * 0.9; hi = nominal * 1.1; }
    if (B.volt && lo && hi) {
      const range = nominal ? `${nominal} V battery system` : `${lo} to ${hi} V`;
      if (B.volt < lo || B.volt > hi) add('battv', 'fail', 'Battery voltage does not match the inverter', `The battery is ${B.volt} V. The inverter takes ${range}.`);
      else add('battv', 'pass', 'Battery voltage matches the inverter', `${B.volt} V battery, inverter takes ${range}.`);
    } else add('battv', 'skip', 'Battery voltage not checked', 'Needs the battery voltage and the inverter’s battery range.');
    if (B.chargev && I.battmax && !nominal && B.chargev > I.battmax)
      add('chargev', 'fail', 'Charging voltage is above the inverter range', `The battery asks for ${B.chargev} V, the inverter goes up to ${I.battmax} V.`);
    const limits = [B.maxcharge, I.maxcharge].filter(Boolean);
    if (B.maxcharge) add('chargea', 'set', `Set charging current to ${Math.min(...limits)} A or less`, I.maxcharge ? `Battery allows ${B.maxcharge} A, inverter can give ${I.maxcharge} A.` : `The battery allows ${B.maxcharge} A.`);
    if (chem === 'lithium') add('chem', 'set', 'Set the battery type to lithium', 'Do not leave the inverter on a lead-acid setting. Choose the lithium or BMS option for this battery brand.');
  }

  const any = (s) => checks.some((c) => c.status === s);
  const keyMissing = checks.some((c) => c.key && c.status === 'skip');
  const verdict = any('fail') ? 'fail' : keyMissing ? 'incomplete' : any('warn') ? 'warn' : 'pass';
  return { verdict, checks, values, coeff, coeffPrinted, tmin };
}
