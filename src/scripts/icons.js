// One small line-icon set for all tools (24 px grid, drawn with strokes)
export const ICONS = {
  panel: 'M3 17l3-9h12l3 9zM9 8l-1 9M15 8l1 9M4.5 12.5h15M12 17v3M8 20h8',
  inverter: 'M7 4h10a3 3 0 013 3v10a3 3 0 01-3 3H7a3 3 0 01-3-3V7a3 3 0 013-3zM8 13c1.5-3 2.5-3 4 0s2.5 3 4 0',
  battery: 'M3 8h15a1 1 0 011 1v6a1 1 0 01-1 1H3a1 1 0 01-1-1V9a1 1 0 011-1zM22 11v2M6 11v2M10 11v2M14 11v2',
  sliders: 'M4 7h9M17 7h3M4 17h3M11 17h9M13 4v6M7 14v6',
  user: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 20c1-4 4-6 8-6s7 2 8 6',
  wrench: 'M14 6a4 4 0 005 5l-9 9a2.1 2.1 0 01-3-3zM14 6l3 3',
  camera: 'M3 8h4l2-3h6l2 3h4v11H3zM12 10.5a3.2 3.2 0 100 6.4 3.2 3.2 0 000-6.4z',
  building: 'M4 21V6l8-3 8 3v15M9 21v-5h6v5M8 9h2M14 9h2M8 12.5h2M14 12.5h2',
  doc: 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5',
  shield: 'M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6zM9 12l2 2 4-4',
  bolt: 'M13 3L5 14h6l-1 7 8-11h-6z',
  calendar: 'M5 5h14v15H5zM5 10h14M9 3v4M15 3v4',
  list: 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
  receipt: 'M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM8 8h8M8 12h8M8 16h4',
  sparkle: 'M12 3l1.8 4.7 4.7 1.8-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8zM18 15l.8 2.2 2.2.8-2.2.8L18 21l-.8-2.2-2.2-.8 2.2-.8z',
  printer: 'M7 9V3h10v6M7 17H5a2 2 0 01-2-2v-4a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2h-2M7 14h10v7H7z',
  info: 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 11v5M12 8h.01',
  check: 'M12 21a9 9 0 100-18 9 9 0 000 18zM8.5 12.5l2.5 2.5 4.5-5',
  cross: 'M12 21a9 9 0 100-18 9 9 0 000 18zM9 9l6 6M15 9l-6 6',
  alert: 'M12 3l10 18H2zM12 10v5M12 17.5h.01',
  globe: 'M12 21a9 9 0 100-18 9 9 0 000 18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
  tag: 'M3 12V4h8l10 10-8 8zM7.5 8h.01',
  terminal: 'M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1zM7 10l2.5 2L7 14M12 15h5',
  copy: 'M9 9h11v11H9zM5 15V4h11',
  download: 'M12 4v11M7 11l5 5 5-5M5 20h14',
  plus: 'M12 5v14M5 12h14',
  trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6',
  arrow: 'M5 12h14M13 6l6 6-6 6',
};
export const svg = (name, size = 18) => `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${ICONS[name]}"/></svg>`;
// Which icon fits which heading
export const iconFor = (text) => {
  const t = (text || '').toLowerCase();
  const map = [['photo', 'camera'], ['panel', 'panel'], ['inverter', 'inverter'], ['battery', 'battery'], ['design', 'sliders'], ['customer', 'user'], ['applicant', 'user'], ['equipment', 'wrench'], ['company', 'building'], ['connection', 'bolt'], ['what you need', 'sliders'], ['warranty', 'shield'], ['job', 'doc'], ['quotation', 'doc'], ['rate', 'tag'], ['bill', 'receipt'], ['numbers', 'list'], ['condition', 'list'], ['fill from', 'camera'], ['language', 'globe']];
  for (const [k, v] of map) if (t.includes(k)) return v;
  return 'list';
};
