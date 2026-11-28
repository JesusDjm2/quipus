/**
 * Laboratorio Lúdico (3 mini-juegos).
 * Scripts clásicos (no módulos): comparten el ámbito global y se cargan en orden
 * desde explorer.blade.php → app.js, andean-background.js, games.js, main.js.
 */

// --- Laboratorio Lúdico (3 mini-juegos) ---
const GAME_STORAGE_KEY = 'quipu_game_stats_v1';
let gameStats = { score: 0, streak: 0 };
try {
  const saved = JSON.parse(localStorage.getItem(GAME_STORAGE_KEY) || 'null');
  if (saved && typeof saved.score === 'number' && typeof saved.streak === 'number') {
    gameStats = saved;
  }
} catch (_) {}

function updateGameHud() {
  const sEl = document.getElementById('gameScoreBadge');
  const rEl = document.getElementById('gameStreakBadge');
  if (sEl) sEl.textContent = `Puntos: ${gameStats.score}`;
  if (rEl) rEl.textContent = `Racha: ${gameStats.streak}`;
  try { localStorage.setItem(GAME_STORAGE_KEY, JSON.stringify(gameStats)); } catch (_) {}
}

function recordGameResult(won, points = 10) {
  if (won) {
    gameStats.score += points;
    gameStats.streak += 1;
  } else {
    gameStats.streak = 0;
  }
  updateGameHud();
}

let knotTargetValue = null;
let knotAnswered = false;
let azarRealChoice = null;
let azarAnswered = false;
let azarCurrentQu = null;
let splitGameData = null;
let splitAnswered = false;

function renderKnotCordSvg(value, colorCode) {
  const str = String(value).padStart(4, '0');
  const digits = str.split('').map(Number);
  const firstNonZero = digits.findIndex((d) => d > 0);
  const activeDigits = digits.slice(firstNonZero === -1 ? 3 : firstNonZero);
  const labels = ['U', 'D', 'C', 'M'];
  const cordColor = getCssColor(colorCode);

  const height = 36 + activeDigits.length * 38;
  let y = 26;
  const parts = [
    `<line x1="36" y1="8" x2="36" y2="${height - 8}" stroke="${cordColor}" stroke-width="5" stroke-linecap="round"/>`,
  ];

  activeDigits.forEach((d, idx) => {
    const powerIdx = activeDigits.length - 1 - idx;
    const label = labels[powerIdx] || '';
    parts.push(`<text x="6" y="${y + 4}" font-size="10" fill="#5f594e" font-family="monospace">${label}</text>`);
    if (d === 0) {
      parts.push(`<circle cx="36" cy="${y}" r="2" fill="none" stroke="#b8ae9e" stroke-dasharray="2 2"/>`);
    } else if (powerIdx === 0 && d === 1) {
      parts.push(`<path d="M36 ${y-7}c5 0 6 4 0 7c-6 3-5 7 0 7s6-4 0-7c-6-3-5-7 0-7z" fill="#fff" stroke="#1e1c18" stroke-width="1.8"/>`);
      parts.push(`<text x="50" y="${y + 4}" font-size="10" fill="#1e1c18" font-weight="600">E</text>`);
    } else if (powerIdx === 0 && d >= 2) {
      parts.push(`<rect x="29" y="${y - 9}" width="14" height="18" rx="4" fill="${cordColor}" stroke="#1e1c18" stroke-width="1.6"/>`);
      parts.push(`<text x="36" y="${y + 3}" text-anchor="middle" font-size="10" fill="#fff" font-weight="700">${d}</text>`);
      parts.push(`<text x="50" y="${y + 4}" font-size="10" fill="#1e1c18" font-weight="600">L(${d})</text>`);
    } else {
      const count = Math.min(d, 9);
      for (let k = 0; k < count; k++) {
        const ky = y - ((count - 1) * 3) / 2 + k * 3;
        parts.push(`<ellipse cx="36" cy="${ky}" rx="6" ry="1.8" fill="#1e1c18"/>`);
      }
      parts.push(`<text x="50" y="${y + 4}" font-size="10" fill="#1e1c18" font-weight="600">S×${d}</text>`);
    }
    y += 38;
  });

  return `<svg viewBox="0 0 88 ${height}" width="88" height="${height}" aria-label="Cuerda con nudos">${parts.join('')}</svg>`;
}

async function getPoolQuipus() {
  const candidates = allQuipus.filter((q) => Number(q.con_valor) >= 8 && Number(q.cuerdas_colgantes) >= 8);
  if (candidates.length) return candidates;
  const res = await fetch(`${API_BASE}/quipus?q=&minCords=8`);
  const data = await res.json();
  return (data.items || []).filter((q) => Number(q.con_valor) >= 8);
}

async function loadKnotGame() {
  const meta = document.getElementById('knotGameMeta');
  const box = document.getElementById('knotSvgBox');
  const fb = document.getElementById('knotFeedback');
  const input = document.getElementById('knotGuessInput');
  if (!meta || !box) return;
  knotAnswered = false;
  fb.className = 'game-feedback hidden';
  input.value = '';
  meta.textContent = 'Buscando cuerda real en el corpus...';

  try {
    const pool = await getPoolQuipus();
    const pick = pool[Math.floor(Math.random() * Math.min(pool.length, 80))];
    const res = await fetch(`${API_BASE}/quipu/${encodeURIComponent(pick.codigo_qu)}`);
    const data = await res.json();
    const validCords = (data.cords || []).filter((c) => c.valor !== null && Number(c.valor) >= 1 && Number(c.valor) <= 9999 && Number.isInteger(Number(c.valor)));
    const cord = validCords[Math.floor(Math.random() * validCords.length)] || { valor: 142, color: 'W', posicion: 1 };
    knotTargetValue = Number(cord.valor);
    meta.innerHTML = `Cuerda real de <strong>${escapeHtml(pick.codigo_qu)}</strong> · Posición ${cord.posicion ?? '—'} · Color <code>${escapeHtml(cord.color || 'N/A')}</code>`;
    box.innerHTML = renderKnotCordSvg(knotTargetValue, cord.color || 'W');
  } catch (e) {
    knotTargetValue = 235;
    meta.textContent = 'Cuerda de práctica (corpus offline)';
    box.innerHTML = renderKnotCordSvg(235, 'MB');
  }
}

function checkKnotAnswer() {
  if (knotTargetValue === null || knotAnswered) return;
  const input = document.getElementById('knotGuessInput');
  const fb = document.getElementById('knotFeedback');
  const guess = Number(input.value);
  if (!guess) return;
  knotAnswered = true;
  const won = guess === knotTargetValue;
  recordGameResult(won, 15);
  fb.className = `game-feedback ${won ? 'ok' : 'bad'}`;
  fb.innerHTML = won
    ? `¡Exacto! El valor registrado en el quipu es <strong>${knotTargetValue}</strong> (+15 pts).`
    : `Casi: ingresaste <strong>${guess}</strong>, pero la cuerda vale <strong>${knotTargetValue}</strong>.`;
}

async function loadAzarGame() {
  const meta = document.getElementById('azarGameMeta');
  const choices = document.getElementById('azarChoices');
  const fb = document.getElementById('azarFeedback');
  if (!choices) return;
  azarAnswered = false;
  fb.className = 'game-feedback hidden';
  choices.innerHTML = '<div class="game-sub">Preparando desafío Nivel 3...</div>';

  try {
    const ovRes = await fetch(`${API_BASE}/analysis/overview?minScore=60`);
    const ov = await ovRes.json();
    const pool = (ov.top5 && ov.top5.length) ? ov.top5 : (ov.compatible || []);
    const pick = pool[Math.floor(Math.random() * pool.length)];
    azarCurrentQu = pick.codigo_qu;
    const qRes = await fetch(`${API_BASE}/quipu/${encodeURIComponent(pick.codigo_qu)}`);
    const qData = await qRes.json();
    const cords = (qData.cords || []).slice(0, 60);
    const shuffled = [...cords];
    for (let i = shuffled.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
    }
    const realIsA = Math.random() < 0.5;
    azarRealChoice = realIsA ? 'A' : 'B';
    const optA = realIsA ? cords : shuffled;
    const optB = realIsA ? shuffled : cords;

    const renderStrip = (arr) => {
      const maxV = Math.max(1, ...arr.map((c) => Number(c.valor || 0)));
      return `<div class="mini-strip">${arr.map((c) => {
        const h = c.valor === null ? 10 : Math.max(14, Math.round((Number(c.valor) / maxV) * 100));
        return `<span class="mini-bar" style="height:${h}%;background:${getCssColor(c.color)};opacity:${c.valor === null ? 0.35 : 0.95};"></span>`;
      }).join('')}</div>`;
    };

    meta.innerHTML = `Comparando <strong>${escapeHtml(pick.codigo_qu)}</strong> (primeras ${cords.length} cuerdas) contra una permutación aleatoria. ¿Cuál conserva el diseño real?`;
    choices.innerHTML = `
      <button type="button" class="dual-choice-btn" data-opt="A" onclick="pickAzarOption('A')">
        <div style="font-weight:700;font-size:0.86rem;margin-bottom:6px;">Opción A</div>
        ${renderStrip(optA)}
      </button>
      <button type="button" class="dual-choice-btn" data-opt="B" onclick="pickAzarOption('B')">
        <div style="font-weight:700;font-size:0.86rem;margin-bottom:6px;">Opción B</div>
        ${renderStrip(optB)}
      </button>
    `;
  } catch (e) {
    choices.innerHTML = `<div class="game-feedback bad">No se pudo cargar el reto: ${escapeHtml(e.message)}</div>`;
  }
}

function pickAzarOption(opt) {
  if (azarAnswered || !azarRealChoice) return;
  azarAnswered = true;
  const won = opt === azarRealChoice;
  recordGameResult(won, 20);
  document.querySelectorAll('#azarChoices .dual-choice-btn').forEach((btn) => {
    const isReal = btn.dataset.opt === azarRealChoice;
    btn.classList.add(isReal ? 'correct' : (btn.dataset.opt === opt ? 'wrong' : ''));
  });
  const fb = document.getElementById('azarFeedback');
  fb.className = `game-feedback ${won ? 'ok' : 'bad'}`;
  fb.innerHTML = won
    ? `¡Buen ojo! La <strong>Opción ${azarRealChoice}</strong> es el quipu auténtico <strong>${escapeHtml(azarCurrentQu)}</strong> (+20 pts).`
    : `Era la <strong>Opción ${azarRealChoice}</strong>. Fíjate cómo los bloques reales agrupan colores y magnitudes con menos ruido que la permutación.`;
}

async function loadSplitGame() {
  const meta = document.getElementById('splitGameMeta');
  const stage = document.getElementById('splitStage');
  const fb = document.getElementById('splitFeedback');
  if (!stage) return;
  splitAnswered = false;
  fb.className = 'game-feedback hidden';
  stage.innerHTML = '<div class="game-sub">Cargando quipu evaluable...</div>';

  try {
    const pool = (await getPoolQuipus()).filter((q) => Number(q.cuerdas_colgantes) >= 12 && Number(q.cuerdas_colgantes) <= 65);
    const pick = pool[Math.floor(Math.random() * Math.min(pool.length, 60))] || (await getPoolQuipus())[0];
    const res = await fetch(`${API_BASE}/quipu/${encodeURIComponent(pick.codigo_qu)}`);
    const data = await res.json();
    const cords = data.cords || [];
    splitGameData = { codigo_qu: pick.codigo_qu, cords, analysis: data.analysis };

    const maxV = Math.max(1, ...cords.map((c) => Number(c.valor || 0)));
    meta.innerHTML = `Quipu <strong>${escapeHtml(pick.codigo_qu)}</strong> (${cords.length} cuerdas) · Haz clic en la cuerda donde dividirías <strong>Bloque A | Bloque B</strong>.`;
    stage.innerHTML = cords.map((c, idx) => {
      const h = c.valor === null ? 10 : Math.max(12, Math.round((Number(c.valor) / maxV) * 90));
      return `
        <div class="split-cord" data-idx="${idx}" title="Cuerda #${idx + 1} · Valor: ${c.valor ?? 'NULL'} · Color: ${c.color || '—'}" onclick="pickSplitIndex(${idx})">
          <div class="split-cord-fill" style="height:${h}%;background:${getCssColor(c.color)};opacity:${c.valor === null ? 0.35 : 0.95};"></div>
        </div>
      `;
    }).join('');
  } catch (e) {
    stage.innerHTML = `<div class="game-feedback bad">Error cargando quipu: ${escapeHtml(e.message)}</div>`;
  }
}

function pickSplitIndex(idx) {
  if (splitAnswered || !splitGameData || !splitGameData.analysis) return;
  splitAnswered = true;
  const cords = splitGameData.cords;
  const optIdx = Number(splitGameData.analysis.split_index ?? Math.floor(cords.length / 2));
  const userCut = idx + 1;
  const sumA = cords.slice(0, userCut).reduce((acc, c) => acc + Number(c.valor || 0), 0);
  const total = cords.reduce((acc, c) => acc + Number(c.valor || 0), 0) || 1;
  const pctA = ((sumA / total) * 100).toFixed(1);
  const dist = Math.abs(userCut - optIdx);
  const won = dist <= 4;
  recordGameResult(won, dist <= 2 ? 25 : 15);

  const els = document.querySelectorAll('#splitStage .split-cord');
  if (els[idx]) els[idx].classList.add('user-cut');
  if (els[Math.max(0, optIdx - 1)]) els[Math.max(0, optIdx - 1)].classList.add('opt-cut');

  const fb = document.getElementById('splitFeedback');
  fb.className = `game-feedback ${won ? 'ok' : 'bad'}`;
  fb.innerHTML = `Tu corte en cuerda #${userCut} logra <strong>${pctA}%</strong> en Bloque A. El corte óptimo del algoritmo está en #${optIdx} (${splitGameData.analysis.ratio_a}% / ${(100 - splitGameData.analysis.ratio_a).toFixed(1)}%). Distancia: <strong>${dist}</strong> cuerdas.`;
}

function initGamesTab() {
  updateGameHud();
  loadKnotGame();
  loadAzarGame();
  loadSplitGame();
}

document.getElementById('nextKnotGameBtn')?.addEventListener('click', loadKnotGame);
document.getElementById('checkKnotBtn')?.addEventListener('click', checkKnotAnswer);
document.getElementById('knotGuessInput')?.addEventListener('keydown', (e) => {
  if (e.key === 'Enter') checkKnotAnswer();
});
document.getElementById('nextAzarGameBtn')?.addEventListener('click', loadAzarGame);
document.getElementById('nextSplitGameBtn')?.addEventListener('click', loadSplitGame);
document.getElementById('resetGameStatsBtn')?.addEventListener('click', () => {
  gameStats = { score: 0, streak: 0 };
  updateGameHud();
});
