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
    short: 'Answering new inquiries',
    title: 'Answering new inquiries on WhatsApp',
    line: 'We reply to every new inquiry at any hour, collect the bill photo, sanctioned load and city, then hand a tidy chat to your team.',
    group: 'win',
    icon: 'inbox',
  },
  {
    slug: 'battery-follow-up',
    short: 'Battery follow-up',
    title: 'Battery upgrade follow-up',
    line: 'We message past customers who agreed to hear from you about batteries, answer their first questions and book a free assessment.',
    group: 'win',
    icon: 'bell',
    isNew: true,
  },
  {
    slug: 'quotes',
    short: 'Preparing quotations',
    title: 'Preparing quotations',
    line: 'We prepare each quotation from your own per-watt rates and brand options. Nothing goes out until your team approves it.',
    group: 'win',
    icon: 'quote',
  },
  {
    slug: 'net-billing-files',
    short: 'Net billing paperwork',
    title: 'Keeping net billing files moving',
    line: 'We keep a document checklist for every customer, chase missing papers and show where each DISCO file stands.',
    group: 'run',
    icon: 'file',
  },
  {
    slug: 'after-sales',
    short: 'After-sales care',
    title: 'After-sales care',
    line: 'We keep the warranty register, send cleaning and check-up reminders, and take fault reports with the details your technician needs.',
    group: 'run',
    icon: 'wrench',
  },
  {
    slug: 'owner-report',
    short: 'Daily owner report',
    title: 'Daily owner report',
    line: 'One WhatsApp message each evening: what came in, what we answered, what is booked and who needs your call.',
    group: 'know',
    icon: 'chat',
    isNew: true,
  },
];

export const GROUPS = [
  { id: 'win', title: 'Winning the customer', text: 'From the first message to a booked visit.' },
  { id: 'run', title: 'Running the job', text: 'Papers, warranty and care after the sale.' },
  { id: 'know', title: 'Knowing what happened', text: 'Without opening a single chat.' },
];

export const APP_URL = '/app';
export const TRIAL_URL = '/trial';
export const UPDATED = '11 December 2026';
