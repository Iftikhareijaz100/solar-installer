// The roof: panels in perspective, lit by a sun the visitor can steer. One clock (gsap ticker).
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const mix = (a, b, t) => a + (b - a) * t;

export function initField({ gsap, hero, canvas, sun, reduced }) {
  const ctx = canvas.getContext('2d');
  let R = 8, C = 15;
  let W = 0, H = 0, hw = 1, hh = 1, visible = true, fx = 0.76, tx = 0.76, lastPointer = -1e9, scrollP = 0, t0 = performance.now();

  function size() {
    const dpr = Math.min(devicePixelRatio || 1, 2);
    const r = canvas.getBoundingClientRect();
    hw = hero.clientWidth; hh = hero.clientHeight;
    if (hw < 700) { R = 6; C = 9; } else { R = 8; C = 15; }
    W = r.width; H = r.height;
    canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    draw(performance.now());
  }

  function P(i, j) {
    const t = i / R;
    const y = H * 0.1 + (H - H * 0.1) * Math.pow(t, 1.75);
    const half = W * (0.2 + 0.98 * Math.pow(t, 1.25));
    return [W * 0.5 + (j / C - 0.5) * 2 * half, y];
  }

  function draw(now) {
    const time = (now - t0) / 1000;
    const gr = ctx.createLinearGradient(0, 0, 0, H); gr.addColorStop(0, '#0e1a4a'); gr.addColorStop(1, '#070d28');
    ctx.fillStyle = gr; ctx.fillRect(0, 0, W, H);
    const lightX = fx * hw; // canvas spans full width
    const sweep = ((time * 0.09) % 1.7) - 0.35;
    const g = 0.07;
    for (let i = 0; i < R; i++) {
      const row = (i + 0.5) / R;
      for (let j = 0; j < C; j++) {
        const a = P(i + g, j + g), b = P(i + g, j + 1 - g), c = P(i + 1 - g, j + 1 - g), d = P(i + 1 - g, j + g);
        const cx = (a[0] + b[0] + c[0] + d[0]) / 4;
        const dx = (cx - lightX) / (W * 0.2);
        let f = Math.exp(-dx * dx) * (0.55 + 0.45 * row);
        const sw = Math.exp(-Math.pow(cx / W + row * 0.25 - sweep, 2) / 0.006) * 0.22;
        f = clamp(f + sw, 0, 1);
        const r0 = mix(18 + 10 * row, 255, f * 0.88), g0 = mix(40 + 12 * row, 196, f * 0.85), b0 = mix(112 + 20 * row, 78, f * 0.9);
        ctx.fillStyle = `rgb(${r0 | 0},${g0 | 0},${b0 | 0})`;
        ctx.beginPath(); ctx.moveTo(a[0], a[1]); ctx.lineTo(b[0], b[1]); ctx.lineTo(c[0], c[1]); ctx.lineTo(d[0], d[1]); ctx.closePath(); ctx.fill();
        // silicon cells
        ctx.strokeStyle = `rgba(${mix(120, 255, f) | 0},${mix(160, 230, f) | 0},255,${0.16 + 0.3 * f})`;
        ctx.lineWidth = 1;
        ctx.beginPath();
        for (let k = 1; k < 4; k++) {
          const u = k / 4;
          const p1 = [mix(a[0], b[0], u), mix(a[1], b[1], u)], p2 = [mix(d[0], c[0], u), mix(d[1], c[1], u)];
          ctx.moveTo(p1[0], p1[1]); ctx.lineTo(p2[0], p2[1]);
        }
        const m1 = [mix(a[0], d[0], 0.5), mix(a[1], d[1], 0.5)], m2 = [mix(b[0], c[0], 0.5), mix(b[1], c[1], 0.5)];
        ctx.moveTo(m1[0], m1[1]); ctx.lineTo(m2[0], m2[1]);
        ctx.stroke();
        ctx.strokeStyle = `rgba(255,255,255,${0.1 + 0.4 * f})`;
        ctx.beginPath(); ctx.moveTo(a[0], a[1]); ctx.lineTo(b[0], b[1]); ctx.lineTo(c[0], c[1]); ctx.lineTo(d[0], d[1]); ctx.closePath(); ctx.stroke();
      }
    }
  }

  function placeSun() {
    const x = fx * hw;
    const arc = 1 - Math.pow(2 * fx - 1, 2);
    const y = hh * (0.5 - 0.4 * arc) + scrollP * hh * 0.55;
    sun.style.setProperty('--sx', x.toFixed(1) + 'px');
    sun.style.setProperty('--sy', y.toFixed(1) + 'px');
  }

  size();
  placeSun();
  new ResizeObserver(size).observe(hero);
  if (reduced) return { setScroll() {} };

  new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { threshold: 0 }).observe(hero);
  hero.addEventListener('pointermove', (e) => {
    const r = hero.getBoundingClientRect();
    tx = clamp((e.clientX - r.left) / r.width, 0.12, 0.92);
    lastPointer = performance.now();
  }, { passive: true });

  let skip = 0;
  gsap.ticker.add((_, dt) => {
    if (!visible) return;
    const now = performance.now();
    // 30 fps while the sun drifts on its own, full rate while the visitor steers it
    if (now - lastPointer > 3500 && (skip ^= 1)) return;
    if (now - lastPointer > 3500) tx = 0.58 + 0.34 * Math.sin(((now - t0) / 1000) * 0.2);
    fx += (tx - fx) * Math.min(1, dt * 0.0045 + 0.02);
    placeSun();
    draw(now);
  });

  return { setScroll(p) { scrollP = clamp(p, 0, 1); } };
}
