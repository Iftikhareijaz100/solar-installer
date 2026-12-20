// Heavy motion layer. Loaded after the first paint, never blocks content.
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const root = document.documentElement;

// Smooth scroll
if (!reduced && !document.querySelector('.tp') && !root.classList.contains('embed')) {
  const y0 = window.scrollY;
  const lenis = new Lenis({ lerp: 0.1, wheelMultiplier: 0.95, anchors: false });
  if (y0 > 0) { lenis.scrollTo(y0, { immediate: true, force: true }); window.scrollTo(0, y0); }
  root.classList.add('lenis', 'lenis-smooth');
  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((t) => lenis.raf(t * 1000));
  gsap.ticker.lagSmoothing(0);
  document.addEventListener('click', (e) => {
    const a = e.target.closest && e.target.closest('a[href*="#"]');
    if (!a) return;
    const u = new URL(a.href, location.href);
    if (u.pathname !== location.pathname || !u.hash || u.hash === '#') return;
    const el = document.querySelector(u.hash);
    if (!el) return;
    e.preventDefault();
    const top = u.hash === '#top';
    lenis.scrollTo(top ? 0 : el, { offset: top ? 0 : -84, duration: top ? 1.6 : 1.2, easing: (x) => 1 - Math.pow(1 - x, 4) });
    history.replaceState(null, '', top ? location.pathname + location.search : u.hash);
  });
}
// Where a page opens is decided once, in Base.astro (window.__placePage). Nothing here moves the page.

// Hero: sun-lit roof, content drifts away on scroll
const hero = document.querySelector('[data-hero]');
if (hero) {
  if (!reduced) {
    gsap.to('[data-hero-copy]', { yPercent: -10, opacity: 0.25, ease: 'none', scrollTrigger: { trigger: hero, start: '20% top', end: 'bottom top', scrub: true } });
  }
}

// Hero depth: layers drift with the pointer, and the sun slides lower as you scroll
if (hero && !reduced) {
  const layers = [...hero.querySelectorAll('.L')].map((el) => ({ el, d: +el.dataset.depth, x: gsap.quickTo(el, 'x', { duration: 1.2, ease: 'power3' }), y: gsap.quickTo(el, 'y', { duration: 1.2, ease: 'power3' }) }));
  if (matchMedia('(hover: hover)').matches) hero.addEventListener('pointermove', (e) => {
    const nx = e.clientX / innerWidth - 0.5, ny = e.clientY / innerHeight - 0.5;
    layers.forEach((l) => { l.x(nx * l.d); l.y(ny * l.d * 0.6); });
  });
  const sun = hero.querySelector('.rise-sun');
  if (sun) gsap.to(sun.parentElement, { y: 70, scale: 1.08, transformOrigin: '50% 50%', ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
}

// Kinetic type band slides sideways as you scroll, two rows in opposite directions
document.querySelectorAll('[data-kinetic]').forEach((band) => {
  if (reduced) return;
  band.querySelectorAll('.row').forEach((row) => {
    const dir = +row.dataset.row;
    const dist = () => Math.max(0, row.scrollWidth - band.clientWidth);
    gsap.fromTo(row, { x: () => (dir > 0 ? 0 : -dist()) }, { x: () => (dir > 0 ? -dist() : 0), ease: 'none', scrollTrigger: { trigger: band, start: 'top bottom', end: 'bottom top', scrub: 0.6, invalidateOnRefresh: true } });
  });
});

// Cards and tiles settle in with a small scale as they enter
if (!reduced) {
  document.querySelectorAll('.c-card, .stage, .demo-grid, .agree').forEach((el) => {
    gsap.from(el, { scale: 0.965, y: 30, duration: 1, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 88%', once: true } });
  });
}

// Gold progress line in the header: the day moves on as you read
const prog = document.querySelector('[data-sunprog]');
if (prog && !reduced) {
  gsap.to(prog, { scaleX: 1, ease: 'none', scrollTrigger: { trigger: document.body, start: 'top top', end: 'bottom bottom', scrub: 0.4 } });
}

// Job journey: scroll walks the sun down the seven steps (large screens only)
const journey = document.querySelector('[data-journey]');
if (journey && !reduced) {
  const mm = gsap.matchMedia();
  mm.add('(min-width: 960px)', () => {
    const panels = [...journey.querySelectorAll('.panel')];
    const stops = [...journey.querySelectorAll('.stop')];
    const track = journey.querySelector('.track');
    const n = panels.length;
    let cur = -1;
    const set = (i) => {
      if (i === cur) return; cur = i;
      panels.forEach((p, k) => p.classList.toggle('on', k === i));
      stops.forEach((s, k) => s.classList.toggle('on', k <= i));
    };
    set(0);
    const st = ScrollTrigger.create({
      trigger: journey, start: 'top top', end: 'bottom bottom', scrub: true,
      onUpdate: (self) => {
        const p = self.progress;
        track.style.setProperty('--p', (Math.max(0, Math.min(n - 1, p * n - 0.5)) / (n - 1)).toFixed(4));
        set(Math.min(n - 1, Math.floor(p * n * 0.999)));
      },
    });
    return () => st.kill();
  });
}

// Magnetic buttons
if (!reduced && matchMedia('(hover: hover)').matches) {
  document.querySelectorAll('[data-magnetic]').forEach((el) => {
    const xTo = gsap.quickTo(el, 'x', { duration: 0.5, ease: 'power3' });
    const yTo = gsap.quickTo(el, 'y', { duration: 0.5, ease: 'power3' });
    el.addEventListener('pointermove', (e) => {
      const r = el.getBoundingClientRect();
      xTo((e.clientX - (r.left + r.width / 2)) * 0.22);
      yTo((e.clientY - (r.top + r.height / 2)) * 0.3);
    });
    el.addEventListener('pointerleave', () => { xTo(0); yTo(0); });
  });
}

// Soft parallax on big glows
if (!reduced) {
  document.querySelectorAll(".glow").forEach((g) => {
    gsap.fromTo(g, { y: -60 }, { y: 80, ease: 'none', scrollTrigger: { trigger: g.parentElement, start: 'top bottom', end: 'bottom top', scrub: true } });
  });
}

// ---------- Scroll story layer (added): every section gets its own movement ----------
if (!reduced) {
  root.classList.add('fx-on');
  const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const mm = gsap.matchMedia();

  // Hero: the house moves closer as you scroll away
  const scene = document.querySelector('[data-scene]');
  if (scene) gsap.to(scene, { scale: 1.14, yPercent: 6, transformOrigin: '50% 100%', ease: 'none', scrollTrigger: { trigger: '[data-hero]', start: 'top top', end: 'bottom top', scrub: true } });

  // The running strip leans with scroll speed
  const strips = document.querySelectorAll('.strip-track, .kinetic .row');
  if (strips.length) {
    const skew = gsap.quickTo(strips, 'skewX', { duration: 0.5, ease: 'power3' });
    ScrollTrigger.create({ onUpdate: (self) => skew(gsap.utils.clamp(-7, 7, self.getVelocity() / -320)) });
  }

  // Page headers on inner pages: text drifts up, the glow and grid drift slower
  document.querySelectorAll('.ph').forEach((ph) => {
    const copy = ph.querySelector('.ph-inner');
    if (copy) gsap.to(copy, { yPercent: -14, opacity: 0.35, ease: 'none', scrollTrigger: { trigger: ph, start: 'top top', end: 'bottom top', scrub: true } });
    const glow = ph.querySelector('.ph-glow');
    if (glow) gsap.to(glow, { yPercent: 25, xPercent: -8, ease: 'none', scrollTrigger: { trigger: ph, start: 'top top', end: 'bottom top', scrub: true } });
    const grid = ph.querySelector('.ph-grid-bg');
    if (grid) gsap.to(grid, { backgroundPosition: '0 80px', ease: 'none', scrollTrigger: { trigger: ph, start: 'top top', end: 'bottom top', scrub: true } });
  });

  // Section headings settle a little slower than the page, which gives depth
  document.querySelectorAll('.band .head').forEach((h) => {
    gsap.fromTo(h, { y: 40 }, { y: -20, ease: 'none', scrollTrigger: { trigger: h, start: 'top bottom', end: 'bottom top', scrub: 0.6 } });
  });

  // Glows and orbs drift
  document.querySelectorAll('.p-orb, .h-orb, .foot-glow').forEach((o) => {
    gsap.fromTo(o, { y: -60 }, { y: 90, ease: 'none', scrollTrigger: { trigger: o.parentElement, start: 'top bottom', end: 'bottom top', scrub: true } });
  });

  // Price band: the light inside the blue shifts as it passes
  const pband = document.querySelector('[data-pband]');
  if (pband) gsap.fromTo(pband, { backgroundPosition: '0% 0%, 0 0' }, { backgroundPosition: '-260px 120px, 0 0', ease: 'none', scrollTrigger: { trigger: pband, start: 'top bottom', end: 'bottom top', scrub: true } });

  // Lists of cards: each card rises in from slightly further away (on top of the CSS reveal)
  document.querySelectorAll('.jobs, .nlist, .plan-grid, .fc-list, .posts .grid, .rel ul, .pfacts, .hl').forEach((list) => {
    const items = [...list.children];
    gsap.from(items, { rotateX: 10, transformPerspective: 900, transformOrigin: '50% 100%', duration: 1.1, ease: 'power3.out', stagger: 0.07, scrollTrigger: { trigger: list, start: 'top 85%', once: true } });
  });

  // The free-check panel and the contact form glide in from the side
  document.querySelectorAll('[data-try], .c-form, .tr-form').forEach((el) => {
    const wide = innerWidth >= 900;
    gsap.from(el, { x: wide ? 60 : 0, y: wide ? 0 : 40, rotate: wide ? 1.5 : 0, opacity: 0, duration: 1.2, ease: 'power3.out', scrollTrigger: { trigger: el, start: 'top 85%', once: true } });
  });

  // Blog covers move inside their frame
  document.querySelectorAll('.cover svg').forEach((svg) => {
    gsap.fromTo(svg, { yPercent: -4, scale: 1.08 }, { yPercent: 4, scale: 1.08, ease: 'none', scrollTrigger: { trigger: svg.parentElement, start: 'top bottom', end: 'bottom top', scrub: true } });
  });

  // Footer headline lights up word by word
  document.querySelectorAll('[data-fill]').forEach((line) => {
    const words = line.querySelectorAll('.fw');
    ScrollTrigger.create({ trigger: line, start: 'top 90%', end: 'top 35%', scrub: true, onUpdate: (self) => {
      const n = Math.round(self.progress * words.length);
      words.forEach((w, i) => { w.style.opacity = i < n ? '1' : ''; });
    } });
  });

  // Cards lean toward the pointer
  if (fine) {
    document.querySelectorAll('.job:not(.more), .plan, .fc-list > li, .posts .card, .feat, .pain, .steps li, .nlist li').forEach((el) => {
      el.classList.add('tilt');
      const rx = gsap.quickTo(el, 'rotationX', { duration: 0.6, ease: 'power3' });
      const ry = gsap.quickTo(el, 'rotationY', { duration: 0.6, ease: 'power3' });
      el.addEventListener('pointerenter', () => gsap.set(el, { transformPerspective: 1000 }), { once: true });
      el.addEventListener('pointermove', (e) => {
        const r = el.getBoundingClientRect();
        ry(((e.clientX - r.left) / r.width - 0.5) * 7);
        rx(-((e.clientY - r.top) / r.height - 0.5) * 7);
      });
      el.addEventListener('pointerleave', () => { rx(0); ry(0); });
    });
  }

  // A day at your company: the section holds still while the sun crosses the sky and the day moves on
  const day = document.querySelector('[data-day]');
  if (day) {
    mm.add('(min-width: 900px) and (min-height: 620px)', () => {
      day.classList.add('pin');
      const track = day.querySelector('[data-dtrack]');
      const stage = day.querySelector('.d-stage');
      const steps = [...day.querySelectorAll('[data-dstep]')];
      const dots = [...day.querySelectorAll('.d-dots li')];
      const path = day.querySelector('[data-darc]');
      const arc = day.querySelector('.d-arc');
      const len = path.getTotalLength();
      const n = steps.length;
      // sky colours through the day: top, horizon
      const keys = [[0, '#22306b', '#f4a988'], [0.25, '#3c70dc', '#cfe0ff'], [0.5, '#2c69ec', '#e6f0ff'], [0.75, '#4a67c9', '#ffd2a3'], [1, '#1d2056', '#ff9271']];
      const hex = (h) => [1, 3, 5].map((k) => parseInt(h.slice(k, k + 2), 16));
      const mix = (a, b, t) => { const x = hex(a), y = hex(b); return `rgb(${x.map((v, k) => Math.round(v + (y[k] - v) * t)).join(',')})`; };
      let cur = -1;
      const set = (p) => {
        let k = 0; while (k < keys.length - 2 && p > keys[k + 1][0]) k++;
        const [p0, a0, b0] = keys[k], [p1, a1, b1] = keys[k + 1], t = Math.min(1, Math.max(0, (p - p0) / (p1 - p0)));
        day.style.setProperty('--sky-a', mix(a0, a1, t));
        day.style.setProperty('--sky-b', mix(b0, b1, t));
        const pt = path.getPointAtLength(len * (0.06 + 0.88 * p));
        const ar = arc.getBoundingClientRect(), sr = stage.getBoundingClientRect();
        const x = ar.left - sr.left + (pt.x / 1000) * ar.width, y = ar.top - sr.top + (pt.y / 400) * ar.height;
        day.style.setProperty('--sunx', x.toFixed(1) + 'px');
        day.style.setProperty('--suny', y.toFixed(1) + 'px');
        day.style.setProperty('--sx', ((x / sr.width) * 100).toFixed(1) + '%');
        day.style.setProperty('--sy', ((y / sr.height) * 100).toFixed(1) + '%');
        const noon = Math.sin(Math.PI * p);
        day.style.setProperty('--noon', noon.toFixed(3));
        day.style.setProperty('--glow', (0.25 + 0.4 * noon).toFixed(3));
        const i = Math.min(n - 1, Math.floor(p * n * 0.999));
        if (i !== cur) { cur = i; steps.forEach((s, j) => s.classList.toggle('on', j === i)); dots.forEach((d, j) => d.classList.toggle('on', j === i)); }
      };
      const st = ScrollTrigger.create({ trigger: track, start: 'top top', end: 'bottom bottom', onUpdate: (self) => set(self.progress), onRefresh: (self) => set(self.progress) });
      set(0);
      return () => { st.kill(); day.classList.remove('pin'); steps.forEach((s, j) => s.classList.toggle('on', j === 0)); ['--sky-a', '--sky-b', '--sunx', '--suny', '--sx', '--sy', '--noon', '--glow'].forEach((v) => day.style.removeProperty(v)); };
    });
  }

  // Big numbers count up when they come into view
  document.querySelectorAll('[data-count]').forEach((el) => {
    const end = +el.dataset.count;
    const o = { v: 0 };
    gsap.to(o, { v: end, duration: 1.6, ease: 'power2.out', scrollTrigger: { trigger: el, start: 'top 85%', once: true }, onUpdate: () => { el.textContent = Math.round(o.v); } });
  });

  // Footer wordmark: letters rise one by one
  const mark = document.querySelector('[data-wordmark]');
  if (mark) gsap.from(mark.querySelectorAll('span'), { yPercent: 110, duration: 1, ease: 'power4.out', stagger: 0.05, scrollTrigger: { trigger: mark, start: 'top 95%', once: true } });

  // Service rows slide in from the side
  document.querySelectorAll('[data-rows] > li').forEach((li, i) => {
    gsap.from(li, { x: i % 2 ? 40 : -40, opacity: 0, duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: li, start: 'top 90%', once: true } });
  });
}

ScrollTrigger.refresh();
