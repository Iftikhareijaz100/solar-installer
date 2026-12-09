// Heavy motion layer. Loaded after the first paint, never blocks content.
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const root = document.documentElement;

// Smooth scroll
if (!reduced) {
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
    lenis.scrollTo(el, { offset: -78, duration: 1.4, easing: (x) => 1 - Math.pow(1 - x, 4) });
    history.replaceState(null, '', u.hash);
  });
}

// Arriving on a #section link (for example from the Limits page): land exactly on that section
// once smooth scroll and pinned sections are ready, so it never ends up at the top or mid-way.
if (location.hash.length > 1) {
  let target = null;
  try { target = document.querySelector(location.hash); } catch (_) {}
  if (target) {
    const land = () => window.scrollTo(0, Math.max(0, target.getBoundingClientRect().top + window.scrollY - 162));
    land();
    requestAnimationFrame(land);
    setTimeout(land, 250);
    setTimeout(land, 900);
  }
}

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

ScrollTrigger.refresh();
