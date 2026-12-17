/* Workbench: the everyday jobs of an install, inside the owner app.
   Runs on /app/tools?t=<tool>. Maths comes from L.solar, L.bill and L.money (src/lib, shared with the tests).
   Text from a person or from the photo reader is only ever inserted as text, never as HTML. */
const root = document.getElementById('wb');
if (root) {
  const CFG = JSON.parse(root.dataset.cfg || '{}');

  // ---------- small helpers
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  function h(tag, attrs, ...kids) {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (v === null || v === undefined || v === false) continue;
      if (k.startsWith('on')) el.addEventListener(k.slice(2), v);
      else if (k === 'value') el.value = v;
      else el.setAttribute(k, v === true ? '' : v);
    }
    for (const kid of kids.flat()) if (kid !== null && kid !== undefined && kid !== false) el.append(kid);
    return el;
  }
  const ICONS = {
    panel: 'M3 17l3-9h12l3 9zM9 8l-1 9M15 8l1 9M4.5 12.5h15M12 17v3M8 20h8',
    inverter: 'M7 4h10a3 3 0 013 3v10a3 3 0 01-3 3H7a3 3 0 01-3-3V7a3 3 0 013-3zM8 13c1.5-3 2.5-3 4 0s2.5 3 4 0',
    battery: 'M3 8h15a1 1 0 011 1v6a1 1 0 01-1 1H3a1 1 0 01-1-1V9a1 1 0 011-1zM22 11v2M6 11v2M10 11v2M14 11v2',
    sliders: 'M4 7h9M17 7h3M4 17h3M11 17h9M13 4v6M7 14v6',
    user: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 20c1-4 4-6 8-6s7 2 8 6',
    camera: 'M3 8h4l2-3h6l2 3h4v11H3zM12 10.5a3.2 3.2 0 100 6.4 3.2 3.2 0 000-6.4z',
    building: 'M4 21V6l8-3 8 3v15M9 21v-5h6v5M8 9h2M14 9h2M8 12.5h2M14 12.5h2',
    doc: 'M6 3h9l4 4v14H6zM14 3v5h5M9 13h7M9 17h5',
    bolt: 'M13 3L5 14h6l-1 7 8-11h-6z',
    list: 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
    receipt: 'M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM8 8h8M8 12h8M8 16h4',
    sparkle: 'M12 3l1.8 4.7 4.7 1.8-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8zM18 15l.8 2.2 2.2.8-2.2.8L18 21l-.8-2.2-2.2-.8 2.2-.8z',
    printer: 'M7 9V3h10v6M7 17H5a2 2 0 01-2-2v-4a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2h-2M7 14h10v7H7z',
    info: 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 11v5M12 8h.01',
    check: 'M12 21a9 9 0 100-18 9 9 0 000 18zM8.5 12.5l2.5 2.5 4.5-5',
    tick: 'M5 12.5l4.5 4.5L19 7.5',
    cross: 'M12 21a9 9 0 100-18 9 9 0 000 18zM9 9l6 6M15 9l-6 6',
    alert: 'M12 3l10 18H2zM12 10v5M12 17.5h.01',
    terminal: 'M4 5h16a1 1 0 011 1v12a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1zM7 10l2.5 2L7 14M12 15h5',
    copy: 'M9 9h11v11H9zM5 15V4h11',
    plus: 'M12 5v14M5 12h14',
    x: 'M6 6l12 12M18 6L6 18',
    arrow: 'M5 12h14M13 6l6 6-6 6',
    back: 'M19 12H5M11 6l-6 6 6 6',
  };
  const ic = (name, size = 18) => {
    const e = document.createElement('span');
    e.className = 'ic';
    e.setAttribute('aria-hidden', 'true');
    e.innerHTML = `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${ICONS[name] || ''}"/></svg>`;
    return e;
  };
  const store = (key, value) => {
    try {
      if (value === undefined) return JSON.parse(localStorage.getItem(key));
      localStorage.setItem(key, JSON.stringify(value));
    } catch { /* storage blocked: the tool still works */ }
    return null;
  };
  const today = () => new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const pn = (v) => { const n = Number(String(v ?? '').replace(/,/g, '')); return Number.isFinite(n) ? n : null; };

  function btn(label, cls, onclick, icon) {
    return h('button', { type: 'button', class: `btn ${cls || ''}`.trim(), onclick }, icon ? ic(icon, 16) : null, h('span', { class: 'bl' }, label));
  }
  function busy(b, on, label) {
    const s = $('.bl', b);
    if (on) { b.dataset.l = s.textContent; s.textContent = label; } else if (b.dataset.l) s.textContent = b.dataset.l;
    b.classList.toggle('busy', on);
    b.disabled = on;
  }
  async function copyText(b, text) {
    const s = $('.bl', b) || b;
    const label = s.textContent;
    try { await navigator.clipboard.writeText(text); s.textContent = 'Copied'; } catch { s.textContent = 'Could not copy'; }
    setTimeout(() => { s.textContent = label; }, 1800);
  }
  function printDoc(...nodes) {
    $('#wbpp')?.remove();
    const el = h('div', { id: 'wbpp' }, h('div', { class: 'doc' }, ...nodes));
    document.body.append(el);
    document.body.classList.add('printing');
    addEventListener('afterprint', () => { document.body.classList.remove('printing'); el.remove(); }, { once: true });
    setTimeout(() => window.print(), 60);
  }
  function countUp(el) {
    const m = el.textContent.trim().match(/^(-?\d[\d,]*(?:\.\d+)?)(.*)$/);
    if (!m || reduced) return;
    const end = parseFloat(m[1].replace(/,/g, ''));
    const dec = (m[1].split('.')[1] || '').length;
    if (!Number.isFinite(end)) return;
    const t0 = performance.now();
    const step = (t) => {
      const k = Math.min(1, (t - t0) / 650);
      el.textContent = (end * (1 - (1 - k) ** 3)).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + m[2];
      if (k < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  // ---------- photos and the photo reader (the same backend as before: /api/tool)
  const readAsDataUrl = (file) => new Promise((res, rej) => { const r = new FileReader(); r.onload = () => res(r.result); r.onerror = rej; r.readAsDataURL(file); });
  async function decode(file) {
    try { return await createImageBitmap(file, { imageOrientation: 'from-image' }); } catch {
      const img = new Image();
      img.src = await readAsDataUrl(file);
      await img.decode();
      return img;
    }
  }
  async function shrink(file) {
    const img = await decode(file);
    let url = '';
    for (const [size, q] of [[1600, 0.84], [1280, 0.74], [1000, 0.7]]) {
      const k = Math.min(1, size / Math.max(img.width, img.height));
      const c = document.createElement('canvas');
      c.width = Math.round(img.width * k);
      c.height = Math.round(img.height * k);
      const g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      url = c.toDataURL('image/jpeg', q);
      if (url.length < 900000) break;
    }
    return url;
  }
  async function ask(task, { images = [], text = '', lang = 'en' } = {}) {
    if (images.reduce((n, i) => n + i.data.length, 0) > 6500000) throw new Error('Those photos are too large together. Use fewer photos.');
    let res;
    try {
      res = await fetch('/api/tool', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-SR-Tool': '1' }, body: JSON.stringify({ task, images, text, lang }) });
    } catch { throw new Error('No connection. Check your internet and try again.'); }
    const data = await res.json().catch(() => null);
    if (!res.ok || !data?.ok) throw new Error(data?.error || 'The photo reader is not available right now. You can still type the details yourself.');
    return data.data;
  }
  function photoTile({ label, hint, max = 1 }) {
    let photos = [];
    const input = h('input', { type: 'file', accept: 'image/*', multiple: max > 1 });
    const thumbs = h('div', { class: 'wb-thumbs' });
    const note = h('p', { class: 'wb-note', 'aria-live': 'polite' });
    const hintEl = h('small', null, hint);
    const tile = h('label', { class: 'wb-drop' }, h('span', { class: 'wb-di' }, ic('camera', 22)), h('span', { class: 't' }, h('b', null, label), hintEl), h('span', { class: 'wb-add' }, 'Add'), input);
    const el = h('div', { class: 'wb-photo' }, tile, thumbs, note);
    const draw = () => {
      thumbs.replaceChildren(...photos.map((url, i) => h('div', { class: 'th' }, h('img', { src: url, alt: `${label} ${i + 1}` }),
        h('button', { type: 'button', 'aria-label': `Remove photo ${i + 1}`, onclick: () => { photos.splice(i, 1); draw(); } }, ic('x', 12)))));
      el.classList.toggle('has', photos.length > 0);
      $('.wb-add', tile).textContent = photos.length ? 'Change' : 'Add';
    };
    const add = async (files) => {
      note.textContent = '';
      for (const f of files) {
        if (!f.type.startsWith('image/')) { note.textContent = 'Choose a photo file.'; continue; }
        try {
          const url = await shrink(f);
          if (max === 1) photos = [url]; else if (photos.length < max) photos.push(url); else note.textContent = `Up to ${max} photos.`;
        } catch { note.textContent = 'This photo could not be opened. Take a new one or choose a JPG.'; }
      }
      draw();
    };
    input.addEventListener('change', async () => { await add([...input.files]); input.value = ''; });
    ['dragenter', 'dragover'].forEach((t) => tile.addEventListener(t, (e) => { e.preventDefault(); tile.classList.add('over'); }));
    ['dragleave', 'drop'].forEach((t) => tile.addEventListener(t, (e) => { e.preventDefault(); tile.classList.remove('over'); }));
    tile.addEventListener('drop', (e) => add([...e.dataTransfer.files]));
    return { el, get: () => photos, scan: (on) => el.classList.toggle('scan', on) };
  }

  // ---------- fields
  function fld({ name, label, unit, tip, type = 'text', mode, ph, value, wide, rows, options }) {
    let ctl;
    if (options) ctl = h('select', { name }, options.map(([v, t]) => h('option', { value: v }, t)));
    else if (rows) ctl = h('textarea', { name, rows, placeholder: ph });
    else ctl = h('input', { name, type, inputmode: mode, placeholder: ph, autocomplete: 'off' });
    if (value !== undefined && value !== null) ctl.value = value;
    const lab = h('span', { class: 'wb-lab' }, label);
    if (tip) lab.append(h('button', { type: 'button', class: 'wb-tip', 'data-tip': tip, 'aria-label': `What is this? ${tip}` }, ic('info', 14)));
    const box = unit ? h('div', { class: 'wb-inp' }, ctl, h('em', { class: 'wb-u' }, unit)) : ctl;
    const el = h('label', { class: `f wb-f${wide ? ' wide' : ''}` }, lab, box);
    ctl.addEventListener('input', () => el.classList.remove('ai'));
    return el;
  }
  const check = (name, label) => h('label', { class: 'wb-chk' }, h('input', { type: 'checkbox', name }), h('span', null, label));
  const values = (scope) => Object.fromEntries($$('input[name], select[name], textarea[name]', scope).map((f) => [f.name, f.type === 'checkbox' ? f.checked : f.value.trim()]));
  const setVal = (scope, name, v, mark = true) => {
    const f = $(`[name="${name}"]`, scope);
    if (!f || v === null || v === undefined || v === '') return false;
    f.value = v;
    if (mark) f.closest('.wb-f')?.classList.add('ai');
    return true;
  };
  const sayEl = () => h('p', { class: 'wb-say', 'aria-live': 'polite' });
  const say = (el, text, kind = '') => { el.textContent = text || ''; el.className = `wb-say ${kind}`.trim(); };

  // ---------- the step rail
  function stepper(defs) {
    let cur = 0;
    const nav = h('ol', { class: 'wb-steps' });
    const panes = h('div', { class: 'wb-panes' });
    const bs = [], ss = [];
    const go = (i) => {
      cur = i;
      ss.forEach((s, k) => { s.hidden = k !== i; });
      bs.forEach((b, k) => { b.classList.toggle('on', k === i); b.setAttribute('aria-current', k === i ? 'step' : 'false'); });
      refresh();
      const top = nav.getBoundingClientRect().top;
      if (top < 0 || top > innerHeight * 0.6) nav.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' });
    };
    const refresh = () => defs.forEach((d, i) => { const done = d.done ? !!d.done() : false; bs[i].classList.toggle('done', done); });
    defs.forEach((d, i) => {
      const b = h('button', { type: 'button', class: 'wb-st', onclick: () => go(i) },
        h('i', { class: 'n' }, h('b', null, String(i + 1)), ic('tick', 14)), h('span', null, d.title), d.optional ? h('small', null, 'optional') : null);
      bs.push(b);
      nav.append(h('li', null, b));
      const s = h('section', { class: 'wb-pane', hidden: i !== 0 },
        h('header', { class: 'wb-ph' }, h('span', { class: 'wb-pi' }, ic(d.icon, 20)), h('div', null, h('h2', null, d.heading || d.title), d.desc ? h('p', null, d.desc) : null)),
        d.body,
        h('footer', { class: 'wb-pf' }, i > 0 ? btn('Back', 'ghost sm', () => go(i - 1), 'back') : h('span'), i < defs.length - 1 ? btn(d.next || 'Next', 'sm', () => go(i + 1)) : null));
      ss.push(s);
      panes.append(s);
    });
    bs[0].classList.add('on');
    return { el: h('div', { class: 'wb-rail' }, nav, panes), refresh, go };
  }

  // ---------- result pieces
  const VICON = { ok: 'check', warn: 'alert', bad: 'cross', info: 'info' };
  const banner = (kind, title, sub, ...actions) => h('div', { class: `wb-v ${kind}` }, h('span', { class: 'wb-vi' }, ic(VICON[kind], 26)),
    h('div', { class: 'wb-vt' }, h('h3', null, title), sub ? h('p', null, sub) : null), actions.length ? h('div', { class: 'wb-va' }, actions) : null);
  const kpis = (items) => {
    const list = items.filter(([, v]) => v);
    return list.length ? h('dl', { class: 'wb-k' }, list.map(([k, v]) => h('div', null, h('dd', { class: 'cu' }, v), h('dt', null, k)))) : null;
  };
  const CK = { ok: 'check', bad: 'cross', warn: 'alert', set: 'sliders', skip: 'info' };
  const checks = (rows) => h('ul', { class: 'wb-ck' }, rows.map((r, i) => h('li', { class: r.s, style: `--i:${i}` }, h('span', { class: 'ci' }, ic(CK[r.s], 18)), h('div', null, h('b', null, r.t), h('span', null, r.d)))));
  const meter = ({ label, text, state, fill, tick, band, mark }) => h('div', { class: `wb-m ${state}` }, h('div', { class: 'wb-mh' }, h('b', null, label), h('span', null, text)),
    h('div', { class: 'wb-trk' }, band ? h('u', { class: 'wb-band', style: `left:${band[0]}%;width:${band[1]}%` }) : null,
      mark ? h('i', { class: 'wb-fill', style: `left:${mark[0]}%;width:${Math.max(1.5, mark[1])}%` }) : h('i', { class: 'wb-fill', style: `width:${fill}%` }), tick !== undefined ? h('s', { class: 'wb-tick', style: `left:${tick}%` }) : null));
  const empty = (title, text) => h('div', { class: 'wb-empty' }, h('div', { class: 'ring' }, ic('sparkle', 26)), h('h3', null, title), h('p', null, text), h('div', { class: 'sk' }, h('i'), h('i'), h('i')));

  // The result card, with a phone bar that keeps the verdict in sight
  function resultCard() {
    const out = h('div', { class: 'wb-out' });
    const jump = h('button', { type: 'button', class: 'wb-jump', hidden: true, onclick: () => out.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' }) });
    document.body.append(jump);
    let seen = false;
    new IntersectionObserver(([e]) => { seen = e.isIntersecting; jump.hidden = seen || !jump.textContent; }, { rootMargin: '0px 0px -120px 0px' }).observe(out);
    return {
      el: out,
      set(nodes, verdict) {
        out.replaceChildren(...[].concat(nodes));
        $$('.cu', out).forEach(countUp);
        if (verdict) { jump.className = `wb-jump ${verdict[0]}`; jump.replaceChildren(ic(VICON[verdict[0]], 16), h('span', null, `${verdict[1]}. See details`)); jump.hidden = seen; } else { jump.textContent = ''; jump.hidden = true; }
      },
    };
  }
  const layout = (left, right, cls = '') => h('div', { class: `wb ${cls}`.trim() }, left, right);
  const note = (t) => h('p', { class: 'wb-fine' }, t);
  const paperTA = (value, rows = 18) => h('textarea', { class: 'wb-letter', rows, value, 'aria-label': 'Letter' });
  const disclose = () => h('p', { class: 'wb-fine' }, 'Photos are read by an outside service through our server and are not kept.');

  // ============================================================ 1. Setup checker
  function setupTool() {
    const photos = [['panel', photoTile({ label: 'Panel label', hint: 'Optional' })], ['inverter', photoTile({ label: 'Inverter label', hint: 'Optional' })], ['battery', photoTile({ label: 'Battery label', hint: 'Skip if none' })]];
    const status = sayEl();
    const models = {};
    const readBtn = btn('Read the labels', '', onRead, 'sparkle');
    const exBtn = btn('Try with example numbers', 'ghost sm', example);
    const f = (name, label, unit, tip) => fld({ name, label, unit, tip, mode: 'decimal' });
    const labels = h('div', null, h('div', { class: 'wb-tiles' }, photos.map(([, p]) => p.el)), h('div', { class: 'wb-row' }, readBtn, exBtn), status, disclose());
    const panel = h('div', { class: 'wb-grid' },
      f('p_voc', 'Voc', 'V', 'Open-circuit voltage: the highest the panel gives with nothing connected. Printed on the label.'),
      f('p_vmp', 'Vmp', 'V', 'Voltage at maximum power. Printed on the label.'),
      f('p_isc', 'Isc', 'A', 'Short-circuit current. Printed on the label.'),
      f('p_imp', 'Imp', 'A', 'Current at maximum power. Printed on the label.'),
      f('p_watt', 'Power', 'W', 'Rated power of one panel.'),
      f('p_maxsys', 'Max system voltage', 'V', 'The highest system voltage the panel is certified for.'),
      f('p_coeff', 'Voc change', '%/°C', 'How much Voc rises as it gets colder, from the datasheet. Many panels are 0.25 to 0.30. Leave empty to assume 0.30.'));
    const inverter = h('div', { class: 'wb-grid' },
      f('i_maxdc', 'Max DC voltage', 'V', 'The highest DC voltage the inverter can take. Never go above it, even on the coldest morning.'),
      f('i_mpptmin', 'MPPT from', 'V', 'The bottom of the voltage range where the inverter tracks the panels.'),
      f('i_mpptmax', 'MPPT to', 'V', 'The top of the voltage range where the inverter tracks the panels.'),
      f('i_maxisc', 'Max Isc per MPPT', 'A', 'The largest short-circuit current one MPPT input is built for.'),
      f('i_maximp', 'Max current per MPPT', 'A', 'The largest working current one MPPT input can use.'),
      f('i_maxpv', 'Max panel power', 'W', 'The most panel power the inverter accepts in total.'),
      f('i_battmin', 'Battery from', 'V', 'Lowest battery voltage the inverter works with.'),
      f('i_battmax', 'Battery to', 'V', 'Highest battery voltage the inverter works with.'),
      f('i_maxcharge', 'Max charge current', 'A', 'The most charging current the inverter can give the battery.'));
    const battery = h('div', { class: 'wb-grid' },
      f('b_volt', 'Battery voltage', 'V', 'Nominal voltage of the battery bank.'), f('b_ah', 'Capacity', 'Ah'), f('b_maxcharge', 'Max charge current', 'A', 'The most charging current the battery maker allows.'),
      f('b_chargev', 'Charge voltage', 'V', 'The charging voltage the battery maker recommends.'),
      fld({ name: 'b_chem', label: 'Type', options: [['', 'Not sure'], ['lithium', 'Lithium'], ['lead-acid', 'Lead-acid']] }));
    const design = h('div', { class: 'wb-grid' },
      fld({ name: 'series', label: 'Panels in series', mode: 'numeric', tip: 'How many panels are wired one after another in a single string.' }),
      fld({ name: 'strings', label: 'Strings per MPPT', mode: 'numeric', value: '1', tip: 'How many strings are joined side by side on one MPPT input.' }),
      fld({ name: 'mppts', label: 'MPPT inputs used', mode: 'numeric', value: '1', tip: 'How many MPPT inputs of the inverter you are using.' }),
      f('tmin', 'Coldest morning', '°C', 'The coldest morning at the site. 0 °C suits most of the plains.'));
    const form = h('form', { onsubmit: (e) => e.preventDefault() });
    const st = stepper([
      { title: 'Labels', icon: 'camera', desc: 'Photograph the rating labels and the numbers fill in by themselves. Or skip this and type them.', body: labels, optional: true, done: () => photos.some(([, p]) => p.get().length) },
      { title: 'Panel', icon: 'panel', desc: 'From the label on the back of one panel.', body: panel, done: () => $('[name=p_voc]', form).value && $('[name=p_vmp]', form).value && $('[name=p_isc]', form).value },
      { title: 'Inverter', icon: 'inverter', desc: 'From the label or the first page of the inverter manual.', body: inverter, done: () => $('[name=i_maxdc]', form).value && $('[name=i_mpptmin]', form).value && $('[name=i_maxisc]', form).value },
      { title: 'Battery', icon: 'battery', desc: 'Only if the system has a battery.', body: battery, optional: true, done: () => $('[name=b_volt]', form).value },
      { title: 'Your design', icon: 'sliders', desc: 'How you plan to wire it.', body: design, done: () => $('[name=series]', form).value },
    ]);
    form.append(st.el);
    const res = resultCard();
    const HEAD = { pass: ['ok', 'Looks safe on these numbers'], warn: ['warn', 'Check before you install'], fail: ['bad', 'Do not connect it this way'], incomplete: ['info', 'More numbers needed'] };
    const read = () => {
      const v = values(form);
      const g = (p) => Object.fromEntries(Object.entries(v).filter(([k]) => k.startsWith(p)).map(([k, x]) => [k.slice(2), x]));
      return { panel: g('p_'), inverter: g('i_'), battery: g('b_'), series: v.series, strings: v.strings, mppts: v.mppts, tmin: v.tmin };
    };
    const noteText = (r) => `Calculated from the numbers entered, with a coldest temperature of ${r.tmin} °C and a Voc change of ${r.coeff}% per °C${r.coeffPrinted ? '' : ' (assumed)'}. Confirm with the makers’ datasheets. Cables, fuses and earthing are not checked.`;
    function render() {
      st.refresh();
      const input = read();
      if (!Object.values(input.panel).some(Boolean) && !Object.values(input.inverter).some(Boolean)) {
        res.set(empty('Your check appears here', 'Add the panel and the inverter numbers. The verdict updates as you type.'));
        return;
      }
      const r = L.solar.checkSetup(input);
      const v = r.values;
      const [kind, title] = HEAD[r.verdict];
      const I = input.inverter;
      const num = (x) => pn(x);
      const meters = [];
      if (v.vocCold && num(I.maxdc)) {
        const lim = num(I.maxdc), sc = Math.max(lim * 1.15, v.vocCold * 1.08), ratio = v.vocCold / lim;
        meters.push(meter({ label: 'Cold morning voltage', text: `${v.vocCold} V of ${lim} V allowed`, state: ratio > 1 ? 'bad' : ratio > 0.95 ? 'warn' : 'ok', fill: (v.vocCold / sc) * 100, tick: (lim / sc) * 100 }));
      }
      if (v.vmp && v.vmpHot && num(I.mpptmin)) {
        const lo = num(I.mpptmin), hi = num(I.mpptmax) || num(I.maxdc) || v.vmp * 1.3, sc = Math.max(hi * 1.1, v.vmp * 1.1);
        const state = v.vmp < lo ? 'bad' : v.vmpHot < lo || v.vmp > hi ? 'warn' : 'ok';
        meters.push(meter({ label: 'Working voltage window', text: `${v.vmpHot} to ${v.vmp} V, MPPT range ${lo} to ${hi} V`, state, band: [(lo / sc) * 100, ((hi - lo) / sc) * 100], mark: [(v.vmpHot / sc) * 100, ((v.vmp - v.vmpHot) / sc) * 100] }));
      }
      if (v.isc && num(I.maxisc)) {
        const lim = num(I.maxisc), sc = Math.max(lim * 1.15, v.isc * 1.08), ratio = v.isc / lim;
        meters.push(meter({ label: 'Short circuit current', text: `${v.isc} A of ${lim} A allowed`, state: ratio > 1 ? 'bad' : ratio > 0.95 ? 'warn' : 'ok', fill: (v.isc / sc) * 100, tick: (lim / sc) * 100 }));
      }
      const range = v.minSeries && v.maxSeries !== undefined ? (v.maxSeries >= v.minSeries ? `${v.minSeries} to ${v.maxSeries}` : 'None fits') : v.maxSeries !== undefined ? `Up to ${v.maxSeries}` : '';
      const map = { pass: 'ok', fail: 'bad', warn: 'warn', set: 'set', skip: 'skip' };
      res.set([
        banner(kind, title, `${input.series || '–'} panels in series, ${input.strings || 1} in parallel`, btn('Print', 'ghost sm light', () => print(r, input), 'printer')),
        kpis([['Cold morning voltage', v.vocCold && `${v.vocCold} V`], ['Working voltage', v.vmp && `${v.vmp} V`], ['Short circuit current', v.isc && `${v.isc} A`], ['Panels in series that fit', range], ['Panel power', v.watts && `${(v.watts / 1000).toFixed(2)} kW`]]),
        meters.length ? h('div', { class: 'wb-ms' }, meters) : null,
        checks(r.checks.map((c) => ({ s: map[c.status], t: c.title, d: c.detail }))),
        note(noteText(r)),
      ], [kind, title]);
    }
    function print(r, input) {
      const word = { pass: 'OK', fail: 'Fails', warn: 'Warning', set: 'Setting', skip: 'Not checked' };
      const v = r.values;
      const rows = [['Cold morning voltage', v.vocCold && `${v.vocCold} V`], ['Working voltage', v.vmp && `${v.vmp} V`], ['Short circuit current', v.isc && `${v.isc} A`], ['Panel power', v.watts && `${(v.watts / 1000).toFixed(2)} kW`]].filter(([, x]) => x);
      printDoc(h('div', { class: 'doc-head' }, h('div', null, h('h1', null, 'Solar design check'), h('p', null, HEAD[r.verdict][1])), h('p', null, `${CFG.company || ''}\n${today()}`)),
        h('p', null, `Panel: ${models.panel || 'not named'}. Inverter: ${models.inverter || 'not named'}. ${input.series || '-'} panels in series, ${input.strings || 1} parallel per MPPT.`),
        h('table', null, h('tbody', null, rows.map(([k, x]) => h('tr', null, h('th', null, k), h('td', null, x))))),
        h('table', null, h('tbody', null, r.checks.map((c) => h('tr', null, h('td', null, word[c.status]), h('td', null, `${c.title}. ${c.detail}`))))),
        h('p', { class: 'fine' }, noteText(r)));
    }
    async function onRead() {
      const images = photos.flatMap(([id, p]) => p.get().map((data) => ({ label: id, data })));
      if (!images.length) { say(status, 'Add at least one label photo first.', 'warn'); return; }
      busy(readBtn, true, 'Reading the labels');
      photos.forEach(([, p]) => p.scan(true));
      say(status, '');
      try {
        const d = await ask('labels', { images });
        let filled = 0;
        for (const [id, pre] of [['panel', 'p_'], ['inverter', 'i_'], ['battery', 'b_']]) {
          if (!images.some((i) => i.label === id)) continue;
          for (const [k, val] of Object.entries(d[id] || {})) {
            if (val === null || val === '') continue;
            if (k === 'model') { models[id] = String(val).slice(0, 60); continue; }
            if (k === 'chem') { setVal(form, 'b_chem', val); continue; }
            if (Number.isFinite(Number(val)) && setVal(form, pre + k, Math.abs(Number(val)))) filled++;
          }
        }
        say(status, filled ? `Filled ${filled} numbers. Compare them with the labels, then check the next steps.` : 'No numbers could be read. Try a sharper, closer photo or type them in.', filled ? 'ok' : 'warn');
        if (filled) st.go(1);
        render();
      } catch (err) { say(status, err.message, 'bad'); } finally { busy(readBtn, false); photos.forEach(([, p]) => p.scan(false)); }
    }
    function example() {
      const ex = { p_voc: 52.5, p_vmp: 44, p_isc: 14.1, p_imp: 13.3, p_watt: 585, p_maxsys: 1500, i_maxdc: 500, i_mpptmin: 90, i_mpptmax: 450, i_maxisc: 18, i_maximp: 15, i_maxpv: 7800, i_battmin: 40, i_battmax: 60, i_maxcharge: 120, b_volt: 51.2, b_maxcharge: 50, b_chem: 'lithium', series: 10, strings: 1, mppts: 1, tmin: 0 };
      Object.entries(ex).forEach(([k, val]) => setVal(form, k, val, false));
      say(status, 'Example filled in with one panel too many. Go to Your design and change panels in series to 8.', 'warn');
      render();
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    root.replaceChildren(layout(h('div', { class: 'card wb-card' }, form), res.el));
    render();
  }

  // ============================================================ 2. Bill checker
  function billTool() {
    const photo = photoTile({ label: 'Photo of the bill', hint: 'The whole bill, in good light', max: 2 });
    const status = sayEl();
    let ai = null;
    const readBtn = btn('Read my bill', '', onRead, 'sparkle');
    const f = (name, label, unit, mode = 'decimal') => fld({ name, label, unit, mode });
    const first = h('div', null, photo.el, h('div', { class: 'wb-grid one' }, fld({ name: 'lang', label: 'Explain it in', options: [['en', 'English'], ['ur', 'اردو (Urdu)']] })), h('div', { class: 'wb-row' }, readBtn), status, disclose(),
      note('Cover any CNIC number before you take the photo.'));
    const numbers = h('div', null, h('div', { class: 'wb-grid' }, f('previous', 'Previous reading'), f('present', 'Present reading'), f('multiplier', 'Multiplier'), f('units', 'Units charged', 'units'), f('export_units', 'Units exported', 'units'), f('load_kw', 'Sanctioned load', 'kW'), f('arrears', 'Arrears', 'Rs'), f('amount', 'Amount payable', 'Rs')),
      h('div', { class: 'wb-grid' }, f('disco', 'Electricity company', '', 'text'), f('month', 'Bill month', '', 'text'), f('reference', 'Reference number', '', 'text'), f('name', 'Name on the bill', '', 'text'), fld({ name: 'address', label: 'Address', wide: true })),
      check('solar', 'This connection has solar panels'), h('div', { class: 'wb-grid one', 'data-solar': true, hidden: true }, f('systemKw', 'Solar system size', 'kW')));
    const form = h('form', { onsubmit: (e) => e.preventDefault() });
    const st = stepper([
      { title: 'Bill photo', icon: 'receipt', desc: 'Take a clear photo of the bill and the numbers fill in by themselves.', body: first, optional: true, done: () => photo.get().length },
      { title: 'Numbers', icon: 'list', desc: 'Compare each number with the bill and correct any that is wrong. The checks run as you type.', body: numbers, done: () => $('[name=present]', form).value || $('[name=units]', form).value },
    ]);
    form.append(st.el);
    const res = resultCard();
    function render() {
      st.refresh();
      const v = values(form);
      $('[data-solar]', form).hidden = !v.solar;
      const flags = L.bill.checkBill(v, { solar: v.solar, systemKw: v.solar ? v.systemKw : null });
      if (!flags.length && !ai && !v.amount && !v.units) { res.set(empty('Your bill check appears here', 'Add a photo of the bill, or type the readings. Anything that does not add up is shown with a letter to correct it.')); return; }
      const letter = L.bill.complaintLetter(v, flags, today());
      const bad = flags.some((x) => x.level === 'bad'), warn = flags.some((x) => x.level === 'warn');
      const kind = bad ? 'bad' : warn ? 'warn' : flags.length ? 'ok' : 'info';
      const title = bad ? 'Something does not add up' : warn ? 'Worth a closer look' : flags.length ? 'No problem found in these checks' : 'Add the readings to check the bill';
      const rtl = v.lang === 'ur';
      const area = letter ? paperTA(letter, 15) : null;
      const money = pn(v.amount);
      const due = ai?.due && /^\d{4}-\d{2}-\d{2}$/.test(ai.due) ? new Date(`${ai.due}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : ai?.due;
      res.set([
        banner(kind, title, [v.disco, v.month].filter(Boolean).join(' · ') || 'Checks on readings, exported units, load and arrears'),
        kpis([['Amount payable', money !== null ? `Rs ${money.toLocaleString('en-PK')}` : v.amount], ['Units charged', v.units], ['Units exported', v.export_units], ['Due date', due ? String(due) : '']]),
        ai?.summary?.length ? h('div', { class: 'wb-sum', dir: rtl ? 'rtl' : 'ltr', lang: rtl ? 'ur' : 'en' }, h('h4', null, rtl ? 'بل کی وضاحت' : 'What your bill says'), ai.summary.slice(0, 7).map((s) => h('p', null, String(s)))) : null,
        flags.length ? checks(flags.map((x) => ({ s: x.level, t: x.title, d: x.detail }))) : null,
        ai?.charges?.length ? h('details', { class: 'wb-more' }, h('summary', null, 'Charges on the bill'), h('table', null, h('tbody', null, ai.charges.slice(0, 30).map((c) => h('tr', null, h('td', null, String(c.label || '')), h('td', { class: 'num' }, c.amount === null || c.amount === undefined ? '' : String(c.amount))))))) : null,
        letter ? h('div', { class: 'wb-paper slim' }, h('h4', null, 'Correction letter'), h('p', { class: 'wb-fine' }, 'Edit it if you like, then take it with a copy of the bill to your electricity office.'), area,
          h('div', { class: 'wb-row' }, btn('Copy letter', 'sm', (e) => copyText(e.currentTarget, area.value), 'copy'), btn('Print', 'ghost sm', () => printDoc(h('pre', null, area.value)), 'printer'))) : null,
      ], [kind, title]);
    }
    async function onRead() {
      const images = photo.get().map((data) => ({ label: 'bill', data }));
      if (!images.length) { say(status, 'Add a photo of the bill first.', 'warn'); return; }
      busy(readBtn, true, 'Reading your bill');
      photo.scan(true);
      say(status, '');
      try {
        ai = await ask('bill', { images, lang: values(form).lang });
        ['previous', 'present', 'multiplier', 'units', 'export_units', 'load_kw', 'arrears', 'amount', 'disco', 'month', 'reference', 'name', 'address'].forEach((k) => setVal(form, k, ai[k]));
        if (ai.import_units !== null && ai.import_units !== undefined) setVal(form, 'units', ai.import_units);
        if (ai.export_units > 0) $('[name=solar]', form).checked = true;
        say(status, 'Done. Compare the numbers with your bill and correct any that are wrong.', 'ok');
        st.go(1);
        render();
      } catch (err) { say(status, err.message, 'bad'); st.go(1); } finally { busy(readBtn, false); photo.scan(false); }
    }
    form.addEventListener('input', (e) => { if (e.target.name !== 'lang') render(); });
    form.addEventListener('change', (e) => { if (e.target.name !== 'lang') render(); });
    root.replaceChildren(layout(h('div', { class: 'card wb-card' }, form), res.el));
    render();
  }

  // ============================================================ 3. Quotation
  function quoteTool() {
    const saved = store('sr_wb_company') || {};
    const co = {
      co_name: saved.co_name ?? CFG.company ?? '', co_phone: saved.co_phone ?? '', co_address: saved.co_address ?? CFG.city ?? '',
    };
    const status = sayEl();
    const makeBtn = btn('Make the quotation', '', onMake, 'sparkle');
    const left = h('div', { class: 'wb-stack' },
      h('div', { class: 'card wb-card' },
        h('header', { class: 'wb-ph' }, h('span', { class: 'wb-pi' }, ic('building', 20)), h('div', null, h('h2', null, 'Your company'), h('p', null, 'Printed on the quotation. Kept on this device.'))),
        h('div', { class: 'wb-grid' }, fld({ name: 'co_name', label: 'Company name', value: co.co_name }), fld({ name: 'co_phone', label: 'Phone', type: 'tel', value: co.co_phone }), fld({ name: 'co_address', label: 'City or address', value: co.co_address, wide: true }))),
      h('div', { class: 'card wb-card' },
        h('header', { class: 'wb-ph' }, h('span', { class: 'wb-pi' }, ic('doc', 20)), h('div', null, h('h2', null, 'The job'), h('p', null, 'Describe it in your own words, in English, Urdu or Roman Urdu.'))),
        fld({ name: 'note', label: 'Describe the job', rows: 4, ph: '10 kW on-grid for Mr Ali, DHA Lahore. 18 panels 585 W at 34 per watt, one 10 kW inverter 215000, L2 structure 45000, cables and breakers 38000, installation 40000.' }),
        h('details', { class: 'wb-more' }, h('summary', null, 'My usual rates', h('small', null, CFG.rates ? 'from your Settings' : 'optional')),
          fld({ name: 'rates', label: 'Rate list', rows: 4, value: CFG.rates || '', ph: 'Panels Rs 34 per watt\nInverter Rs 21000 per kW' }),
          h('p', { class: 'wb-fine' }, 'Only prices from your note or this list are used. A line without a price stays empty.')),
        h('div', { class: 'wb-row' }, makeBtn, btn('Start a blank one', 'ghost sm', () => open(), 'plus')), status));
    const cform = h('div', null, left);
    $$('[name^=co_]', cform).forEach((i) => i.addEventListener('input', () => { store('sr_wb_company', { co_name: $('[name=co_name]', cform).value, co_phone: $('[name=co_phone]', cform).value, co_address: $('[name=co_address]', cform).value }); head(); }));

    // the paper
    const paper = h('div', { class: 'wb-paper doc-paper' });
    const wrap = h('div', { class: 'wb-out' });
    let lines = [];
    const rs = L.money.rs;
    const hdName = h('h3', { class: 'co' }), hdSub = h('p', null), hdNum = h('b', null), hdDate = h('small', null, today());
    function head() {
      hdName.textContent = $('[name=co_name]', cform).value || 'Your company';
      hdSub.textContent = [$('[name=co_address]', cform).value, $('[name=co_phone]', cform).value].filter(Boolean).join(' · ');
    }
    const meta = h('div', { class: 'wb-grid' }, fld({ name: 'customer', label: 'Customer' }), fld({ name: 'city', label: 'City' }), fld({ name: 'kw', label: 'System size', unit: 'kW', mode: 'decimal' }));
    const tbody = h('tbody');
    const table = h('table', { class: 'wb-lines' }, h('thead', null, h('tr', null, ['Item', 'Qty', 'Unit', 'Price each (Rs)', 'Amount', ''].map((x) => h('th', null, x)))), tbody);
    const disc = fld({ name: 'discount', label: 'Discount', unit: 'Rs', mode: 'decimal' });
    const totalEl = h('b', { class: 'big' }, 'Rs 0');
    const missEl = h('p', { class: 'wb-say warn' });
    const terms = fld({ name: 'terms', label: 'Terms (optional)', rows: 3, ph: 'Validity, payment terms, warranty' });
    const clean = () => lines.filter((l) => l.name || l.price);
    function totals() {
      $$('tr', tbody).forEach((tr, i) => {
        const l = lines[i], q = L.money.num(l.qty), p = L.money.num(l.price);
        $('[data-a]', tr).textContent = q !== null && p !== null ? rs(q * p) : '';
      });
      const t = L.money.quoteTotals(clean(), $('[name=discount]', paper).value);
      totalEl.textContent = rs(t.total);
      missEl.textContent = t.missing ? `${t.missing} line${t.missing > 1 ? 's have' : ' has'} no price and is not in the total.` : '';
      return t;
    }
    function drawLines() {
      tbody.replaceChildren(...lines.map((l, i) => {
        const inp = (k, mode, label) => { const e = h('input', { value: l[k] ?? '', inputmode: mode, 'aria-label': label }); e.addEventListener('input', () => { l[k] = e.value; totals(); }); return e; };
        const cell = (lab, kid, cls) => h('td', { 'data-l': lab, class: cls }, kid);
        return h('tr', { style: `--i:${i}` }, cell('Item', inp('name', 'text', 'Item'), 'nm'), cell('Qty', inp('qty', 'decimal', 'Quantity')), cell('Unit', inp('unit', 'text', 'Unit')), cell('Price each (Rs)', inp('price', 'decimal', 'Price each')),
          cell('Amount', h('span', { 'data-a': true }), 'am'), h('td', { class: 'x' }, h('button', { type: 'button', 'aria-label': 'Remove line', onclick: () => { lines.splice(i, 1); drawLines(); } }, ic('x', 14))));
      }));
      totals();
    }
    paper.append(h('div', { class: 'wb-dh' }, h('div', null, hdName, hdSub), h('div', { class: 'r' }, h('span', { class: 'tag' }, 'Quotation'), hdNum, hdDate)), meta, h('div', { class: 'wb-tw' }, table),
      h('div', { class: 'wb-row' }, btn('Add a line', 'ghost sm', () => { lines.push({ qty: 1, unit: 'pc' }); drawLines(); $$('tr:last-child input', tbody)[0]?.focus(); }, 'plus')),
      h('div', { class: 'wb-tot' }, disc, h('div', { class: 'tt' }, h('span', null, 'Total'), totalEl)), missEl, terms,
      h('div', { class: 'wb-row' }, btn('Print or save PDF', '', () => print(), 'printer'), btn('Copy as a message', 'ghost sm', (e) => copyText(e.currentTarget, message()), 'copy')));
    paper.addEventListener('input', (e) => { if (e.target.name === 'discount') totals(); });
    function open(d = {}) {
      lines = (d.items?.length ? d.items.slice(0, 40) : [{ qty: 1, unit: 'pc' }]).map((x) => ({ name: x.name ?? '', qty: x.qty ?? 1, unit: x.unit ?? 'pc', price: x.price ?? '' }));
      setVal(paper, 'customer', d.customer, false); setVal(paper, 'city', d.city, false); setVal(paper, 'kw', d.kw, false); setVal(paper, 'terms', d.notes, false);
      const n = new Date();
      hdNum.textContent = `Q-${n.toISOString().slice(2, 10).replace(/-/g, '')}-${String(n.getHours()).padStart(2, '0')}${String(n.getMinutes()).padStart(2, '0')}`;
      head(); drawLines();
      wrap.replaceChildren(paper);
      wrap.scrollIntoView({ block: 'start', behavior: reduced ? 'auto' : 'smooth' });
    }
    const collect = () => ({ c: values(cform), q: values(paper), items: clean(), t: totals() });
    function message() {
      const { c, q, items, t } = collect();
      return [`${c.co_name || 'Solar quotation'}: quotation ${hdNum.textContent}`, q.customer ? `For ${q.customer}${q.kw ? `, ${q.kw} kW system` : ''}` : q.kw ? `${q.kw} kW system` : '', '', ...items.map((l) => `- ${l.name} x ${l.qty} ${l.unit}`), '', `${t.missing ? 'Total of priced items' : 'Total'}: ${rs(t.total)}`, q.terms, c.co_phone ? `Contact: ${c.co_phone}` : ''].filter((x, i) => x !== '' || i === 2).join('\n');
    }
    function print() {
      const { c, q, items, t } = collect();
      printDoc(h('div', { class: 'doc-head' }, h('div', null, h('h1', null, c.co_name || 'Solar quotation'), h('p', null, [c.co_address, c.co_phone].filter(Boolean).join(', '))), h('div', null, h('h2', null, 'Quotation'), h('p', null, hdNum.textContent), h('p', null, today()))),
        h('p', null, `For: ${[q.customer, q.city].filter(Boolean).join(', ') || '-'}${q.kw ? `. System size: ${q.kw} kW` : ''}`),
        h('table', null, h('thead', null, h('tr', null, ['#', 'Item', 'Qty', 'Unit', 'Price each', 'Amount'].map((x) => h('th', null, x)))),
          h('tbody', null, items.map((l, i) => { const p = L.money.num(l.price), n = L.money.num(l.qty); return h('tr', null, [i + 1, l.name, l.qty, l.unit, p === null ? '' : rs(p), p === null || n === null ? 'To be confirmed' : rs(p * n)].map((x) => h('td', null, String(x)))); })),
          h('tfoot', null, t.discount ? h('tr', null, h('th', { colspan: 5 }, 'Discount'), h('td', null, `- ${rs(t.discount)}`)) : null, h('tr', null, h('th', { colspan: 5 }, t.missing ? 'Total of priced items' : 'Total'), h('th', null, rs(t.total))))),
        q.terms ? h('div', null, h('h2', null, 'Terms'), h('pre', null, q.terms)) : null, h('div', { class: 'sign' }, h('span', null, `For ${c.co_name || 'the installer'}`), h('span', null, 'Customer')));
    }
    async function onMake() {
      const note = $('[name=note]', cform).value.trim();
      if (note.length < 10) { say(status, 'Describe the job first.', 'warn'); return; }
      const rates = $('[name=rates]', cform).value.trim();
      busy(makeBtn, true, 'Making the quotation');
      say(status, '');
      try {
        open(await ask('quote', { text: rates ? `${note}\n\nMy rate list:\n${rates}` : note }));
        say(status, 'Done. Check every line and price before you send it.', 'ok');
      } catch (err) { say(status, err.message, 'bad'); } finally { busy(makeBtn, false); }
    }
    wrap.append(empty('Your quotation appears here', 'Describe the job and press Make the quotation, or start a blank one. You can change every line.'));
    root.replaceChildren(layout(cform, wrap, 'quote'));
  }

  // ============================================================ 4. Inverter errors
  function faultTool() {
    const photo = photoTile({ label: 'Photo of the screen', hint: 'Optional if you type the code' });
    const status = sayEl();
    const go = btn('Explain this error', '', onGo, 'sparkle');
    const body = h('div', { class: 'wb-stack' },
      h('div', { class: 'wb-alert' }, ic('alert', 20), h('p', null, h('b', null, 'Smoke, burning smell, sparks or a swollen battery? '), 'Stay away and call a qualified technician now. In a fire call 1122.')),
      photo.el,
      h('div', { class: 'wb-grid' }, fld({ name: 'brand', label: 'Inverter brand and model', ph: 'For example Growatt SPF 5000' }), fld({ name: 'lang', label: 'Answer in', options: [['en', 'English'], ['ur', 'اردو (Urdu)']] }), fld({ name: 'what', label: 'Error code or what is happening', rows: 3, wide: true, ph: 'Shows F08 and the fan runs, no output' })),
      h('div', { class: 'wb-row' }, go), status, disclose());
    const form = h('form', { onsubmit: (e) => { e.preventDefault(); onGo(); } }, h('div', { class: 'card wb-card' }, h('header', { class: 'wb-ph' }, h('span', { class: 'wb-pi' }, ic('terminal', 20)), h('div', null, h('h2', null, 'What does the inverter show?'), h('p', null, 'A photo of the screen, the code, or a few words about what happens.'))), body));
    const res = resultCard();
    const list = (v) => (Array.isArray(v) ? v.slice(0, 8).map(String) : []);
    function show(d, lang) {
      const ur = lang === 'ur';
      const T = ur ? { causes: 'عام وجوہات', checks: 'محفوظ طریقے سے دیکھیں' } : { causes: 'Usual causes', checks: 'Safe things to check' };
      const title = [d.brand, d.code].filter(Boolean).join(' ') || 'Your error';
      const blk = (t, items, cls) => (items.length ? h('div', { class: `wb-list ${cls || ''}` }, h('h4', null, t), h('ol', null, items.map((x, i) => h('li', { style: `--i:${i}` }, x)))) : null);
      const content = () => h('div', { dir: ur ? 'rtl' : 'ltr', lang: ur ? 'ur' : 'en', class: 'wb-expl' }, h('p', { class: 'lead' }, String(d.meaning || '')), blk(T.causes, list(d.causes)), blk(T.checks, list(d.checks), 'safe'));
      res.set([
        banner(d.danger ? 'bad' : d.confidence === 'high' ? 'info' : 'warn', title, d.danger ? 'This can be dangerous. Do not touch the system. Call a qualified technician now.' : d.confidence === 'high' ? 'What it usually means, and what is safe to check first' : 'Not certain for this brand. Compare it with the manual before acting.',
          btn('Print', 'ghost sm light', () => printDoc(h('h1', null, title), content()), 'printer')),
        content(),
        note('Written by an automatic reader and can be wrong. The inverter’s manual and a qualified technician come first. Never open the inverter or touch solar wiring.'),
      ], [d.danger ? 'bad' : d.confidence === 'high' ? 'info' : 'warn', title]);
    }
    async function onGo() {
      const images = photo.get().map((data) => ({ label: 'inverter screen', data }));
      const v = values(form);
      if (!images.length && !v.what) { say(status, 'Add a photo of the screen or type the code.', 'warn'); return; }
      busy(go, true, 'Looking it up');
      photo.scan(true);
      say(status, '');
      try { show(await ask('fault', { images, lang: v.lang, text: `${v.brand ? `Inverter: ${v.brand}\n` : ''}${v.what}` }), v.lang); } catch (err) { say(status, err.message, 'bad'); } finally { busy(go, false); photo.scan(false); }
    }
    res.set(empty('The explanation appears here', 'Add a photo of the screen or type the code, then press Explain this error.'));
    root.replaceChildren(layout(form, res.el));
  }

  // ============================================================ 5. Load extension
  function loadTool() {
    const photo = photoTile({ label: 'Photo of your latest bill', hint: 'Optional. Fills in the details' });
    const status = sayEl();
    const readBtn = btn('Read the bill', '', onRead, 'sparkle');
    const first = h('div', null, photo.el, h('div', { class: 'wb-row' }, readBtn), status, disclose(), note('Cover any CNIC number before you take the photo.'));
    const details = h('div', null,
      h('div', { class: 'wb-grid' }, fld({ name: 'disco', label: 'Electricity company', ph: 'LESCO, K-Electric, IESCO...' }), fld({ name: 'office', label: 'Office or sub division' }), fld({ name: 'reference', label: 'Reference number' }), fld({ name: 'tariff', label: 'Tariff' }),
        fld({ name: 'name', label: 'Name on the bill' }), fld({ name: 'phone', label: 'Phone', type: 'tel' }), fld({ name: 'address', label: 'Address', wide: true })),
      h('div', { class: 'wb-grid' }, fld({ name: 'load', label: 'Sanctioned load now', unit: 'kW', mode: 'decimal' }), fld({ name: 'wantLoad', label: 'Load you want', unit: 'kW', mode: 'decimal' }), check('wantThree', 'Change to a three phase connection'), fld({ name: 'reason', label: 'Reason (optional)', rows: 2, wide: true, ph: 'For example, adding a 10 kW solar system' })));
    const form = h('form', { onsubmit: (e) => e.preventDefault() });
    const st = stepper([
      { title: 'Your bill', icon: 'receipt', desc: 'A photo fills in your name, reference and load.', body: first, optional: true, done: () => photo.get().length },
      { title: 'Details', icon: 'bolt', desc: 'What you want the company to change.', body: details, done: () => $('[name=wantLoad]', form).value || $('[name=wantThree]', form).checked },
    ]);
    form.append(st.el);
    const res = resultCard();
    const area = paperTA('', 20);
    const sheet = h('div', { class: 'wb-paper slim' }, h('h4', null, 'Your application'), h('p', { class: 'wb-fine' }, 'You can edit it here before printing. Attach a copy of your latest bill and CNIC.'), area,
      h('div', { class: 'wb-row' }, btn('Print or save PDF', '', () => printDoc(h('pre', null, area.value)), 'printer'), btn('Copy', 'ghost sm', (e) => copyText(e.currentTarget, area.value), 'copy')));
    let shown = false;
    function render() {
      st.refresh();
      const letter = L.bill.loadLetter(values(form), today());
      if (!letter) { shown = false; res.set(empty('Your application appears here', 'Enter the load you want, or choose three phase. The letter writes itself.')); return; }
      area.value = letter;
      if (!shown) { res.set(sheet); shown = true; }
    }
    async function onRead() {
      const images = photo.get().map((data) => ({ label: 'bill', data }));
      if (!images.length) { say(status, 'Add a photo of the bill first.', 'warn'); return; }
      busy(readBtn, true, 'Reading the bill');
      photo.scan(true);
      say(status, '');
      try {
        const d = await ask('bill', { images });
        const map = { disco: d.disco, reference: d.reference, name: d.name, address: d.address, tariff: d.tariff, load: d.load_kw };
        Object.entries(map).forEach(([k, v]) => setVal(form, k, v));
        if (d.phase === 'single') $('[name=wantThree]', form).checked = true;
        say(status, d.phase === 'single' ? 'Filled in. This is a single phase connection, so three phase is ticked.' : 'Filled in. Check each box against the bill.', 'ok');
        st.go(1);
        render();
      } catch (err) { say(status, err.message, 'bad'); } finally { busy(readBtn, false); photo.scan(false); }
    }
    form.addEventListener('input', render);
    form.addEventListener('change', render);
    root.replaceChildren(layout(h('div', { class: 'card wb-card' }, form), res.el));
    render();
  }

  ({ 'solar-setup-checker': setupTool, 'electricity-bill-checker': billTool, 'solar-quotation-maker': quoteTool, 'inverter-error-codes': faultTool, 'load-extension-application': loadTool })[CFG.tool]?.();
}
