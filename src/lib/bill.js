// Checks on the numbers printed on an electricity bill, and the letters built from them.
const num = (v) => {
  if (v === null || v === undefined || v === '') return null;
  const n = Number(String(v).replace(/,/g, ''));
  return Number.isFinite(n) ? n : null;
};

export function checkBill(b, user = {}) {
  const flags = [];
  const add = (id, level, title, detail, complaint = '') => flags.push({ id, level, title, detail, complaint });
  const prev = num(b.previous);
  const pres = num(b.present);
  const mult = num(b.multiplier) || 1;
  const billed = num(b.import_units) ?? num(b.units);
  const exported = num(b.export_units);
  const load = num(b.load_kw);
  const kw = num(user.systemKw);

  if (prev !== null && pres !== null && billed !== null) {
    const expected = Math.round((pres - prev) * mult);
    if (expected >= 0 && Math.abs(expected - billed) > 1)
      add('reading', 'bad', 'Units do not match the meter readings', `The readings give ${expected} units, the bill charges ${billed}.`,
        `The bill charges ${billed} units, but the readings printed on it (previous ${prev}, present ${pres}, multiplier ${mult}) give ${expected} units.`);
    else if (expected >= 0) add('reading', 'ok', 'Units match the meter readings', `${billed} units.`);
  }
  if (user.solar) {
    if (!exported)
      add('export', 'bad', 'No exported units on this bill', 'You said you have solar. If your panels were working this month, the units you sent to the grid may not have been credited.',
        'I have a solar system, but this bill shows no exported units. Please check the export reading of my meter and give me the credit.');
    else add('export', 'ok', 'Exported units are on the bill', `${exported} units sent to the grid.`);
  }
  if (kw && load && kw > load)
    add('load', 'warn', 'Solar system is bigger than the sanctioned load', `System ${kw} kW, sanctioned load ${load} kW. Under the 2026 rules a new application cannot be bigger than the sanctioned load.`);
  const arrears = num(b.arrears);
  if (arrears && arrears > 0) add('arrears', 'warn', 'This bill includes arrears', `Rs ${arrears.toLocaleString('en-PK')} from earlier months. Ask what it is for if you do not know.`,
    `This bill includes arrears of Rs ${arrears}. Please give me the month by month detail of this amount.`);
  return flags;
}

const line = (label, v) => (v ? `${label}: ${v}\n` : '');

export function complaintLetter(b, flags, date) {
  const points = flags.filter((f) => f.complaint);
  if (!points.length) return '';
  return `Date: ${date}

To: The Sub Divisional Officer
${b.disco || '[Electricity company]'}

Subject: Correction of electricity bill${b.month ? ` for ${b.month}` : ''}

Sir or Madam,

${line('Reference number', b.reference)}${line('Name', b.name)}${line('Address', b.address)}
I ask you to check and correct my bill:

${points.map((f, i) => `${i + 1}. ${f.complaint}`).join('\n')}

A copy of the bill is attached. Please tell me the result in writing.

Thank you.

Name: ${b.name || ''}
Phone:
Signature:`;
}

export function loadLetter(d, date) {
  const change = [];
  if (d.wantLoad) change.push(`extend my sanctioned load from ${d.load || '[current]'} kW to ${d.wantLoad} kW`);
  if (d.wantThree) change.push('change my connection from single phase to three phase');
  if (!change.length) return '';
  return `Date: ${date}

To: The Sub Divisional Officer
${d.disco || '[Electricity company]'}${d.office ? `, ${d.office}` : ''}

Subject: Application to ${d.wantThree && d.wantLoad ? 'extend load and change to three phase' : d.wantThree ? 'change to a three phase connection' : 'extend sanctioned load'}

Sir or Madam,

${line('Reference number', d.reference)}${line('Name on the bill', d.name)}${line('Address', d.address)}${line('Tariff', d.tariff)}
I request you to ${change.join(' and ')}.

${d.reason ? `Reason: ${d.reason}\n\n` : ''}Please issue the demand notice and tell me the documents, fee and next steps. I attach a copy of my latest bill and of my CNIC.

Thank you.

Name: ${d.name || ''}
CNIC number:
Phone: ${d.phone || ''}
Signature:`;
}
