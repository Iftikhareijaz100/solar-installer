export const SITE = {
  name: 'SolarRequests',
  url: 'https://solarrequests.com',
  phoneDisplay: '0315 2552692',
  waNumber: '923152552692',
  rulesChecked: '9 December 2026',
};

export const wa = (text = 'Hi SolarRequests, I run a solar installation company and want to know more.') =>
  `https://wa.me/${SITE.waNumber}?text=${encodeURIComponent(text)}`;

export const TOOLS = [
  {
    slug: 'whatsapp-replies',
    short: 'WhatsApp first reply',
    title: 'WhatsApp first reply',
    line: 'Answers new inquiries at any hour, collects the bill photo, sanctioned load and city, then hands the chat to your team.',
    group: 'win',
    icon: 'inbox',
  },
  {
    slug: 'battery-follow-up',
    short: 'Battery follow-up',
    title: 'Battery upgrade follow-up',
    line: 'Messages past customers who agreed to hear from you about batteries, answers first questions and books a free assessment.',
    group: 'win',
    icon: 'bell',
    isNew: true,
  },
  {
    slug: 'quotes',
    short: 'Quote builder',
    title: 'Quote builder',
    line: 'Builds quotations from your own per-watt rates and brand options. Nothing goes out until your team approves it.',
    group: 'win',
    icon: 'quote',
  },
  {
    slug: 'net-billing-files',
    short: 'Net billing file tracker',
    title: 'Net billing file tracker',
    line: 'A document checklist for every customer, reminders for missing papers and one board showing where each DISCO file stands.',
    group: 'run',
    icon: 'file',
  },
  {
    slug: 'after-sales',
    short: 'After-sales desk',
    title: 'After-sales desk',
    line: 'Warranty register with serial numbers, cleaning and check-up reminders, and fault reports that arrive with the details you need.',
    group: 'run',
    icon: 'wrench',
  },
  {
    slug: 'owner-report',
    short: 'Owner daily report',
    title: 'Owner daily report',
    line: 'One WhatsApp message each evening with what came in, what was answered, what is booked and who needs a call.',
    group: 'know',
    icon: 'chat',
    isNew: true,
  },
];

export const GROUPS = [
  { id: 'win', title: 'Win the customer', text: 'From the first message to a booked visit.' },
  { id: 'run', title: 'Run the job', text: 'Papers, warranty and care after the sale.' },
  { id: 'know', title: 'Know what happened', text: 'Without opening a single chat.' },
];

export const APP_URL = '/app';
export const TRIAL_URL = '/trial';
export const UPDATED = '11 December 2026';
