export const SITE = {
  name: 'SolarRequests',
  url: 'https://solarrequests.com',
  phoneDisplay: '0315 2552692',
  waNumber: '923152552692',
  rulesChecked: '14 December 2026',
  updated: '14 December 2026',
};

export const wa = (text = 'Hi SolarRequests, I run a solar company and have a question.') =>
  `https://wa.me/${SITE.waNumber}?text=${encodeURIComponent(text)}`;

// The free tools, grouped by the point in a job where they are needed
export const STAGES = [
  { id: 'design', title: 'Before you install' },
  { id: 'quote', title: 'When you quote' },
  { id: 'handover', title: 'At handover' },
  { id: 'calls', title: 'When a customer calls' },
];

export const TOOLS = [
  { slug: 'solar-setup-checker', stage: 'design', name: 'Solar setup checker', line: 'Panels, inverter and battery: find out if the voltage and current are safe before you connect them.' },
  { slug: 'solar-price-list-reader', stage: 'design', name: 'Price list reader', line: 'Photo of a supplier’s rate list becomes a table with rupees per watt.' },
  { slug: 'solar-quotation-maker', stage: 'quote', name: 'Quotation maker', line: 'Write or speak the job in your own words and get a clean quotation to print or send.' },
  { slug: 'warranty-card-maker', stage: 'handover', name: 'Warranty card maker', line: 'Photograph the serial numbers and hand your customer a proper warranty card.' },
  { slug: 'load-extension-application', stage: 'handover', name: 'Load extension application', line: 'A ready letter to your electricity company for more load or a three phase connection.' },
  { slug: 'electricity-bill-checker', stage: 'calls', name: 'Electricity bill checker', line: 'Photo of a bill: what it says, what looks wrong and a correction letter.' },
  { slug: 'inverter-error-codes', stage: 'calls', name: 'Inverter error helper', line: 'Photo of the error on the screen: what it means and what is safe to check.' },
];

export const toolBySlug = (slug) => TOOLS.find((t) => t.slug === slug);
