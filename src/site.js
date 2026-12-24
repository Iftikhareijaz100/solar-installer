export const SITE = {
  name: 'SolarRequests',
  url: 'https://solarrequests.com',
  phoneDisplay: '0315 2552692',
  waNumber: '923152552692',
  rulesChecked: '18 December 2026',
};

export const wa = (text = 'Hi SolarRequests, I run a solar company and want to know how you can help my office.') =>
  `https://wa.me/${SITE.waNumber}?text=${encodeURIComponent(text)}`;

export const TOOLS = [
  { slug: 'quotes', short: 'Quotations', title: 'Quotations in your name', line: 'Write the job in one line. A clean quotation with your rates and company name is ready to check and send.', group: 'win', icon: 'quote' },
  { slug: 'customer-records', short: 'Customer records', title: 'Customer records from bill photos', line: 'Send a photo of the electricity bill. Name, reference, load and units are filled in for you.', group: 'win', icon: 'user' },
  { slug: 'follow-ups', short: 'Follow-ups', title: 'Follow-ups that are not forgotten', line: 'One list each morning: who to call, whose quotation is waiting, who went quiet.', group: 'win', icon: 'bell' },
  { slug: 'net-billing-files', short: 'Net metering files', title: 'Net metering files on track', line: 'Every customer’s papers in one checklist: what is in, what is missing, where the file stands.', group: 'run', icon: 'file' },
  { slug: 'after-sales', short: 'Warranty and after-sales', title: 'Warranty and after-sales', line: 'Models, serial numbers and warranty dates saved with each customer, plus cleaning reminders.', group: 'run', icon: 'wrench' },
  { slug: 'owner-report', short: 'Owner report', title: 'Evening report for the owner', line: 'The day in numbers: new customers, quotations sent, files moving, and who needs your call.', group: 'know', icon: 'inbox' },
];

export const GROUPS = [
  { id: 'win', title: 'Winning the customer', text: 'From the first price to a signed job.' },
  { id: 'run', title: 'Running the job', text: 'Papers, warranty and care after the sale.' },
  { id: 'know', title: 'Knowing what happened', text: 'Without asking anyone.' },
];

export const APP_URL = '/app';
export const TRIAL_URL = '/contact';
export const UPDATED = '18 December 2026';

// Net billing export rate (national average energy purchase price). Update here when NEPRA revises it.
export const BUYBACK = { rate: '8.13', year: '2026', checked: '24 December 2026' };
