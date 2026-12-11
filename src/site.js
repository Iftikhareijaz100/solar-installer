export const SITE = {
  name: 'Dhoopworks',
  url: 'https://solar-installer-alpha.vercel.app',
  phoneDisplay: '0315 2552692',
  waNumber: '923152552692',
  rulesChecked: '9 December 2026',
};

export const wa = (text = 'Hi Dhoopworks, I run a solar installation company and want to know more.') =>
  `https://wa.me/${SITE.waNumber}?text=${encodeURIComponent(text)}`;

export const TOOLS = [
  {
    slug: 'whatsapp-replies',
    short: 'WhatsApp first reply',
    title: 'WhatsApp first reply',
    line: 'Answers new inquiries at any hour, collects the bill photo, sanctioned load and city, then hands the chat to your team.',
    num: '01',
  },
  {
    slug: 'quotes',
    short: 'Quote builder',
    title: 'Quote builder',
    line: 'Builds quotations from your own per-watt rates and brand options. Nothing goes out until your team approves it.',
    num: '02',
  },
  {
    slug: 'net-billing-files',
    short: 'Net billing file tracker',
    title: 'Net billing file tracker',
    line: 'A document checklist for every customer, reminders for missing papers and one board showing where each DISCO file stands.',
    num: '03',
  },
  {
    slug: 'after-sales',
    short: 'After-sales desk',
    title: 'After-sales desk',
    line: 'Warranty register with serial numbers, cleaning and check-up reminders, and fault reports that arrive with the details you need.',
    num: '04',
  },
];
