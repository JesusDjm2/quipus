/**
 * Núcleo: estado, utilidades, pestañas, corpus, reto Huánuco, SQL y glosario.
 * Scripts clásicos (no módulos): comparten el ámbito global y se cargan en orden
 * desde explorer.blade.php → app.js, andean-background.js, games.js, main.js.
 */

const API_BASE = document.querySelector('meta[name="api-base"]').getAttribute('content');
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
let colorMap = {};
let allQuipus = [];
let glossaryData = [];
let allColorsList = [];
let activeQuipuCode = null;
let quipuAbortController = null;
let searchDebounceTimer = null;

function escapeHtml(val) {
  if (val === null || val === undefined) return '';
  return String(val)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function animateWithGsap(fn) {
  if (typeof window.gsap === 'undefined') return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  fn(window.gsap);
}

function syncUrlParams(updates) {
  const url = new URL(window.location.href);
  Object.entries(updates).forEach(([k, v]) => {
    if (v === null || v === undefined || v === '') url.searchParams.delete(k);
    else url.searchParams.set(k, String(v));
  });
  window.history.replaceState({}, '', url);
}

function debounce(fn, delay = 250) {
  return (...args) => {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => fn(...args), delay);
  };
}

// Tooltip flotante accesible para cuerdas
const cordTooltip = document.getElementById('cordTooltip');
function showCordTooltip(target, html) {
  cordTooltip.innerHTML = html;
  cordTooltip.classList.add('visible');
  cordTooltip.setAttribute('aria-hidden', 'false');
  const rect = target.getBoundingClientRect();
  const top = Math.max(8, rect.top - cordTooltip.offsetHeight - 8);
  const left = Math.min(window.innerWidth - cordTooltip.offsetWidth - 12, Math.max(8, rect.left + rect.width / 2 - cordTooltip.offsetWidth / 2));
  cordTooltip.style.top = `${top}px`;
  cordTooltip.style.left = `${left}px`;
}
function hideCordTooltip() {
  cordTooltip.classList.remove('visible');
  cordTooltip.setAttribute('aria-hidden', 'true');
}
document.addEventListener('mouseover', (e) => {
  const el = e.target.closest('[data-tooltip]');
  if (el) showCordTooltip(el, el.dataset.tooltip);
});
document.addEventListener('mouseout', (e) => {
  if (e.target.closest('[data-tooltip]')) hideCordTooltip();
});
document.addEventListener('focusin', (e) => {
  const el = e.target.closest('[data-tooltip]');
  if (el) showCordTooltip(el, el.dataset.tooltip);
});
document.addEventListener('focusout', (e) => {
  if (e.target.closest('[data-tooltip]')) hideCordTooltip();
});

// Modal de Metodología y Transparencia
const methodologyDialog = document.getElementById('methodologyDialog');
document.getElementById('openMethodologyBtn').addEventListener('click', () => {
  if (typeof methodologyDialog.showModal === 'function') methodologyDialog.showModal();
});
document.getElementById('closeMethodologyBtn').addEventListener('click', () => methodologyDialog.close());
methodologyDialog.addEventListener('click', (e) => {
  if (e.target === methodologyDialog) methodologyDialog.close();
});

// Modal de Auditoría SQL (accesible desde cabecera, barra lateral, atajo y ?audit=sql)
const sqlAuditDialog = document.getElementById('sqlAuditDialog');
function openSqlAudit() {
  if (sqlAuditDialog.open) return;
  if (methodologyDialog.open) methodologyDialog.close();
  if (typeof sqlAuditDialog.showModal === 'function') sqlAuditDialog.showModal();
  else sqlAuditDialog.setAttribute('open', '');
  syncUrlParams({ audit: 'sql' });
  document.getElementById('sqlInput').focus();
}
function closeSqlAudit() {
  if (sqlAuditDialog.open) sqlAuditDialog.close();
}
sqlAuditDialog.addEventListener('close', () => syncUrlParams({ audit: null }));
sqlAuditDialog.addEventListener('click', (e) => {
  if (e.target === sqlAuditDialog) closeSqlAudit();
});
document.getElementById('closeSqlAuditBtn').addEventListener('click', closeSqlAudit);
document.getElementById('openSqlAuditBtn').addEventListener('click', openSqlAudit);
document.addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.shiftKey && (e.key === 'K' || e.key === 'k')) {
    e.preventDefault();
    sqlAuditDialog.open ? closeSqlAudit() : openSqlAudit();
  }
});

function singleColorCss(token) {
  if (!token) return '#ddd6c7';
  const c = colorMap[token.trim()];
  if (!c) return '#c8bfa8';
  return `rgb(${Math.round(c.r * 255)}, ${Math.round(c.g * 255)}, ${Math.round(c.b * 255)})`;
}

function getCssColor(code) {
  if (!code) return '#ddd6c7';
  const tokens = code.split(/[:\-\/%]/).map((t) => t.trim()).filter(Boolean);
  if (tokens.length <= 1) return singleColorCss(tokens[0]);
  const c1 = singleColorCss(tokens[0]);
  const c2 = singleColorCss(tokens[1]);
  if (code.includes('-')) {
    return `repeating-linear-gradient(135deg, ${c1} 0px, ${c1} 5px, ${c2} 5px, ${c2} 10px)`;
  }
  if (code.includes(':')) {
    return `repeating-linear-gradient(0deg, ${c1} 0px, ${c1} 3px, ${c2} 3px, ${c2} 5px)`;
  }
  if (code.includes('%')) {
    return `linear-gradient(90deg, ${c1} 0%, ${c1} 68%, ${c2} 68%, ${c2} 100%)`;
  }
  return `linear-gradient(180deg, ${c1} 0%, ${c1} 50%, ${c2} 50%, ${c2} 100%)`;
}

function describeColorCode(code) {
  if (!code) return 'Sin color registrado';
  let pattern = '';
  if (code.includes('-')) pattern = ' [Helicoidal (-)]';
  else if (code.includes(':')) pattern = ' [Moteado (:)]';
  else if (code.includes('%')) pattern = ' [Con elemento (%)]';
  const tokens = code.split(/[:\-\/%]/).map((t) => t.trim()).filter(Boolean);
  const names = tokens.map((t) => colorMap[t] ? `${t}: ${colorMap[t].descripcion}` : t).join(' + ');
  return `${names}${pattern}`;
}

function renderColorSwatch(code) {
  return `<span class="swatch" title="${escapeHtml(describeColorCode(code))}" style="background:${getCssColor(code)}"></span>`;
}

let challengeLoaded = false;
let gamesLoaded = false;
let currentTabId = null;
let activeTabTl = null;
const TAB_IDS = ['challenge', 'corpus', 'huanuco', 'glossary', 'games'];

function moveNavIndicator(targetBtn, immediate = false) {
  const indicator = document.getElementById('navIndicator');
  if (!indicator || !targetBtn || window.innerWidth <= 900) return;

  const top = targetBtn.offsetTop;
  const height = targetBtn.offsetHeight;

  if (immediate || typeof window.gsap === 'undefined' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    indicator.style.transform = `translateY(${top}px)`;
    indicator.style.height = `${height}px`;
    indicator.style.opacity = '1';
    return;
  }

  window.gsap.to(indicator, {
    y: top,
    height,
    opacity: 1,
    duration: 0.34,
    ease: 'power3.out',
    overwrite: 'auto',
  });
}

function switchTab(tabId, updateUrl = true) {
  // Enlaces antiguos (?tab=sql / ?tab=queries): la auditoría ahora es un modal.
  if (tabId === 'queries' || tabId === 'sql') {
    tabId = 'challenge';
    openSqlAudit();
  }
  if (!TAB_IDS.includes(tabId)) tabId = 'challenge';

  const prevTabId = currentTabId;
  currentTabId = tabId;

  let activeBtn = null;
  document.querySelectorAll('.sidebar .nav-item').forEach((b) => {
    const isActive = b.dataset.tab === tabId;
    b.classList.toggle('active', isActive);
    b.setAttribute('aria-selected', isActive ? 'true' : 'false');
    if (isActive) activeBtn = b;
  });
  moveNavIndicator(activeBtn, prevTabId === null);

  const activeSection = document.getElementById(`tab-${tabId}`);
  const prevSection = prevTabId && prevTabId !== tabId ? document.getElementById(`tab-${prevTabId}`) : null;
  const canAnimate = typeof window.gsap !== 'undefined' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const isMobile = window.innerWidth <= 900;
  const prevIdx = prevTabId ? TAB_IDS.indexOf(prevTabId) : 0;
  const nextIdx = TAB_IDS.indexOf(tabId);
  const dir = nextIdx >= prevIdx ? 1 : -1;

  if (activeTabTl) {
    activeTabTl.kill();
    activeTabTl = null;
  }

  const showNewSection = () => {
    TAB_IDS.forEach((id) => {
      const el = document.getElementById(`tab-${id}`);
      if (el) el.classList.toggle('hidden', id !== tabId);
    });
    if (!activeSection) return;

    if (!canAnimate) return;

    const g = window.gsap;
    const innerBlocks = activeSection.querySelectorAll(':scope > .card, :scope > .games-grid > .game-card, :scope > .card .guide-card, :scope > .card .summary-box');
    const tl = g.timeline({ defaults: { overwrite: 'auto' } });
    activeTabTl = tl;

    const enterFrom = isMobile
      ? { opacity: 0, x: 26 * dir, scale: 0.99 }
      : { opacity: 0, y: 22 * dir, scale: 0.988 };
    const enterTo = { opacity: 1, x: 0, y: 0, scale: 1, duration: 0.36, ease: 'power3.out', clearProps: 'transform,opacity' };

    tl.fromTo(activeSection, enterFrom, enterTo);
    if (innerBlocks.length > 0 && innerBlocks.length <= 14) {
      tl.fromTo(
        innerBlocks,
        { opacity: 0, y: 14 },
        { opacity: 1, y: 0, duration: 0.3, stagger: 0.04, ease: 'power2.out', clearProps: 'transform,opacity' },
        '-=0.22'
      );
    }
  };

  if (prevSection && canAnimate) {
    const g = window.gsap;
    const exitTo = isMobile
      ? { opacity: 0, x: -20 * dir, scale: 0.99, duration: 0.16, ease: 'power2.in' }
      : { opacity: 0, y: -14 * dir, scale: 0.992, duration: 0.16, ease: 'power2.in' };

    activeTabTl = g.timeline({
      onComplete: () => {
        g.set(prevSection, { clearProps: 'transform,opacity' });
        showNewSection();
      },
    });
    activeTabTl.to(prevSection, exitTo);
  } else {
    showNewSection();
  }

  if (updateUrl) syncUrlParams({ tab: tabId });
  if (tabId === 'challenge' && !challengeLoaded) {
    challengeLoaded = true;
    loadChallengeAnalysis();
  }
  if (tabId === 'games' && !gamesLoaded) {
    gamesLoaded = true;
    initGamesTab();
  }
}

window.addEventListener('resize', () => {
  const activeBtn = document.querySelector('.sidebar .nav-item.active');
  if (activeBtn) moveNavIndicator(activeBtn, true);
});

const tabButtons = Array.from(document.querySelectorAll('.sidebar .nav-item'));
tabButtons.forEach((btn, idx) => {
  btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  btn.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowDown' || e.key === 'ArrowRight' || e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
      e.preventDefault();
      const forward = e.key === 'ArrowDown' || e.key === 'ArrowRight';
      const nextIdx = forward
        ? (idx + 1) % tabButtons.length
        : (idx - 1 + tabButtons.length) % tabButtons.length;
      tabButtons[nextIdx].focus();
      switchTab(tabButtons[nextIdx].dataset.tab);
    }
  });
});

document.getElementById('openSqlAuditShortcut')?.addEventListener('click', openSqlAudit);

async function init() {
  try {
    const res = await fetch(`${API_BASE}/summary`);
    const data = await res.json();
    allColorsList = data.colors || [];
    allColorsList.forEach((c) => { colorMap[c.codigo] = c; });
    glossaryData = data.glossary || [];

    const s = data.stats;
    const pctVal = ((s.cuerdas_con_valor / s.total_cuerdas) * 100).toFixed(1);
    const pctCol = ((s.cuerdas_con_color / s.total_cuerdas) * 100).toFixed(1);
    document.getElementById('statsBar').innerHTML = `
      <div class="stat"><strong>${s.total_quipus}</strong><span>quipus en el corpus</span></div>
      <div class="stat"><strong>${s.total_cuerdas.toLocaleString()}</strong><span>cuerdas en todos los niveles</span></div>
      <div class="stat"><strong>${pctVal}%</strong><span>con valor numérico · resto <code>NULL</code>, no 0</span></div>
      <div class="stat"><strong>${pctCol}%</strong><span>con código de color</span></div>
      <div class="stat"><strong>${s.total_colores}</strong><span>colores Ascher en catálogo</span></div>
    `;

    renderHuanuco(data.huanuco, data.huanucoSpacing || []);
    renderQueryButtons(data.queries);
    renderGlossary();

    const params = new URLSearchParams(window.location.search);
    const urlMinScore = params.get('minScore');
    if (urlMinScore !== null && !Number.isNaN(Number(urlMinScore))) {
      document.getElementById('minScoreInput').value = Math.max(0, Math.min(100, Number(urlMinScore)));
    }
    const urlQu = params.get('qu');
    if (urlQu) activeQuipuCode = urlQu;

    await loadQuipus();
    if (activeQuipuCode) {
      await loadQuipuDetail(activeQuipuCode);
    }

    const urlTab = params.get('tab') || 'challenge';
    switchTab(urlTab, false);
    if (params.get('audit') === 'sql') openSqlAudit();

    loadTop5QuickBar();

    animateWithGsap((g) => {
      const tl = g.timeline({ defaults: { ease: 'power2.out' } });
      tl.fromTo('header', { opacity: 0, y: -8 }, { opacity: 1, y: 0, duration: 0.28 })
        .fromTo('.stats-bar .stat', { opacity: 0, y: 6 }, { opacity: 1, y: 0, duration: 0.22, stagger: 0.04 }, '-=0.12');
    });
  } catch (e) {
    document.getElementById('statsBar').innerHTML = `<span style="color:#b5473c;">Error al cargar resumen inicial: ${escapeHtml(e.message)}</span>`;
  }
}

async function loadTop5QuickBar() {
  const bar = document.getElementById('top5QuickBar');
  if (!bar) return;
  try {
    const res = await fetch(`${API_BASE}/analysis/overview?minScore=55`);
    const data = await res.json();
    const top5 = data.top5 || [];
    if (!top5.length) return;
    bar.innerHTML = `
      <span style="font-size:0.76rem;color:var(--muted);font-weight:700;">Top 5 Huánuco:</span>
      ${top5.map((c, idx) => `
        <button type="button" class="chip ${activeQuipuCode === c.codigo_qu ? 'active' : ''}" data-quick-qu="${escapeHtml(c.codigo_qu)}">
          #${idx + 1} ${escapeHtml(c.codigo_qu)} (${c.score} pts)
        </button>
      `).join('')}
    `;
    bar.querySelectorAll('[data-quick-qu]').forEach((btn) => {
      btn.addEventListener('click', () => {
        bar.querySelectorAll('.chip').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        loadQuipuDetail(btn.dataset.quickQu);
      });
    });
  } catch {
    // Opcional, no bloquea el explorador
  }
}

function renderHuanuco(rows, spacingRows) {
  const topCords = rows.filter((r) => !String(r.cuerda).includes('.'));
  const subsByParent = {};
  rows.filter((r) => String(r.cuerda).includes('.')).forEach((s) => {
    const parent = String(s.cuerda).split('.')[0];
    if (!subsByParent[parent]) subsByParent[parent] = [];
    subsByParent[parent].push(s);
  });

  const sumBy = (tramo) => topCords
    .filter((r) => r.tramo_comparado === tramo)
    .reduce((acc, r) => acc + r.valor, 0);

  const estatalTotal = sumBy('estatal');
  const localTotal = sumBy('local');
  const fueraTotal = sumBy('fuera_del_resumen');
  const subsTotal = rows
    .filter((r) => String(r.cuerda).includes('.'))
    .reduce((acc, r) => acc + r.valor, 0);

  document.getElementById('huanucoSummary').innerHTML = `
    <div class="summary-box">
      <div class="label" style="color:var(--estatal);">Tramo Estatal</div>
      <div class="value" style="color:var(--estatal);">${estatalTotal.toLocaleString()}</div>
      <div class="formula">(800 + 700) + 500</div>
    </div>
    <div class="summary-box">
      <div class="label" style="color:var(--local);">Tramo Local</div>
      <div class="value" style="color:var(--local);">${localTotal.toLocaleString()}</div>
      <div class="formula">(800 + 580) + 500</div>
    </div>
    <div class="summary-box">
      <div class="label">Diferencia Estatal − Local</div>
      <div class="value">${(estatalTotal - localTotal).toLocaleString()}</div>
      <div class="formula">Brecha entre tramos</div>
    </div>
    <div class="summary-box">
      <div class="label" style="color:var(--fuera);">Fuera del resumen</div>
      <div class="value" style="color:var(--fuera);">${fueraTotal.toLocaleString()} <span style="font-size:0.85rem;font-weight:600;">(+${subsTotal} sub.)</span></div>
      <div class="formula">#22–#24 + subsidiarias #3.1, #4.1</div>
    </div>
  `;

  const groups = spacingRows.length ? spacingRows : [{ model_group: 1, first_order: 1, last_order: 26, group_spacing_cm: null }];
  const canvas = document.getElementById('huanucoCanvas');

  canvas.innerHTML = groups.map((g) => {
    const groupCords = topCords.filter((r) => {
      const num = Number(r.cuerda);
      return num >= g.first_order && num <= g.last_order;
    });
    const tramo = groupCords[0]?.tramo_comparado || 'fuera_del_resumen';
    const groupSum = groupCords.reduce((acc, r) => acc + r.valor, 0);
    const tramoLabel = tramo === 'estatal' ? 'Estatal' : tramo === 'local' ? 'Local' : 'Fuera de la suma';

    const cordsHtml = groupCords.map((r) => {
      const h = Math.max(42, Math.min(145, Math.sqrt(r.valor) * 6.5));
      const border = r.tramo_comparado === 'estatal' ? '#1f5c6e' : r.tramo_comparado === 'local' ? '#8c5a1a' : '#8a8377';
      const subs = subsByParent[String(r.cuerda)] || [];
      const subsHtml = subs.map((s) => {
        const subTip = `<div><strong>Subsidiaria #${escapeHtml(s.cuerda)}</strong> · Valor: ${escapeHtml(s.valor)} (${escapeHtml(s.color_ascher)})</div><div>${escapeHtml(s.servicio_1549 || 'Fuera de subtotal')}</div>`;
        return `
          <div class="subsidiary-branch" data-tooltip="${escapeHtml(subTip)}">
            <div class="cord-pos">#${escapeHtml(s.cuerda)}</div>
            <div class="cord-line" style="height:36px;width:7px;background:${getCssColor(s.color_ascher)};outline:1.5px solid #8a8377;"></div>
            <div class="cord-val">${escapeHtml(s.valor)}</div>
            <div class="cord-color-code">${escapeHtml(s.color_ascher)}</div>
          </div>
        `;
      }).join('');

      const cordTip = `
        <div><strong>Cuerda #${escapeHtml(r.cuerda)}</strong> · Valor: <strong>${escapeHtml(r.valor)}</strong> · Color: ${escapeHtml(r.color_ascher)}</div>
        <div style="margin-top:3px;">${escapeHtml(r.servicio_1549 || '')}</div>
        <div style="margin-top:2px;opacity:0.85;">Destino: <strong>${escapeHtml(r.destino_1549 || '')}</strong> · Tramo: ${escapeHtml(r.tramo_comparado)}</div>
      `;

      return `
        <div class="cord-wrap" tabindex="0" data-scope="${escapeHtml(r.ambito_1549 || 'local')}" data-tooltip="${escapeHtml(cordTip)}">
          <div class="cord-pos">#${escapeHtml(r.cuerda)}</div>
          <div class="cord-line" style="height:${h}px;background:${getCssColor(r.color_ascher)};outline:2px solid ${border};"></div>
          <div class="cord-val">${escapeHtml(r.valor)}</div>
          <div class="cord-color-code">${escapeHtml(r.color_ascher)}</div>
          ${subsHtml}
        </div>
      `;
    }).join('');

    const gapWidth = g.group_spacing_cm ? Math.max(38, g.group_spacing_cm * 14) : 0;
    const gapHtml = g.group_spacing_cm ? `
      <div class="huanuco-gap" style="width:${gapWidth}px;">
        <div class="huanuco-gap-line"></div>
        <div class="huanuco-gap-label">${g.group_spacing_cm} cm</div>
      </div>
    ` : '';

    return `
      <div class="huanuco-group">
        <div class="huanuco-group-cords">${cordsHtml}</div>
        <div class="huanuco-bracket ${tramo}">${tramoLabel} · ${groupSum.toLocaleString()}</div>
      </div>
      ${gapHtml}
    `;
  }).join('');

  const usedColors = [...new Set(rows.map((r) => r.color_ascher))];
  document.getElementById('huanucoLegend').innerHTML = usedColors.map((c) =>
    `<span>${renderColorSwatch(c)}<strong>${c}</strong></span>`
  ).join('');

  document.getElementById('huanucoTable').innerHTML = rows.map((r) => {
    const isSub = String(r.cuerda).includes('.');
    return `
      <tr>
        <td><strong>#${escapeHtml(r.cuerda)}</strong></td>
        <td>${isSub ? '<span style="color:var(--muted);">Subsidiaria</span>' : 'Nivel 1'}</td>
        <td>${renderColorSwatch(r.color_ascher)} ${escapeHtml(r.color_ascher)}</td>
        <td><strong>${escapeHtml(r.valor)}</strong></td>
        <td><span class="pill ${escapeHtml(r.tramo_comparado)}">${escapeHtml(r.tramo_comparado)}</span></td>
        <td style="font-size:0.8rem;">${escapeHtml(r.servicio_1549 || '—')}</td>
        <td style="font-size:0.78rem;color:var(--muted);">${escapeHtml(r.destino_1549 || '—')}</td>
      </tr>
    `;
  }).join('');

  document.querySelectorAll('#huanucoScopeFilters .chip').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('#huanucoScopeFilters .chip').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      const scope = btn.dataset.scope;
      document.querySelectorAll('#huanucoCanvas .cord-wrap').forEach((el) => {
        el.classList.toggle('dimmed', scope !== 'all' && el.dataset.scope !== scope);
      });
    });
  });

  const plateBtn = document.getElementById('toggleOfficialPlateBtn');
  const plateBox = document.getElementById('officialPlateBox');
  if (plateBtn && plateBox && !plateBtn.dataset.bound) {
    plateBtn.dataset.bound = '1';
    plateBtn.addEventListener('click', () => {
      const isHidden = plateBox.classList.toggle('hidden');
      plateBtn.textContent = isHidden ? 'Ver lámina oficial (Open Quipu)' : 'Ocultar lámina oficial';
      if (!isHidden) {
        animateWithGsap((g) => g.fromTo(plateBox, { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: 0.25, ease: 'power2.out' }));
      }
    });
  }
}

function renderQueryButtons(queries) {
  const container = document.getElementById('queryButtons');
  container.innerHTML = queries.map((q, idx) =>
    `<button class="tab ${idx === 0 ? 'active' : ''}" style="border:1px solid var(--border);border-radius:6px;" data-title="${q.titulo}">${q.titulo}</button>`
  ).join('');
  container.querySelectorAll('button').forEach((btn) => {
    btn.addEventListener('click', () => runExampleQuery(btn.dataset.title));
  });
  if (queries.length) runExampleQuery(queries[0].titulo);
}

async function runExampleQuery(title) {
  const res = await fetch(`${API_BASE}/example-query?title=${encodeURIComponent(title)}`);
  const data = await res.json();
  const pre = document.getElementById('querySql');
  pre.classList.remove('hidden');
  pre.textContent = data.sql;
  if (!data.results.length) {
    document.getElementById('queryResults').innerHTML = '<p>Sin resultados.</p>';
    return;
  }
  const cols = Object.keys(data.results[0]);
  document.getElementById('queryResults').innerHTML = `
    <table>
      <thead><tr>${cols.map((c) => `<th>${c}</th>`).join('')}</tr></thead>
      <tbody>
        ${data.results.map((r) => `<tr>${cols.map((c) => `<td>${r[c] === null ? '<em>NULL</em>' : r[c]}</td>`).join('')}</tr>`).join('')}
      </tbody>
    </table>
  `;
}

async function loadQuipus() {
  const q = document.getElementById('searchInput').value;
  const minCords = document.getElementById('minCordsInput').value;
  if (quipuAbortController) quipuAbortController.abort();
  quipuAbortController = new AbortController();

  const list = document.getElementById('quipuList');
  try {
    const res = await fetch(`${API_BASE}/quipus?q=${encodeURIComponent(q)}&minCords=${minCords}`, {
      signal: quipuAbortController.signal,
      headers: { Accept: 'application/json' },
    });
    const contentType = res.headers.get('content-type') || '';
    if (!res.ok || !contentType.includes('application/json')) {
      const text = await res.text();
      throw new Error(`HTTP ${res.status}${text.trim().startsWith('<') ? ' (respuesta HTML del servidor)' : ''}`);
    }
    const data = await res.json();
    allQuipus = data.items;
    document.getElementById('listCount').textContent = `${data.total} quipus encontrados`;

    if (!data.items.length) {
      list.innerHTML = '<div style="padding:14px;color:var(--muted);font-size:0.85rem;">No hay quipus que coincidan con el filtro actual.</div>';
      return;
    }

    list.innerHTML = data.items.slice(0, 200).map((item) => {
      const pctV = item.cuerdas_registradas ? Math.round((item.con_valor / item.cuerdas_registradas) * 100) : 0;
      const pctC = item.cuerdas_registradas ? Math.round((item.con_color / item.cuerdas_registradas) * 100) : 0;
      const isActive = activeQuipuCode === item.codigo_qu;
      return `
        <div class="quipu-item ${isActive ? 'active' : ''}" data-qu="${escapeHtml(item.codigo_qu)}" tabindex="0" role="button">
          <div class="top">
            <span>${escapeHtml(item.codigo_qu)} (${escapeHtml(item.codigos_kh)})</span>
            <span class="tabular">${item.cuerdas_colgantes} cuerdas</span>
          </div>
          <div class="meta">
            ${item.alias ? `Alias: ${escapeHtml(item.alias)} · ` : ''}Valores: ${pctV}% · Colores: ${pctC}% · Suma: ${Number(item.suma_valores_disponibles || 0).toLocaleString()}
          </div>
          <div class="meta">${escapeHtml(item.procedencia || item.museo || 'Sin procedencia')}</div>
        </div>
      `;
    }).join('');

    list.querySelectorAll('.quipu-item').forEach((el) => {
      const selectItem = () => {
        list.querySelectorAll('.quipu-item').forEach((i) => i.classList.remove('active'));
        el.classList.add('active');
        loadQuipuDetail(el.dataset.qu);
      };
      el.addEventListener('click', selectItem);
      el.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          selectItem();
        }
      });
    });
  } catch (e) {
    if (e.name !== 'AbortError') {
      list.innerHTML = `<div style="padding:12px;color:#b5473c;">Error al cargar lista: ${escapeHtml(e.message)}</div>`;
    }
  }
}

async function loadQuipuDetail(codigoQu) {
  activeQuipuCode = codigoQu;
  syncUrlParams({ qu: codigoQu });

  const activeItem = document.querySelector(`.quipu-item[data-qu="${CSS.escape(codigoQu)}"]`);
  if (activeItem) {
    document.querySelectorAll('.quipu-item').forEach((i) => i.classList.remove('active'));
    activeItem.classList.add('active');
    activeItem.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  const detail = document.getElementById('quipuDetailBody');
  detail.innerHTML = '<div style="padding:20px;color:var(--muted);">Cargando cuerdas y análisis del quipu...</div>';
  document.querySelectorAll('#top5QuickBar .chip').forEach((b) => b.classList.toggle('active', b.dataset.quickQu === codigoQu));

  try {
    const res = await fetch(`${API_BASE}/quipu/${encodeURIComponent(codigoQu)}`);
    if (!res.ok) {
      detail.innerHTML = '<div style="color:#b5473c;font-weight:600;">Quipu no encontrado.</div>';
      return;
    }
    const { quipu, cords, analysis } = await res.json();

    const withVal = cords.filter((c) => c.valor !== null).length;
    const withCol = cords.filter((c) => c.color).length;
    const totalVal = cords.reduce((acc, c) => acc + (c.valor ?? 0), 0);
    const groupSet = new Set(cords.map((c) => c.grupo_ordinal).filter((g) => g !== null && g !== undefined));
    const splitIdx = analysis && analysis.evaluable ? analysis.split_index : null;

    let lastGroup = null;
    const cordsCanvasHtml = cords.map((c, idx) => {
      const h = c.longitud_cm ? Math.max(36, Math.min(180, c.longitud_cm * 2.8)) : 70;
      let divider = '';
      if (splitIdx !== null && idx === splitIdx) {
        divider += `<div class="split-marker"><span class="split-badge">Corte A | B</span></div>`;
      }
      if (c.grupo_ordinal !== null && c.grupo_ordinal !== undefined && c.grupo_ordinal !== lastGroup) {
        if (idx > 0 && idx !== splitIdx) {
          divider += `<div class="group-divider"><span class="group-badge">G${escapeHtml(c.grupo_ordinal)}</span></div>`;
        }
        lastGroup = c.grupo_ordinal;
      }
      const blockClass = splitIdx !== null ? (idx < splitIdx ? 'block-a' : 'block-b') : '';
      const knotsCount = Math.min(6, Math.max(0, Number(c.n_nudos || 0)));
      const knotsHtml = Array.from({ length: knotsCount }, () => '<span class="knot-dot"></span>').join('');
      const tooltipHtml = `
        <div><strong>Cuerda Pos #${escapeHtml(c.posicion ?? '?')}</strong> · Grupo ${escapeHtml(c.grupo_ordinal ?? '—')}</div>
        <div>Valor: <strong>${c.valor === null ? 'NULL (sin dato)' : escapeHtml(c.valor)}</strong> · Nudos: ${escapeHtml(c.n_nudos)}</div>
        <div>Color: ${escapeHtml(describeColorCode(c.color))}</div>
        ${splitIdx !== null ? `<div>Tramo modelo: <strong>${idx < splitIdx ? 'Bloque A' : 'Bloque B'}</strong></div>` : ''}
      `;

      return `${divider}
        <div class="cord-col ${blockClass}" tabindex="0" data-tooltip="${escapeHtml(tooltipHtml)}">
          <div class="cord-pos">${escapeHtml(c.posicion ?? '?')}</div>
          <div class="cord-line" style="height:${h}px;background:${getCssColor(c.color)};">${knotsHtml}</div>
          <div class="cord-val ${c.valor === null ? 'null' : ''}">${c.valor === null ? 'NULL' : escapeHtml(c.valor)}</div>
          <div class="cord-color-code">${escapeHtml(c.color || '—')}</div>
        </div>
      `;
    }).join('');

    let analysisBannerHtml = '';
    if (analysis) {
      if (analysis.evaluable) {
        analysisBannerHtml = `
          <div class="analysis-banner">
            <div>
              <strong>Compatibilidad Huánuco:</strong> <span class="badge">${analysis.score} / 100 pts</span>
              <span style="margin-left:8px;color:var(--muted);">
                <strong style="color:var(--estatal);">Bloque A:</strong> ${Number(analysis.block_a_sum).toLocaleString()} (${analysis.ratio_a}%) ·
                <strong style="color:var(--local);">Bloque B:</strong> ${Number(analysis.block_b_sum).toLocaleString()} ·
                Balance ${analysis.balance_score}/35 · Grupos ${analysis.structure_score}/25 · Color ${analysis.color_score}/20 · Completitud ${analysis.completeness_score}/20
              </span>
            </div>
            <button type="button" class="btn-sm" onclick="switchTab('challenge'); triggerPermutation('${escapeHtml(quipu.codigo_qu)}');">Validar Azar (Nivel 3)</button>
          </div>
        `;
      } else {
        analysisBannerHtml = `
          <div class="analysis-banner" style="color:var(--muted);">
            <span><strong>No evaluable en Reto Huánuco:</strong> ${escapeHtml(analysis.reason)}</span>
          </div>
        `;
      }
    }

    const minimapHtml = cords.length > 0 ? `
      <div class="minimap-wrap" title="Vista panorámica: azul = Bloque A, ámbar = Bloque B, rojo = dato NULL">
        <div style="display:flex;justify-content:space-between;font-size:0.72rem;color:var(--muted);margin-bottom:4px;">
          <span>Mapa panorámico (${cords.length} cuerdas)</span>
          <span>Azul: Bloque A · Ámbar: Bloque B · Rojo: NULL</span>
        </div>
        <div class="minimap-bar">
          ${cords.map((c, idx) => {
            const bg = c.valor === null
              ? '#d97b72'
              : (splitIdx !== null ? (idx < splitIdx ? '#1f5c6e' : '#8c5a1a') : '#716a5f');
            return `<span class="minimap-seg" style="background:${bg};"></span>`;
          }).join('')}
        </div>
      </div>
    ` : '';

    detail.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;">
        <h2 style="margin:0;">${escapeHtml(quipu.codigo_qu)} · ${escapeHtml(quipu.codigos_kh)} ${quipu.alias ? `(${escapeHtml(quipu.alias)})` : ''}</h2>
        <span style="font-size:0.85rem;color:var(--muted);" class="tabular">${cords.length} cuerdas · ${groupSet.size || '—'} grupos · Suma: <strong>${totalVal.toLocaleString()}</strong></span>
      </div>
      <p style="font-size:0.85rem;color:var(--muted);margin:6px 0 12px;">
        <strong>Museo:</strong> ${escapeHtml(quipu.museo || 'N/A')} ·
        <strong>Procedencia:</strong> ${escapeHtml(quipu.procedencia || 'N/A')} ·
        <strong>Con valor:</strong> ${withVal}/${cords.length} ·
        <strong>Con color:</strong> ${withCol}/${cords.length}
      </p>
      ${analysisBannerHtml}
      ${minimapHtml}
      <div class="cords-canvas">${cordsCanvasHtml}</div>
      <div style="max-height:42vh;overflow:auto;margin-top:12px;">
        <table>
          <thead>
            <tr><th>Pos</th><th>Grupo</th><th>Color</th><th>Valor</th><th>Nudos</th><th>Long (cm)</th><th>Estado valor</th></tr>
          </thead>
          <tbody>
            ${cords.map((c) => `
              <tr>
                <td>${escapeHtml(c.posicion ?? '—')}</td>
                <td>${escapeHtml(c.grupo_ordinal ?? '—')}</td>
                <td>${c.color ? `${renderColorSwatch(c.color)} ${escapeHtml(c.color)}` : '<em>NULL</em>'}</td>
                <td>${c.valor === null ? '<em style="color:#b5473c">NULL</em>' : `<strong>${escapeHtml(c.valor)}</strong>`}</td>
                <td>${escapeHtml(c.n_nudos)}</td>
                <td>${escapeHtml(c.longitud_cm ?? '—')}</td>
                <td style="font-size:0.78rem;color:var(--muted);">${escapeHtml(c.estado_valor)}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    `;
    animateWithGsap((g) => g.fromTo('#quipuDetail .cords-canvas .cord-col', { opacity: 0, y: 6 }, { opacity: 1, y: 0, duration: 0.25, stagger: 0.008, ease: 'power1.out' }));
  } catch (e) {
    detail.innerHTML = `<div style="color:#b5473c;">Error al cargar detalle: ${escapeHtml(e.message)}</div>`;
  }
}

const SQL_PRESETS = [
  {
    label: '1ra consulta (Puruchuco QU0291)',
    sql: `SELECT posicion, color, valor, estado_valor\nFROM reto_color_valor_posicion\nWHERE codigo_qu = 'QU0291' AND codigo_kh = 'KH0304'\nORDER BY posicion, cuerda_uid\nLIMIT 8;`
  },
  {
    label: 'Top 20 con más valores completos',
    sql: `SELECT q.codigo_qu, q.codigos_kh, q.cuerdas_colgantes,\n  COUNT(c.valor) AS con_valor,\n  ROUND(100.0 * COUNT(c.valor) / COUNT(*), 1) AS pct_valor,\n  SUM(c.valor) AS suma_valores\nFROM quipus q\nJOIN cuerdas c ON c.codigo_qu = q.codigo_qu\nGROUP BY q.codigo_qu\nHAVING q.cuerdas_colgantes >= 15\nORDER BY pct_valor DESC, con_valor DESC\nLIMIT 20;`
  },
  {
    label: 'Estados de valor en el corpus',
    sql: `SELECT estado_valor, COUNT(*) AS cuerdas\nFROM cuerdas\nGROUP BY estado_valor\nORDER BY cuerdas DESC;`
  },
  {
    label: 'Quipus con múltiples fichas KH',
    sql: `SELECT codigo_qu, COUNT(*) AS fichas_kh, GROUP_CONCAT(codigo_kh, ', ') AS lista_kh\nFROM unidad_fuente\nGROUP BY codigo_qu\nHAVING fichas_kh > 1;`
  }
];

function setupSqlConsole() {
  const box = document.getElementById('sqlPresets');
  box.innerHTML = SQL_PRESETS.map((p, i) =>
    `<button class="tab" type="button" style="border:1px solid var(--border);border-radius:6px;" data-idx="${i}">${escapeHtml(p.label)}</button>`
  ).join('');
  box.querySelectorAll('button').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('sqlInput').value = SQL_PRESETS[btn.dataset.idx].sql;
      runCustomSql();
    });
  });
  document.getElementById('runSqlBtn').addEventListener('click', runCustomSql);
  document.getElementById('copySqlBtn').addEventListener('click', async () => {
    const sql = document.getElementById('sqlInput').value;
    try {
      await navigator.clipboard.writeText(sql);
      document.getElementById('sqlStatus').textContent = 'SQL copiado al portapapeles.';
    } catch {
      document.getElementById('sqlStatus').textContent = 'No se pudo copiar automáticamente.';
    }
  });
  document.getElementById('sqlInput').addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      runCustomSql();
    }
  });
}

async function runCustomSql() {
  const sql = document.getElementById('sqlInput').value;
  const status = document.getElementById('sqlStatus');
  const out = document.getElementById('sqlResults');
  status.textContent = 'Ejecutando...';
  try {
    const res = await fetch(`${API_BASE}/sql`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
      },
      body: JSON.stringify({ sql })
    });
    const data = await res.json();
    if (!res.ok) {
      status.textContent = '';
      out.innerHTML = `<p style="color:#b5473c;font-weight:600;">Error: ${data.error}</p>`;
      return;
    }
    status.textContent = `${data.total} fila(s) encontradas (mostrando máx. 500).`;
    if (!data.results.length) {
      out.innerHTML = '<p>Sin resultados.</p>';
      return;
    }
    const cols = Object.keys(data.results[0]);
    out.innerHTML = `
      <table>
        <thead><tr>${cols.map((c) => `<th>${escapeHtml(c)}</th>`).join('')}</tr></thead>
        <tbody>
          ${data.results.map((r) => `<tr>${cols.map((c) => `<td>${r[c] === null ? '<em style="color:#b5473c">NULL</em>' : escapeHtml(r[c])}</td>`).join('')}</tr>`).join('')}
        </tbody>
      </table>
    `;
  } catch (e) {
    status.textContent = '';
    out.innerHTML = `<p style="color:#b5473c;">Error de red: ${escapeHtml(e.message)}</p>`;
  }
}

const GENERAL_GLOSSARY_CATEGORIES = [
  {
    es_title: 'Glosario General y Niveles del Reto',
    en_title: 'General Terms & Challenge Levels',
    items: [
      {
        code: 'Corpus',
        es: 'Colección completa de quipus',
        es_desc: 'Conjunto total de registros arqueológicos del Open Khipu Repository (600 quipus y 52,706 cuerdas; el ranking evalúa 37,526 cuerdas colgantes) almacenados en la base de datos para su exploración y comparación.',
        en: 'Quipu Corpus',
      },
      {
        code: 'Nivel 1',
        es: 'Detección de candidatos compatibles',
        es_desc: 'Primer filtro del reto: evalúa todos los quipus evaluables (≥ 6 cuerdas con valor numérico y suma > 0) según Valor, Grupos y Color, y filtra los que alcanzan el umbral mínimo de compatibilidad con el modelo Huánuco.',
        en: 'Level 1 · Pattern Detection',
      },
      {
        code: 'Nivel 2',
        es: 'Ranking Top 5 y comparativa #5 vs #6',
        es_desc: 'Ordena los candidatos de mayor a menor puntaje (0 a 100 pts), destaca los 5 mejores y muestra exactamente qué criterio (Balance, Grupos, Color o Datos) marca la brecha entre el puesto #5 y el #6.',
        en: 'Level 2 · Top 5 Ranking',
      },
      {
        code: 'Nivel 3',
        es: 'Validación estadística contra el azar',
        es_desc: 'Prueba si el patrón bipartito y cromático detectado en un quipu es una regularidad real de su diseño o si podría haber ocurrido por simple casualidad al reordenar sus cuerdas.',
        en: 'Level 3 · Statistical Validation',
      },
      {
        code: 'Validar Azar',
        es: 'Prueba de hipótesis por permutación',
        es_desc: 'Acción que ejecuta el Nivel 3 sobre un quipu candidato: compara su puntaje real frente a cientos de versiones mezcladas al azar para comprobar si su estructura supera significativamente al azar (p ≤ 0.05).',
        en: 'Randomness Check',
      },
      {
        code: 'Permutación',
        es: 'Reordenamiento aleatorio controlado',
        es_desc: 'Cada una de las mezclas que reordena al azar las cuerdas de un quipu manteniendo juntas las propiedades (valor, color) de cada cuerda y conservando la estructura de grupos, para medir qué puntaje saldría por puro azar.',
        en: 'Permutation Test',
      },
      {
        code: 'p-value',
        es: 'Probabilidad empírica de azar',
        es_desc: 'Proporción de permutaciones aleatorias que logran un puntaje igual o mayor al puntaje real del quipu, calculada como (k + 1) / (N + 1). Si p ≤ 0.05, la regularidad se considera estadísticamente significativa.',
        en: 'Empirical p-value',
      },
      {
        code: 'Seed',
        es: 'Semilla determinista',
        es_desc: 'Valor inicial del generador aleatorio (Mt19937) derivado del código del quipu y el número de iteraciones. Garantiza que repetir la prueba de permutación produzca exactamente los mismos resultados (100% reproducible).',
        en: 'Deterministic Seed',
      },
    ],
  },
  {
    es_title: 'Métricas de Evaluación y Estructura del Quipu',
    en_title: 'Scoring Metrics & Quipu Structure',
    items: [
      {
        code: 'Balance',
        es: 'Equilibrio entre Bloque A y Bloque B (máx. 35 pts)',
        es_desc: 'Mide qué tan cerca está el corte óptimo del quipu en dos bloques contiguos de una división 50% / 50% de la suma numérica total (inspirado en la partición estatal/local de Huánuco).',
        en: 'Two-Block Balance',
      },
      {
        code: 'Grupos',
        es: 'Estructura de grupos ordinales (máx. 25 pts)',
        es_desc: 'Evalúa la presencia de múltiples grupos de cuerdas (grupo_ordinal) en ambos bloques y si el corte entre Bloque A y Bloque B respeta la frontera entre grupos sin partir un grupo a la mitad.',
        en: 'Group Structure',
      },
      {
        code: 'Color',
        es: 'Patrón cromático Ascher (máx. 20 pts)',
        es_desc: 'Evalúa la cobertura de colores registrados, el contraste de paleta entre los dos bloques (distancia Jaccard) y las series consecutivas de 3 o más cuerdas del mismo color.',
        en: 'Color Pattern',
      },
      {
        code: 'Datos',
        es: 'Completitud numérica (máx. 20 pts)',
        es_desc: 'Porcentaje de cuerdas del quipu que tienen un valor numérico legible registrado; penaliza la presencia de valores faltantes (NULL).',
        en: 'Data Completeness',
      },
      {
        code: 'Bloques',
        es: 'Partición contigua Bloque A / Bloque B',
        es_desc: 'División de las cuerdas colgantes de un quipu en dos mitades secuenciales (por ejemplo, 1612 (49.9%) / 1620) buscando el punto de corte que mejor refleja una organización dual.',
        en: 'Contiguous Blocks',
      },
      {
        code: 'NULL',
        es: 'Dato faltante o ilegible (NULL ≠ 0)',
        es_desc: 'Indica cuerdas cuyo valor numérico no pudo leerse o no está registrado en el corpus. Nunca se imputa ni se reemplaza por cero para no distorsionar sumas ni balances.',
        en: 'Missing / Unreadable Value',
      },
      {
        code: 'QU / KH',
        es: 'Identificadores del quipu en el corpus',
        es_desc: 'codigo_qu (ej. QU0572) es el identificador único del ejemplar en el Open Khipu Repository; codigos_kh (ej. KH0587) corresponde a la catalogación histórica/colección asociada.',
        en: 'Quipu Identifiers',
      },
    ],
  },
];

function renderGlossary() {
  const q = (document.getElementById('glossarySearch')?.value || '').trim().toLowerCase();
  const box = document.getElementById('glossaryContent');
  if (!box) return;

  const allCategories = [...GENERAL_GLOSSARY_CATEGORIES, ...glossaryData];
  const catHtml = allCategories.map((cat) => {
    const items = cat.items.filter((it) => {
      if (!q) return true;
      return `${it.code} ${it.es} ${it.en} ${it.es_desc} ${it.en_desc}`.toLowerCase().includes(q);
    });
    if (!items.length) return '';
    return `
      <h3 style="margin:16px 0 6px;">${cat.es_title} <span style="color:var(--muted);font-weight:400;font-size:0.85rem;">(${cat.en_title})</span></h3>
      <table>
        <thead><tr><th style="width:90px;">Código</th><th style="width:200px;">Significado (ES)</th><th>Descripción</th><th style="width:170px;">Inglés</th></tr></thead>
        <tbody>
          ${items.map((it) => `
            <tr>
              <td><code><strong>${it.code}</strong></code></td>
              <td>${it.es}</td>
              <td style="color:var(--muted);font-size:0.82rem;">${it.es_desc || '—'}</td>
              <td style="color:var(--muted);font-size:0.82rem;">${it.en}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;
  }).join('');

  const filteredColors = allColorsList.filter((c) => {
    if (!q) return true;
    return `${c.codigo} ${c.descripcion}`.toLowerCase().includes(q);
  });

  const colorsHtml = filteredColors.length ? `
    <h3 style="margin:20px 0 8px;">Catálogo de Colores Ascher (${filteredColors.length})</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px;">
      ${filteredColors.map((c) => `
        <div style="display:flex;align-items:center;gap:8px;padding:6px 8px;border:1px solid var(--border);border-radius:6px;font-size:0.82rem;">
          <span class="swatch" style="width:18px;height:18px;background:rgb(${Math.round(c.r*255)},${Math.round(c.g*255)},${Math.round(c.b*255)})"></span>
          <div><strong>${c.codigo}</strong> <span style="color:var(--muted);">${c.descripcion}</span></div>
        </div>
      `).join('')}
    </div>
  ` : '';

  box.innerHTML = (catHtml || '<p style="color:var(--muted);">No se encontraron códigos con ese filtro.</p>') + colorsHtml;
}

async function loadChallengeAnalysis() {
  const minScore = Math.max(0, Math.min(100, Number(document.getElementById('minScoreInput')?.value || 55)));
  syncUrlParams({ minScore });
  const exportLink = document.getElementById('exportCsvLink');
  if (exportLink) exportLink.href = `${API_BASE}/analysis/export?minScore=${minScore}`;

  const transBox = document.getElementById('challengeTransparency');
  transBox.innerHTML = '<div class="summary-box"><div class="label">Procesando</div><div class="value">...</div><div class="formula">Evaluando los 600 quipus</div></div>';

  try {
    const res = await fetch(`${API_BASE}/analysis/overview?minScore=${minScore}`);
    const data = await res.json();
    const t = data.transparency;

    transBox.innerHTML = `
      <div class="summary-box">
        <div class="label">Evaluables</div>
        <div class="value" style="color:var(--estatal);">${t.evaluable_count} / ${t.total_quipus}</div>
        <div class="formula">Con ≥ 6 cuerdas con valor numérico</div>
      </div>
      <div class="summary-box">
        <div class="label">No evaluables (Transparencia)</div>
        <div class="value" style="color:var(--fuera);">${t.non_evaluable_count}</div>
        <div class="formula">Sin cuerdas (${t.reasons.sin_cuerdas}), pocos valores (${t.reasons.pocos_valores}), suma 0 (${t.reasons.suma_cero})</div>
      </div>
      <div class="summary-box">
        <div class="label">Compatibles (≥ ${t.min_score_threshold} pts)</div>
        <div class="value" style="color:var(--accent);">${t.compatible_count}</div>
        <div class="formula">Nivel 1 · Regla Valor + Grupos + Color</div>
      </div>
    `;

    document.getElementById('top5List').innerHTML = data.top5.map((c, i) => `
      <div style="padding:10px 12px;border:1px solid var(--border);border-radius:8px;background:#fff;margin-bottom:8px;" data-top5-qu="${escapeHtml(c.codigo_qu)}">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
          <strong>#${i + 1} · ${escapeHtml(c.codigo_qu)} (${escapeHtml(c.codigos_kh)})</strong>
          <span class="badge tabular">${c.score} pts</span>
        </div>
        <div style="font-size:0.78rem;color:var(--muted);margin:4px 0;">
          ${escapeHtml(c.procedencia)} · Bloques: ${Number(c.block_a_sum).toLocaleString()} (${c.ratio_a}%) / ${Number(c.block_b_sum).toLocaleString()} · Grupos: ${c.groups_count} · NULLs: ${c.null_cords}/${c.total_cords}
        </div>
        <div class="score-meters">
          <div class="score-meter">Balance ${c.balance_score}/35
            <div class="score-track"><div class="score-fill estatal" style="width:${Math.round((c.balance_score/35)*100)}%"></div></div>
          </div>
          <div class="score-meter">Grupos ${c.structure_score}/25
            <div class="score-track"><div class="score-fill local" style="width:${Math.round((c.structure_score/25)*100)}%"></div></div>
          </div>
          <div class="score-meter">Color ${c.color_score}/20
            <div class="score-track"><div class="score-fill" style="width:${Math.round((c.color_score/20)*100)}%"></div></div>
          </div>
          <div class="score-meter">Datos ${c.completeness_score}/20
            <div class="score-track"><div class="score-fill fuera" style="width:${Math.round((c.completeness_score/20)*100)}%"></div></div>
          </div>
        </div>
        <div class="top5-perm-status" style="font-size:0.76rem;color:var(--muted);margin-bottom:6px;"></div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn-sm" title="Abrir este quipu en el Explorador del Corpus en una nueva pestaña" onclick="inspectQuipuInCorpus('${escapeHtml(c.codigo_qu)}')">Ver en Corpus</button>
          <button type="button" class="btn-sm" onclick="triggerPermutation('${escapeHtml(c.codigo_qu)}')">Validar Azar (Nivel 3)</button>
        </div>
      </div>
    `).join('');

    const cmp = data.comparison_5_vs_6;
    if (cmp) {
      const f = cmp.fifth;
      const s = cmp.sixth;
      const fmtDelta = (v) => (v > 0 ? `+${v}` : `${v}`);
      document.getElementById('compare5vs6').innerHTML = `
        <p style="margin-top:0;">Brecha entre #5 (<strong>${escapeHtml(f.codigo_qu)}</strong>: ${f.score} pts) y #6 (<strong>${escapeHtml(s.codigo_qu)}</strong>: ${s.score} pts): <strong>${cmp.score_gap} pts</strong>. Factor decisivo: <strong>${escapeHtml(cmp.decisive_factor)}</strong>.</p>
        <table>
          <thead><tr><th>Criterio</th><th>#5 (${escapeHtml(f.codigo_qu)})</th><th>#6 (${escapeHtml(s.codigo_qu)})</th><th>Diferencia</th></tr></thead>
          <tbody>
            <tr><td>Balance (35)</td><td>${f.balance_score}</td><td>${s.balance_score}</td><td><strong>${fmtDelta(cmp.deltas.balance)}</strong></td></tr>
            <tr><td>Grupos (25)</td><td>${f.structure_score}</td><td>${s.structure_score}</td><td><strong>${fmtDelta(cmp.deltas.structure)}</strong></td></tr>
            <tr><td>Color (20)</td><td>${f.color_score}</td><td>${s.color_score}</td><td><strong>${fmtDelta(cmp.deltas.color)}</strong></td></tr>
            <tr><td>Completitud (20)</td><td>${f.completeness_score}</td><td>${s.completeness_score}</td><td><strong>${fmtDelta(cmp.deltas.completeness)}</strong></td></tr>
          </tbody>
        </table>
      `;
    } else {
      document.getElementById('compare5vs6').innerHTML = '<p>No hay suficientes candidatos para comparar #5 vs #6.</p>';
    }

    document.getElementById('compatibleTable').innerHTML = data.compatible.slice(0, 100).map((c) => `
      <tr>
        <td><strong>${escapeHtml(c.codigo_qu)}</strong> <span style="color:var(--muted);font-size:0.76rem;">(${escapeHtml(c.codigos_kh)})</span></td>
        <td style="font-size:0.78rem;color:var(--muted);">${escapeHtml(c.procedencia)}</td>
        <td><strong>${c.score}</strong></td>
        <td>${c.balance_score}</td>
        <td>${c.structure_score}</td>
        <td>${c.color_score}</td>
        <td>${c.completeness_score}</td>
        <td style="font-size:0.78rem;">${Number(c.block_a_sum).toLocaleString()} / ${Number(c.block_b_sum).toLocaleString()} (${c.ratio_a}%)</td>
        <td style="font-size:0.78rem;">${c.null_cords}/${c.total_cords}</td>
        <td>
          <button type="button" class="btn-sm" title="Abrir en el Explorador del Corpus en una nueva pestaña" onclick="inspectQuipuInCorpus('${escapeHtml(c.codigo_qu)}')">Ver</button>
          <button type="button" class="btn-sm" onclick="triggerPermutation('${escapeHtml(c.codigo_qu)}')">Azar</button>
        </td>
      </tr>
    `).join('');

    animateWithGsap((g) => {
      g.fromTo('#challengeTransparency .summary-box', { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: 0.25, stagger: 0.06, ease: 'power2.out' });
      g.fromTo('#top5List .score-fill', { scaleX: 0 }, { scaleX: 1, duration: 0.4, stagger: 0.02, ease: 'power2.out' });
    });

    if (data.top5.length && !document.getElementById('permQuInput').value) {
      document.getElementById('permQuInput').value = data.top5[0].codigo_qu;
      triggerPermutation(data.top5[0].codigo_qu);
    }
  } catch (e) {
    transBox.innerHTML = `<div class="summary-box" style="color:#b5473c;">Error al calcular análisis: ${escapeHtml(e.message)}</div>`;
  }
}

async function validateTop5Batch() {
  const btn = document.getElementById('validateTop5Btn');
  const iterations = Number(document.getElementById('permIterInput')?.value || 200);
  btn.disabled = true;
  btn.textContent = 'Validando Top 5...';
  try {
    const res = await fetch(`${API_BASE}/analysis/top5-permutations?iterations=${iterations}`);
    const data = await res.json();
    (data.items || []).forEach((item) => {
      const card = document.querySelector(`[data-top5-qu="${CSS.escape(item.codigo_qu)}"] .top5-perm-status`);
      if (card) {
        card.innerHTML = `
          <span class="pill ${item.is_significant ? 'estatal' : 'fuera_del_resumen'}">
            p = ${item.p_value} (${item.is_significant ? 'Significativo' : 'No supera p ≤ 0.05'})
          </span>
          <span style="margin-left:6px;">Media azar: ${item.shuffled_mean} pts · Seed: <code>${item.seed}</code></span>
        `;
      }
    });
  } catch (e) {
    alert(`Error en validación en lote: ${e.message}`);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Validar Top 5 (Nivel 3)';
  }
}

function inspectQuipuInCorpus(codigoQu) {
  const url = new URL(window.location.href);
  url.searchParams.set('tab', 'corpus');
  url.searchParams.set('qu', codigoQu);
  url.searchParams.delete('audit');
  window.open(url.toString(), '_blank', 'noopener,noreferrer');
}

function triggerPermutation(codigoQu) {
  document.getElementById('permQuInput').value = codigoQu;
  runPermutation();
}

async function runPermutation() {
  const codigoQu = (document.getElementById('permQuInput').value || '').trim();
  const iterations = Number(document.getElementById('permIterInput').value || 200);
  const out = document.getElementById('permResult');
  if (!codigoQu) return;
  out.innerHTML = 'Ejecutando simulaciones deterministas de permutación...';

  try {
    const res = await fetch(`${API_BASE}/analysis/permutation/${encodeURIComponent(codigoQu)}?iterations=${iterations}`);
    const data = await res.json();
    if (!res.ok) {
      out.innerHTML = `<span style="color:#b5473c;font-weight:600;">${escapeHtml(data.error)}</span>`;
      return;
    }

    const maxCount = Math.max(1, ...data.histogram.map((b) => b.count));
    const realBinIdx = Math.min(19, Math.max(0, Math.floor(data.real_score / 5)));

    out.innerHTML = `
      <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
        <span><strong>${escapeHtml(data.quipu.codigo_qu)} (${escapeHtml(data.quipu.codigos_kh)})</strong></span>
        <span>Puntaje real: <strong style="color:var(--accent);">${data.real_score} pts</strong></span>
        <span>Media al azar (${data.iterations} mezclas): <strong>${data.shuffled_mean} pts</strong> (rango ${data.shuffled_min}–${data.shuffled_max})</span>
        <span>p-value empírico: <strong>${data.p_value}</strong> (${data.ge_count}/${data.iterations} mezclas ≥ real)</span>
        <span>Seed: <code>${data.seed}</code></span>
        <span class="pill ${data.is_significant ? 'estatal' : 'fuera_del_resumen'}">
          ${data.is_significant ? 'Regularidad significativa (p ≤ 0.05)' : 'No supera umbral p ≤ 0.05'}
        </span>
      </div>
      <div class="hist-chart" title="Distribución de puntajes aleatorios vs puntaje real (barra roja)">
        ${data.histogram.map((b, idx) => {
          const pct = Math.round((b.count / maxCount) * 100);
          const isReal = idx === realBinIdx;
          return `
            <div class="hist-bar-wrap" title="Rango ${b.label} pts: ${b.count} mezclas${isReal ? ' (PUNTAJE REAL)' : ''}">
              <div class="hist-bar ${isReal ? 'real-bin' : ''}" style="height:${Math.max(3, pct)}%;"></div>
              <div class="hist-label">${b.min}</div>
            </div>
          `;
        }).join('')}
      </div>
      <div style="font-size:0.75rem;color:var(--muted);margin-top:4px;">
        Barra gris: frecuencia de puntajes tras mezclar el orden de las cuerdas · Barra roja: intervalo del puntaje real (${data.real_score} pts).
      </div>
    `;
    animateWithGsap((g) => g.fromTo('#permResult .hist-bar', { scaleY: 0 }, { scaleY: 1, duration: 0.35, stagger: 0.015, ease: 'power2.out' }));
  } catch (e) {
    out.innerHTML = `<span style="color:#b5473c;font-weight:600;">Error de red: ${escapeHtml(e.message)}</span>`;
  }
}

const debouncedLoadQuipus = debounce(loadQuipus, 250);
document.getElementById('runAnalysisBtn').addEventListener('click', loadChallengeAnalysis);
document.getElementById('validateTop5Btn').addEventListener('click', validateTop5Batch);
document.getElementById('runPermBtn').addEventListener('click', runPermutation);
document.getElementById('glossarySearch').addEventListener('input', renderGlossary);

document.getElementById('searchInput').addEventListener('input', debouncedLoadQuipus);
document.getElementById('minCordsInput').addEventListener('input', (e) => {
  document.getElementById('minCordsLabel').textContent = e.target.value;
  debouncedLoadQuipus();
});
