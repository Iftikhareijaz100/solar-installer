// One place for the questions, so the pages and the schema agree.
export const FAQ = [
  { c: 'tools', q: 'Do I need to buy software or hire someone?', a: 'No. We set it up with you on one call and keep it running. Your team uses it from a phone, and a person on your team still approves every price.' },
  { c: 'tools', q: 'How much of my time does it take?', a: 'The setup call is about 20 minutes. After that, a few minutes a day to approve quotations and read the evening report. We will not promise it takes no time at all, because prices should stay with you.' },
  { c: 'tools', q: 'My team is not good with computers. Will this work?', a: 'Yes. Everything works on a phone, in plain English. If a quotation or a bill photo needs fixing, you change it like a normal message.' },
  { c: 'tools', q: 'Does it message my customers by itself?', a: 'No. It prepares quotations, lists and ready messages. A person on your team sends them from your own WhatsApp.' },
  { c: 'tools', q: 'Can it tell customers how much they will save?', a: 'No. Savings change with usage, exports and tariff. We explain the factors and never promise a number.' },
  { c: 'tools', q: 'What are the free checks?', a: 'Five small helpers included in your account: setup check, bill check, quotation in a minute, inverter error meaning and the load extension letter. They are free from the first day of your trial.' },
  { c: 'money', q: 'What does the free trial include?', a: 'Fourteen days on your real customers, with the jobs we agree on the call and all five free checks. No card and no contract.' },
  { c: 'money', q: 'How much does it cost after the trial?', a: 'It depends on which jobs you hand over and how many customers you handle in a month. You get the price in rupees, in writing, before you pay anything.' },
  { c: 'money', q: 'Are there any other fees?', a: 'No hidden ones. If a job ever needs an outside service with its own cost, we tell you the amount in writing before it is switched on.' },
  { c: 'data', q: 'Is my customers’ information safe?', a: 'It is kept in a separate account for your company. We never sell it or use it for anyone else, and we delete it if you stop and ask us to.' },
  { c: 'data', q: 'Is automatic reading used on my customers’ bills?', a: 'Yes. Bill photos and inverter screens are read by an outside reading service, through our server, only to fill in the details. The photos are not kept by that service. The privacy page lists what is shared.' },
  { c: 'data', q: 'Do you need my DISCO portal passwords?', a: 'No. We never ask for portal passwords, and we do not log in to electricity company systems.' },
  { c: 'tools', q: 'Can I stop whenever I want?', a: 'Yes. There is no contract. Stop at any time, and ask us to delete everything you gave us.' },
];
export const HOME_FAQ = [0, 1, 6, 7, 9, 2, 12].map((i) => FAQ[i]);
