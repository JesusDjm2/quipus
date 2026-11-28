/**
 * Fondo andino interactivo.
 * Scripts clásicos (no módulos): comparten el ámbito global y se cargan en orden
 * desde explorer.blade.php → app.js, andean-background.js, games.js, main.js.
 */

function initAndeanBackground() {
  const container = document.getElementById('andeanBg');
  if (!container) return;

  const motifs = [
    // Chakana (Cruz Andina)
    `<svg viewBox="0 0 48 48" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M18 4h12v8h6v6h8v12h-8v6h-6v8H18v-8h-6v-6H4V18h8v-6h6V4z"/><circle cx="24" cy="24" r="4"/></svg>`,
    // Quipu colgante con nudos
    `<svg viewBox="0 0 48 48" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 10h36"/><path d="M14 10v24"/><circle cx="14" cy="20" r="2.4" fill="currentColor"/><path d="M24 10v30"/><rect x="22" y="22" width="4" height="7" rx="1.5"/><path d="M34 10v20"/><circle cx="34" cy="18" r="2.2" fill="currentColor"/><circle cx="34" cy="24" r="2.2" fill="currentColor"/></svg>`,
    // Nudo en ocho (E)
    `<svg viewBox="0 0 48 48" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M24 4v10m0 20v10"/><path d="M24 14c5 0 7 4 0 10c-7 6-5 10 0 10s7-4 0-10c-7-6-5-10 0-10z"/></svg>`,
    // Tokapu escalonado
    `<svg viewBox="0 0 48 48" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="8" y="8" width="32" height="32" rx="3"/><path d="M14 30h6v-6h6v-6h8"/><circle cx="24" cy="24" r="2.2" fill="currentColor"/></svg>`,
    // Inti geométrico
    `<svg viewBox="0 0 48 48" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="24" cy="24" r="8"/><path d="M24 4v6M24 38v6M4 24h6M38 24h6M10 10l4 4M34 34l4 4M38 10l-4 4M14 34l-4 4"/></svg>`,
    // Apu / Montaña escalonada
    `<svg viewBox="0 0 48 48" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"><path d="M4 38L16 14l8 12 8-16 12 28H4z"/><path d="M16 14l4 8h-8l4-8z"/></svg>`,
    // Nudo largo (L)
    `<svg viewBox="0 0 48 48" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M24 4v10m0 20v10"/><rect x="18" y="14" width="12" height="20" rx="5"/><path d="M18 20h12M18 25h12M18 30h12"/></svg>`,
  ];

  const COUNT = 49;
  const colorClasses = ['c1', 'c2', 'c3'];
  const items = [];
  const vw = () => window.innerWidth;
  const vh = () => window.innerHeight;

  container.innerHTML = `<svg id="andeanThreads" class="andean-threads" aria-hidden="true"></svg>` + Array.from({ length: COUNT }, (_, idx) => {
    const svg = motifs[idx % motifs.length];
    const cls = colorClasses[idx % colorClasses.length];
    return `<span class="andean-icon ${cls}">${svg}</span>`;
  }).join('');
  const threadsSvg = document.getElementById('andeanThreads');

  const els = Array.from(container.querySelectorAll('.andean-icon'));
  els.forEach((el, idx) => {
    // Distribución uniforme 7x7 con ligero jitter para cubrir toda la pantalla
    const cols = 7;
    const rows = 7;
    const col = idx % cols;
    const row = Math.floor(idx / cols);
    const homePctX = ((col + 0.5) / cols) + (Math.sin(idx * 3.1) * 0.045);
    const homePctY = ((row + 0.5) / rows) + (Math.cos(idx * 2.7) * 0.045);
    const x = homePctX * vw();
    const y = homePctY * vh();
    items.push({
      el,
      homePctX,
      homePctY,
      x,
      y,
      vx: 0,
      vy: 0,
      phase: idx * 0.85,
      floatSpeed: 0.008 + (idx % 5) * 0.002,
      rot: 0,
      scale: 0.88 + (idx % 3) * 0.08,
    });
  });

  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    items.forEach((it) => {
      it.el.style.transform = `translate3d(${it.x}px, ${it.y}px, 0) scale(${it.scale})`;
    });
    return;
  }

  const mouse = { x: -9999, y: -9999, active: false, isIdle: false };
  let idleTimer = null;

  window.addEventListener('pointermove', (e) => {
    const moved = Math.hypot(e.clientX - mouse.x, e.clientY - mouse.y);
    mouse.x = e.clientX;
    mouse.y = e.clientY;
    mouse.active = true;
    if (moved < 3 && mouse.isIdle) return;
    mouse.isIdle = false;
    clearTimeout(idleTimer);
    idleTimer = setTimeout(() => {
      if (mouse.active) mouse.isIdle = true;
    }, 500);
  }, { passive: true });

  window.addEventListener('pointerleave', () => {
    mouse.active = false;
    mouse.isIdle = false;
    clearTimeout(idleTimer);
  });

  let tick = 0;
  let idleBlend = 0;
  let orbitMap = null;

  function step() {
    tick += 1;
    const w = vw();
    const h = vh();

    if (mouse.active && mouse.isIdle) {
      idleBlend = Math.min(1, idleBlend + (1 - idleBlend) * 0.025);
      if (!orbitMap) {
        const ranked = items
          .map((it, idx) => ({
            idx,
            d2: (it.x - mouse.x) ** 2 + (it.y - mouse.y) ** 2,
            ang: Math.atan2(it.y - mouse.y, it.x - mouse.x),
          }))
          .sort((a, b) => a.d2 - b.d2)
          .slice(0, 10)
          .sort((a, b) => a.ang - b.ang);
        orbitMap = new Map();
        ranked.forEach((r, slot) => orbitMap.set(r.idx, { slot, baseAng: r.ang }));
      }
    } else {
      idleBlend = Math.max(0, idleBlend - 0.06);
      if (idleBlend <= 0.01) orbitMap = null;
    }

    const ORBIT_COUNT = 10;
    const PERFECT_RADIUS = 76;
    const spin = tick * 0.012;

    items.forEach((it, idx) => {
      const homeX = it.homePctX * w + Math.sin(tick * it.floatSpeed + it.phase) * 10;
      const homeY = it.homePctY * h + Math.cos(tick * it.floatSpeed * 0.9 + it.phase) * 9;

      let targetX = homeX;
      let targetY = homeY;
      let targetScale = 0.88 + (idx % 3) * 0.08;
      let isNear = false;

      if (orbitMap && orbitMap.has(idx) && idleBlend > 0.01) {
        const { slot } = orbitMap.get(idx);
        const idealAngle = (slot / ORBIT_COUNT) * Math.PI * 2 + spin;
        const ringRadius = 115 - (115 - PERFECT_RADIUS) * idleBlend;
        const orbitX = mouse.x + Math.cos(idealAngle) * ringRadius - 9;
        const orbitY = mouse.y + Math.sin(idealAngle) * ringRadius - 9;
        targetX = homeX + (orbitX - homeX) * idleBlend;
        targetY = homeY + (orbitY - homeY) * idleBlend;
        targetScale = 1 + 0.08 * idleBlend;
        isNear = true;
      } else if (mouse.active) {
        const dx = mouse.x - it.x;
        const dy = mouse.y - it.y;
        const dist = Math.hypot(dx, dy);
        if (dist < 190) {
          const pull = (1 - dist / 190) * 0.25;
          targetX = it.x + dx * pull;
          targetY = it.y + dy * pull;
          targetScale = 1.04;
          isNear = true;
        }
      }

      // Física de resorte suave
      const k = isNear ? (0.022 + 0.028 * idleBlend) : 0.02;
      const friction = 0.88;
      it.vx = (it.vx + (targetX - it.x) * k) * friction;
      it.vy = (it.vy + (targetY - it.y) * k) * friction;
      it.x += it.vx;
      it.y += it.vy;
      it.scale += (targetScale - it.scale) * 0.08;
      it.isNear = isNear;
    });

    // Separación entre pares para que nunca se sobrepongan
    const MIN_GAP = 34;
    for (let i = 0; i < items.length; i++) {
      for (let j = i + 1; j < items.length; j++) {
        const a = items[i];
        const b = items[j];
        const dx = b.x - a.x;
        const dy = b.y - a.y;
        const d2 = dx * dx + dy * dy;
        if (d2 > 0.001 && d2 < MIN_GAP * MIN_GAP) {
          const d = Math.sqrt(d2);
          const push = ((MIN_GAP - d) / d) * 0.35;
          const px = dx * push;
          const py = dy * push;
          a.x -= px;
          a.y -= py;
          b.x += px;
          b.y += py;
        }
      }
    }

    items.forEach((it) => {
      const rot = Math.sin(tick * 0.012 + it.phase) * 8 + it.vx * 0.35;
      it.el.classList.toggle('active', it.isNear);
      it.el.style.transform = `translate3d(${it.x.toFixed(1)}px, ${it.y.toFixed(1)}px, 0) rotate(${rot.toFixed(1)}deg) scale(${it.scale.toFixed(2)})`;
    });

    // Hilos delgados solo hacia el punto del mouse (sin unir íconos entre sí)
    if (threadsSvg) {
      if (mouse.active) {
        const near = items
          .filter((it) => it.isNear)
          .map((it) => ({
            cx: it.x + 9,
            cy: it.y + 9,
            d: Math.hypot(it.x + 9 - mouse.x, it.y + 9 - mouse.y),
          }))
          .filter((p) => p.d < 175);

        if (near.length >= 1) {
          const alphaSpoke = Math.min(0.36, 0.12 + idleBlend * 0.24);
          threadsSvg.innerHTML = near.map((p) => (
            `<line x1="${p.cx.toFixed(1)}" y1="${p.cy.toFixed(1)}" x2="${mouse.x.toFixed(1)}" y2="${mouse.y.toFixed(1)}" stroke="#8c3b2b" stroke-width="0.7" stroke-opacity="${alphaSpoke.toFixed(2)}" stroke-linecap="round"/>`
          )).join('');
        } else {
          threadsSvg.innerHTML = '';
        }
      } else if (threadsSvg.innerHTML !== '') {
        threadsSvg.innerHTML = '';
      }
    }

    requestAnimationFrame(step);
  }

  requestAnimationFrame(step);
}
