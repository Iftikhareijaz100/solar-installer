// One place for the questions, so the home page, How it works and the schema agree.
export const FAQ = [
  { c: 'tools', q: 'Will customers know it is automatic?', a: 'Yes. The first message says it is an automatic assistant and your team will take over.' },
  { c: 'money', q: 'What does the free trial include?', a: 'Fourteen days on your own inquiries, with no card. We set it up with you on a call, and we agree on that call which job starts first. Where a job needs a connection that is not ready yet, we tell you before the trial begins.' },
  { c: 'money', q: 'Who pays the WhatsApp fees?', a: 'Meta bills you directly, separate from our price. From 1 October 2026 Meta lists Pakistan at about US$0.015 per service message, with 1,000 free a month per number, and about US$0.047 per marketing message. We show the expected cost first.' },
  { c: 'tools', q: 'Are my old customers messaged?', a: 'Only the ones you mark as having agreed to hear from you. Anyone who says no, or asks to stop, is never messaged again.' },
  { c: 'tools', q: 'Do I need a new WhatsApp number?', a: 'Not necessarily. Your current number may need to be registered with WhatsApp Business. We explain before anything changes.' },
  { c: 'tools', q: 'Can it tell customers how much they will save?', a: 'No. Savings change with usage, exports and tariff. We explain the factors and never promise a number.' },
  { c: 'tools', q: 'What is in the owner’s evening report?', a: 'Counts of work done that day: new inquiries, how many were answered within a minute, bills received, quotes sent, visits booked, and the customers who need a person.' },
  { c: 'data', q: 'Where is customer information kept?', a: 'In a database set up for your company. We never sell it or use it for anyone else.' },
  { c: 'data', q: 'Is AI used on my customers’ messages?', a: 'Yes. AI services read bill photos and draft replies, and your team approves anything that commits the company. Messages are sent to those services only to do that job. The privacy page lists what is shared.' },
  { c: 'data', q: 'Do you need my DISCO portal passwords?', a: 'No. We never ask for portal passwords, and we do not log in to DISCO systems.' },
  { c: 'tools', q: 'Can I stop whenever I want?', a: 'Yes. Keep it, change it or stop. You can also ask us to delete your data.' },
  { c: 'money', q: 'How much does it cost?', a: 'It depends on which jobs you want us to take over and how many inquiries you get. Message us for a written price in rupees before you pay anything.' },
];
FAQ.splice(1, 0,
  { c: 'tools', q: 'Do I need to buy software, learn a system or hire someone?', a: 'No. We set it up once with you on a call, and the repeat work runs by itself. Check it once after setup, and change a price or a sentence whenever you like. A person on your team still decides what commits the company: a final price, a quote, a promise.' },
  { c: 'tools', q: 'How much of my time does it take?', a: 'The setup call is about 20 minutes. After that, it depends on how much you want to look. You get one evening message with the day in numbers, and you step in only for the customers who need a person. We will not promise it takes no time at all, because prices and quotes should stay with you.' });
const HOME_IDS = [1, 2, 3, 0, 4, 13];
export const HOME_FAQ = HOME_IDS.map((i) => FAQ[i]);
