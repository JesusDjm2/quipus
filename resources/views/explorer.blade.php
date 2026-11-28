<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Explorador Visual de Datos — Quipu Corpus</title>
  <style>
    :root {
      --bg: #f6f4ef;
      --surface: #ffffff;
      --ink: #1e1c18;
      --muted: #6c665b;
      --border: #dfd9ce;
      --accent: #8c3b2b;
      --accent-soft: #f5e6e2;
      --estatal: #1f5c6e;
      --local: #8c5a1a;
      --fuera: #8a8377;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      background: var(--bg);
      color: var(--ink);
      line-height: 1.4;
    }
    header {
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      padding: 14px 24px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    header h1 { margin: 0; font-size: 1.15rem; }
    .badge {
      font-size: 0.78rem;
      background: var(--accent-soft);
      color: var(--accent);
      padding: 4px 10px;
      border-radius: 999px;
      font-weight: 600;
    }
    .stats-bar {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
      padding: 12px 24px;
      background: #efeae0;
      border-bottom: 1px solid var(--border);
      font-size: 0.88rem;
    }
    .stat strong { font-size: 1rem; margin-right: 4px; }
    .tabs {
      display: flex;
      gap: 8px;
      padding: 12px 24px 0;
      border-bottom: 1px solid var(--border);
      background: var(--surface);
    }
    .tab {
      border: 1px solid transparent;
      border-bottom: none;
      background: transparent;
      padding: 9px 16px;
      cursor: pointer;
      font-weight: 600;
      color: var(--muted);
      border-radius: 8px 8px 0 0;
    }
    .tab.active {
      background: var(--bg);
      color: var(--ink);
      border-color: var(--border);
    }
    main { padding: 20px 24px; max-width: 1440px; margin: 0 auto; }
    .hidden { display: none !important; }
    .split {
      display: grid;
      grid-template-columns: 380px 1fr;
      gap: 20px;
      align-items: start;
    }
    @media (max-width: 960px) { .split { grid-template-columns: 1fr; } }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 16px;
    }
    .controls { display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px; }
    input, select {
      padding: 8px 10px;
      border: 1px solid var(--border);
      border-radius: 6px;
      font-size: 0.9rem;
      width: 100%;
    }
    .quipu-list {
      max-height: 65vh;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .quipu-item {
      padding: 10px 12px;
      border: 1px solid var(--border);
      border-radius: 8px;
      cursor: pointer;
      transition: background 0.12s;
    }
    .quipu-item:hover { background: #faf8f4; }
    .quipu-item.active { border-color: var(--accent); background: var(--accent-soft); }
    .quipu-item .top { display: flex; justify-content: space-between; font-weight: 700; font-size: 0.92rem; }
    .quipu-item .meta { font-size: 0.78rem; color: var(--muted); margin-top: 3px; }
    .cords-canvas {
      display: flex;
      gap: 6px;
      overflow-x: auto;
      padding: 18px 10px 14px;
      background: #faf8f4;
      border: 1px solid var(--border);
      border-radius: 8px;
      border-top: 6px solid #5a4634;
      min-height: 220px;
      align-items: flex-start;
    }
    .cord-col {
      display: flex;
      flex-direction: column;
      align-items: center;
      min-width: 34px;
      font-size: 0.72rem;
    }
    .cord-pos { color: var(--muted); margin-bottom: 4px; }
    .cord-line {
      width: 10px;
      border-radius: 5px;
      border: 1px solid rgba(0,0,0,0.25);
      min-height: 36px;
    }
    .cord-val {
      margin-top: 6px;
      font-weight: 700;
      font-size: 0.76rem;
    }
    .cord-val.null { color: #b5473c; font-weight: 500; font-style: italic; }
    .cord-color-code {
      color: var(--muted);
      font-size: 0.68rem;
      max-width: 44px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    table { width: 100%; border-collapse: collapse; font-size: 0.85rem; margin-top: 12px; }
    th, td { padding: 7px 9px; border-bottom: 1px solid var(--border); text-align: left; }
    th { background: #faf8f4; font-weight: 600; position: sticky; top: 0; }
    .pill {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      font-size: 0.74rem;
      font-weight: 600;
      color: #fff;
    }
    .pill.estatal { background: var(--estatal); }
    .pill.local { background: var(--local); }
    .pill.fuera_del_resumen { background: var(--fuera); }
    .swatch {
      display: inline-block;
      width: 12px;
      height: 12px;
      border-radius: 3px;
      border: 1px solid rgba(0,0,0,0.25);
      vertical-align: middle;
      margin-right: 4px;
    }
    .huanuco-summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 10px;
      margin: 12px 0 16px;
    }
    .summary-box {
      padding: 10px 14px;
      border-radius: 8px;
      border: 1px solid var(--border);
      background: #faf8f4;
    }
    .summary-box .label { font-size: 0.76rem; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
    .summary-box .value { font-size: 1.35rem; font-weight: 800; margin: 2px 0; }
    .summary-box .formula { font-size: 0.78rem; color: var(--muted); }
    .huanuco-board {
      display: flex;
      align-items: flex-start;
      overflow-x: auto;
      padding: 18px 14px 14px;
      background: #faf8f4;
      border: 1px solid var(--border);
      border-top: 6px solid #5a4634;
      border-radius: 8px;
      gap: 0;
    }
    .huanuco-group {
      display: flex;
      flex-direction: column;
      align-items: stretch;
      flex-shrink: 0;
    }
    .huanuco-group-cords {
      display: flex;
      gap: 8px;
      align-items: flex-start;
    }
    .huanuco-bracket {
      margin-top: 10px;
      border-top: 2px solid var(--border);
      padding-top: 5px;
      text-align: center;
      font-size: 0.74rem;
      font-weight: 700;
    }
    .huanuco-bracket.estatal { border-top-color: var(--estatal); color: var(--estatal); }
    .huanuco-bracket.local { border-top-color: var(--local); color: var(--local); }
    .huanuco-bracket.fuera_del_resumen { border-top-color: var(--fuera); color: var(--fuera); }
    .huanuco-gap {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-start;
      padding-top: 24px;
      flex-shrink: 0;
    }
    .huanuco-gap-line {
      height: 1px;
      width: 100%;
      border-top: 1px dashed #8a8377;
      position: relative;
    }
    .huanuco-gap-label {
      font-size: 0.7rem;
      color: var(--muted);
      margin-top: 4px;
      white-space: nowrap;
    }
    .cord-wrap {
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      min-width: 38px;
      font-size: 0.72rem;
    }
    .subsidiary-branch {
      margin-top: 6px;
      padding-left: 8px;
      border-left: 2px solid #8a8377;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    .group-divider {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 0 6px;
      border-left: 2px dashed #cfc7b8;
      margin-left: 4px;
      min-height: 120px;
      flex-shrink: 0;
    }
    .group-badge {
      font-size: 0.68rem;
      font-weight: 700;
      color: var(--muted);
      background: #efeae0;
      padding: 2px 6px;
      border-radius: 999px;
      white-space: nowrap;
    }
    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 16px;
      margin-top: 14px;
    }
    .btn-sm {
      border: 1px solid var(--border);
      background: #faf8f4;
      color: var(--ink);
      padding: 5px 10px;
      border-radius: 6px;
      font-size: 0.78rem;
      font-weight: 600;
      cursor: pointer;
    }
    .btn-sm:hover { background: var(--accent-soft); border-color: var(--accent); color: var(--accent); }
    .btn-primary {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
      font-weight: 600;
      cursor: pointer;
    }
    .hist-chart {
      display: flex;
      align-items: flex-end;
      gap: 4px;
      height: 150px;
      padding: 12px 10px 6px;
      background: #faf8f4;
      border: 1px solid var(--border);
      border-radius: 8px;
      margin-top: 10px;
    }
    .hist-bar-wrap {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      height: 100%;
      justify-content: flex-end;
    }
    .hist-bar {
      width: 100%;
      background: #b8afa0;
      border-radius: 3px 3px 0 0;
      min-height: 2px;
      transition: height 0.2s;
    }
    .hist-bar.real-bin { background: var(--accent); }
    .hist-label { font-size: 0.62rem; color: var(--muted); margin-top: 3px; }
    pre {
      background: #1e1c18;
      color: #f6f4ef;
      padding: 12px;
      border-radius: 8px;
      overflow-x: auto;
      font-size: 0.82rem;
    }
  </style>
</head>
<body>
  <header>
    <div>
      <h1>Explorador Visual del Corpus Quipu</h1>
      <div style="font-size:0.82rem;color:var(--muted);">Herramienta de solo lectura para inspeccionar los datos crudos antes del kickoff</div>
    </div>
    <span class="badge">Modo Exploración · Sin reglas pre-armadas</span>
  </header>

  <div class="stats-bar" id="statsBar">Cargando estadísticas del corpus...</div>

  <div class="tabs">
    <button class="tab active" data-tab="corpus">Corpus (600 Quipus)</button>
    <button class="tab" data-tab="challenge">Reto Huánuco (Niveles 1, 2 y 3)</button>
    <button class="tab" data-tab="huanuco">Modelo Huánuco (QU10001)</button>
    <button class="tab" data-tab="queries">Consultas de Ejemplo (SQLite)</button>
    <button class="tab" data-tab="sql">Consola SQL Visual</button>
    <button class="tab" data-tab="glossary">Glosario de Códigos</button>
  </div>

  <main>
    <section id="tab-corpus">
      <div class="split">
        <div class="card">
          <div class="controls">
            <input id="searchInput" type="search" placeholder="Buscar por QU, KH, alias, museo o procedencia..." />
            <label style="font-size:0.82rem;color:var(--muted);">
              Mínimo de cuerdas: <span id="minCordsLabel">0</span>
              <input id="minCordsInput" type="range" min="0" max="150" value="0" />
            </label>
          </div>
          <div style="font-size:0.8rem;color:var(--muted);margin-bottom:8px;" id="listCount"></div>
          <div class="quipu-list" id="quipuList"></div>
        </div>

        <div class="card" id="quipuDetail">
          <div style="color:var(--muted);">Selecciona un quipu de la lista para visualizar sus cuerdas, colores Ascher y valores.</div>
        </div>
      </div>
    </section>

    <section id="tab-challenge" class="hidden">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <div>
            <h2 style="margin:0;">Análisis del Reto: Niveles 1, 2 y 3</h2>
            <div style="font-size:0.84rem;color:var(--muted);">
              Evaluación reproducible sobre Valor, Posición/Grupos y Color Ascher (sin tratar <code>NULL</code> como 0).
            </div>
          </div>
          <div style="display:flex;gap:8px;align-items:center;">
            <label style="font-size:0.82rem;color:var(--muted);">Umbral mínimo (Nivel 1):
              <input id="minScoreInput" type="number" min="0" max="100" value="55" style="width:70px;display:inline-block;" />
            </label>
            <button id="runAnalysisBtn" class="btn-primary">Recalcular análisis</button>
          </div>
        </div>

        <div class="huanuco-summary" id="challengeTransparency">Cargando análisis del corpus...</div>

        <div class="grid-2">
          <div class="card" style="background:#faf8f4;">
            <h3 style="margin-top:0;">Nivel 2 · Ranking Top 5 Candidatos</h3>
            <div id="top5List" style="font-size:0.85rem;"></div>
          </div>
          <div class="card" style="background:#faf8f4;">
            <h3 style="margin-top:0;">Comparativa Crítica · Puesto #5 vs #6</h3>
            <div id="compare5vs6" style="font-size:0.85rem;"></div>
          </div>
        </div>

        <div class="card" style="margin-top:16px;background:#faf8f4;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
              <h3 style="margin:0;">Nivel 3 · Prueba contra el Azar (Permutación)</h3>
              <div style="font-size:0.82rem;color:var(--muted);">
                Mezcla el orden de las cuerdas manteniendo juntas sus propiedades (valor y color) y compara contra el orden real.
              </div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
              <input id="permQuInput" type="text" placeholder="Ej. QU0291" style="width:120px;" />
              <select id="permIterInput" style="width:130px;">
                <option value="100">100 mezclas</option>
                <option value="200" selected>200 mezclas</option>
                <option value="500">500 mezclas</option>
              </select>
              <button id="runPermBtn" class="btn-primary">Probar permutación</button>
            </div>
          </div>
          <div id="permResult" style="margin-top:12px;font-size:0.85rem;color:var(--muted);">
            Selecciona un candidato del Top 5 o escribe un código QU para ejecutar la prueba.
          </div>
        </div>

        <div style="margin-top:16px;">
          <h3>Nivel 1 · Candidatos Compatibles y Datos No Evaluables</h3>
          <div style="max-height:42vh;overflow:auto;">
            <table>
              <thead>
                <tr>
                  <th>Quipu</th><th>Procedencia</th><th>Score</th>
                  <th>Balance (35)</th><th>Grupos (25)</th><th>Color (20)</th><th>Completitud (20)</th>
                  <th>Bloques (A / B)</th><th>NULLs</th><th>Acciones</th>
                </tr>
              </thead>
              <tbody id="compatibleTable"></tbody>
            </table>
          </div>
        </div>
      </div>
    </section>

    <section id="tab-huanuco" class="hidden">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;">
          <h2 style="margin:0;">Ficha de Referencia: Quipu de Huánuco (QU10001)</h2>
          <span style="font-size:0.82rem;color:var(--muted);">26 cuerdas de nivel 1 y 2 subsidiarias (#3.1, #4.1) · 7 grupos espaciados</span>
        </div>
        <div class="huanuco-summary" id="huanucoSummary"></div>
        <div class="huanuco-board" id="huanucoCanvas"></div>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:10px;font-size:0.78rem;color:var(--muted);">
          <div>
            <code>#</code> = orden registrado · <strong>Negrita</strong> = valor total · Letras = código de color Ascher ·
            Las distancias en cm son ilustrativas para el modelo. Las subsidiarias #3.1 y #4.1 no se incluyen en los subtotales.
          </div>
          <div id="huanucoLegend" style="display:flex;gap:10px;flex-wrap:wrap;"></div>
        </div>
        <div style="max-height:46vh;overflow:auto;margin-top:14px;">
          <table>
            <thead>
              <tr><th>Cuerda</th><th>Nivel</th><th>Color Ascher</th><th>Valor</th><th>Tramo comparado</th></tr>
            </thead>
            <tbody id="huanucoTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <section id="tab-queries" class="hidden">
      <div class="card">
        <h2 style="margin-top:0;">Consultas oficiales incluidas en la tabla <code>consultas_ejemplo</code></h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;" id="queryButtons"></div>
        <pre id="querySql"></pre>
        <div style="max-height:55vh;overflow:auto;" id="queryResults"></div>
      </div>
    </section>

    <section id="tab-sql" class="hidden">
      <div class="card">
        <h2 style="margin-top:0;">Consola SQL Visual (solo lectura)</h2>
        <p style="font-size:0.88rem;color:var(--muted);margin-top:0;">
          Ejecuta consultas <code>SELECT</code> directo en el navegador sin usar la terminal.
        </p>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;" id="sqlPresets"></div>
        <textarea id="sqlInput" rows="5" style="width:100%;font-family:ui-monospace,Consolas,monospace;font-size:0.88rem;padding:10px;border:1px solid var(--border);border-radius:8px;">SELECT posicion, color, valor, estado_valor
FROM reto_color_valor_posicion
WHERE codigo_qu = 'QU0291' AND codigo_kh = 'KH0304'
ORDER BY posicion, cuerda_uid
LIMIT 8;</textarea>
        <div style="display:flex;gap:10px;align-items:center;margin:10px 0;">
          <button id="runSqlBtn" style="background:var(--accent);color:#fff;border:none;padding:9px 18px;border-radius:7px;font-weight:600;cursor:pointer;">Ejecutar consulta</button>
          <span id="sqlStatus" style="font-size:0.84rem;color:var(--muted);"></span>
        </div>
        <div style="max-height:52vh;overflow:auto;" id="sqlResults"></div>
      </div>
    </section>

    <section id="tab-glossary" class="hidden">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
          <div>
            <h2 style="margin:0;">Glosario de Códigos y Colores Ascher</h2>
            <div style="font-size:0.85rem;color:var(--muted);">Abreviaturas estándar (<code>-</code> helicoidal, <code>:</code> moteado, <code>%</code> con elemento, nudos <code>L/E/S</code>) + 64 colores Ascher</div>
          </div>
          <input id="glossarySearch" type="search" placeholder="Filtrar códigos, colores o significados..." style="max-width:320px;" />
        </div>
        <div id="glossaryContent"></div>
      </div>
    </section>
  </main>

  <script>
    const API_BASE = @json(url('/api'));
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let colorMap = {};
    let allQuipus = [];
    let glossaryData = [];
    let allColorsList = [];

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
        // Barber pole / helicoidal
        return `repeating-linear-gradient(135deg, ${c1} 0px, ${c1} 5px, ${c2} 5px, ${c2} 10px)`;
      }
      if (code.includes(':')) {
        // Mottled / moteado
        return `repeating-linear-gradient(0deg, ${c1} 0px, ${c1} 3px, ${c2} 3px, ${c2} 5px)`;
      }
      if (code.includes('%')) {
        // With element / con elemento
        return `linear-gradient(90deg, ${c1} 0%, ${c1} 68%, ${c2} 68%, ${c2} 100%)`;
      }
      return `linear-gradient(180deg, ${c1} 0%, ${c1} 50%, ${c2} 50%, ${c2} 100%)`;
    }

    function describeColorCode(code) {
      if (!code) return 'Sin color registrado';
      let pattern = '';
      if (code.includes('-')) pattern = ' [Helicoidal / poste de barbero (-)]';
      else if (code.includes(':')) pattern = ' [Moteado (:)]';
      else if (code.includes('%')) pattern = ' [Con elemento (%)]';
      const tokens = code.split(/[:\-\/%]/).map((t) => t.trim()).filter(Boolean);
      const names = tokens.map((t) => colorMap[t] ? `${t}: ${colorMap[t].descripcion}` : t).join(' + ');
      return `${names}${pattern}`;
    }

    function renderColorSwatch(code) {
      return `<span class="swatch" title="${describeColorCode(code)}" style="background:${getCssColor(code)}"></span>`;
    }

    let challengeLoaded = false;
    function switchTab(tabId) {
      document.querySelectorAll('.tab').forEach((b) => {
        b.classList.toggle('active', b.dataset.tab === tabId);
      });
      ['corpus', 'challenge', 'huanuco', 'queries', 'sql', 'glossary'].forEach((id) => {
        document.getElementById(`tab-${id}`).classList.toggle('hidden', id !== tabId);
      });
      if (tabId === 'challenge' && !challengeLoaded) {
        challengeLoaded = true;
        loadChallengeAnalysis();
      }
    }

    document.querySelectorAll('.tab').forEach((btn) => {
      btn.addEventListener('click', () => switchTab(btn.dataset.tab));
    });

    async function init() {
      const res = await fetch(`${API_BASE}/summary`);
      const data = await res.json();
      allColorsList = data.colors || [];
      allColorsList.forEach((c) => { colorMap[c.codigo] = c; });
      glossaryData = data.glossary || [];

      const s = data.stats;
      const pctVal = ((s.cuerdas_con_valor / s.total_cuerdas) * 100).toFixed(1);
      const pctCol = ((s.cuerdas_con_color / s.total_cuerdas) * 100).toFixed(1);
      document.getElementById('statsBar').innerHTML = `
        <div class="stat"><strong>${s.total_quipus}</strong> quipus</div>
        <div class="stat"><strong>${s.total_cuerdas.toLocaleString()}</strong> cuerdas colgantes</div>
        <div class="stat"><strong>${pctVal}%</strong> con valor numérico (el resto es <code>NULL</code>, no 0)</div>
        <div class="stat"><strong>${pctCol}%</strong> con código de color</div>
        <div class="stat"><strong>${s.total_colores}</strong> colores Ascher en catálogo</div>
      `;

      renderHuanuco(data.huanuco, data.huanucoSpacing || []);
      renderQueryButtons(data.queries);
      renderGlossary();
      await loadQuipus();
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
          const subsHtml = subs.map((s) => `
            <div class="subsidiary-branch" title="Subsidiaria #${s.cuerda} | ${s.color_ascher} | Valor: ${s.valor} | Fuera del subtotal">
              <div class="cord-pos">#${s.cuerda}</div>
              <div class="cord-line" style="height:36px;width:7px;background:${getCssColor(s.color_ascher)};outline:1.5px solid #8a8377;"></div>
              <div class="cord-val">${s.valor}</div>
              <div class="cord-color-code">${s.color_ascher}</div>
            </div>
          `).join('');

          return `
            <div class="cord-wrap" title="Cuerda #${r.cuerda} | ${r.color_ascher} | Valor: ${r.valor} | ${r.tramo_comparado}">
              <div class="cord-pos">#${r.cuerda}</div>
              <div class="cord-line" style="height:${h}px;background:${getCssColor(r.color_ascher)};outline:2px solid ${border};"></div>
              <div class="cord-val">${r.valor}</div>
              <div class="cord-color-code">${r.color_ascher}</div>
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
            <td><strong>#${r.cuerda}</strong></td>
            <td>${isSub ? '<span style="color:var(--muted);">Subsidiaria</span>' : 'Nivel 1'}</td>
            <td>${renderColorSwatch(r.color_ascher)} ${r.color_ascher}</td>
            <td><strong>${r.valor}</strong></td>
            <td><span class="pill ${r.tramo_comparado}">${r.tramo_comparado}</span></td>
          </tr>
        `;
      }).join('');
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
      document.getElementById('querySql').textContent = data.sql;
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
      const res = await fetch(`${API_BASE}/quipus?q=${encodeURIComponent(q)}&minCords=${minCords}`);
      const data = await res.json();
      allQuipus = data.items;
      document.getElementById('listCount').textContent = `${data.total} quipus encontrados`;

      const list = document.getElementById('quipuList');
      list.innerHTML = data.items.slice(0, 200).map((item) => {
        const pctV = item.cuerdas_registradas ? Math.round((item.con_valor / item.cuerdas_registradas) * 100) : 0;
        const pctC = item.cuerdas_registradas ? Math.round((item.con_color / item.cuerdas_registradas) * 100) : 0;
        return `
          <div class="quipu-item" data-qu="${item.codigo_qu}">
            <div class="top">
              <span>${item.codigo_qu} (${item.codigos_kh})</span>
              <span>${item.cuerdas_colgantes} cuerdas</span>
            </div>
            <div class="meta">
              ${item.alias ? `Alias: ${item.alias} · ` : ''}Valores: ${pctV}% · Colores: ${pctC}% · Suma: ${item.suma_valores_disponibles.toLocaleString()}
            </div>
            <div class="meta">${item.procedencia || item.museo || 'Sin procedencia'}</div>
          </div>
        `;
      }).join('');

      list.querySelectorAll('.quipu-item').forEach((el) => {
        el.addEventListener('click', () => {
          list.querySelectorAll('.quipu-item').forEach((i) => i.classList.remove('active'));
          el.classList.add('active');
          loadQuipuDetail(el.dataset.qu);
        });
      });
    }

    async function loadQuipuDetail(codigoQu) {
      const res = await fetch(`${API_BASE}/quipu/${encodeURIComponent(codigoQu)}`);
      const { quipu, cords } = await res.json();
      const detail = document.getElementById('quipuDetail');

      const withVal = cords.filter((c) => c.valor !== null).length;
      const withCol = cords.filter((c) => c.color).length;
      const totalVal = cords.reduce((acc, c) => acc + (c.valor ?? 0), 0);
      const groupSet = new Set(cords.map((c) => c.grupo_ordinal).filter((g) => g !== null && g !== undefined));

      let lastGroup = null;
      const cordsCanvasHtml = cords.map((c, idx) => {
        const h = c.longitud_cm ? Math.max(36, Math.min(180, c.longitud_cm * 2.8)) : 70;
        let divider = '';
        if (c.grupo_ordinal !== null && c.grupo_ordinal !== undefined && c.grupo_ordinal !== lastGroup) {
          if (idx > 0) {
            divider = `<div class="group-divider"><span class="group-badge">G${c.grupo_ordinal}</span></div>`;
          }
          lastGroup = c.grupo_ordinal;
        }
        return `${divider}
          <div class="cord-col" title="Pos ${c.posicion ?? '?'} | Grupo: ${c.grupo_ordinal ?? '-'} | Color: ${c.color || 'NULL'} | Valor: ${c.valor ?? 'NULL'} | Nudos: ${c.n_nudos}">
            <div class="cord-pos">${c.posicion ?? '?'}</div>
            <div class="cord-line" style="height:${h}px;background:${getCssColor(c.color)};"></div>
            <div class="cord-val ${c.valor === null ? 'null' : ''}">${c.valor === null ? 'NULL' : c.valor}</div>
            <div class="cord-color-code">${c.color || '—'}</div>
          </div>
        `;
      }).join('');

      detail.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;">
          <h2 style="margin:0;">${quipu.codigo_qu} · ${quipu.codigos_kh} ${quipu.alias ? `(${quipu.alias})` : ''}</h2>
          <span style="font-size:0.85rem;color:var(--muted);">${cords.length} cuerdas · ${groupSet.size || '—'} grupos · Suma: <strong>${totalVal.toLocaleString()}</strong></span>
        </div>
        <p style="font-size:0.85rem;color:var(--muted);margin:6px 0 12px;">
          <strong>Museo:</strong> ${quipu.museo || 'N/A'} ·
          <strong>Procedencia:</strong> ${quipu.procedencia || 'N/A'} ·
          <strong>Con valor:</strong> ${withVal}/${cords.length} ·
          <strong>Con color:</strong> ${withCol}/${cords.length}
        </p>
        <div class="cords-canvas">${cordsCanvasHtml}</div>
        <div style="max-height:42vh;overflow:auto;margin-top:12px;">
          <table>
            <thead>
              <tr><th>Pos</th><th>Grupo</th><th>Color</th><th>Valor</th><th>Nudos</th><th>Long (cm)</th><th>Estado valor</th></tr>
            </thead>
            <tbody>
              ${cords.map((c) => `
                <tr>
                  <td>${c.posicion ?? '—'}</td>
                  <td>${c.grupo_ordinal ?? '—'}</td>
                  <td>${c.color ? `${renderColorSwatch(c.color)} ${c.color}` : '<em>NULL</em>'}</td>
                  <td>${c.valor === null ? '<em style="color:#b5473c">NULL</em>' : `<strong>${c.valor}</strong>`}</td>
                  <td>${c.n_nudos}</td>
                  <td>${c.longitud_cm ?? '—'}</td>
                  <td style="font-size:0.78rem;color:var(--muted);">${c.estado_valor}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      `;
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
        `<button class="tab" style="border:1px solid var(--border);border-radius:6px;" data-idx="${i}">${p.label}</button>`
      ).join('');
      box.querySelectorAll('button').forEach((btn) => {
        btn.addEventListener('click', () => {
          document.getElementById('sqlInput').value = SQL_PRESETS[btn.dataset.idx].sql;
          runCustomSql();
        });
      });
      document.getElementById('runSqlBtn').addEventListener('click', runCustomSql);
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
            <thead><tr>${cols.map((c) => `<th>${c}</th>`).join('')}</tr></thead>
            <tbody>
              ${data.results.map((r) => `<tr>${cols.map((c) => `<td>${r[c] === null ? '<em style="color:#b5473c">NULL</em>' : r[c]}</td>`).join('')}</tr>`).join('')}
            </tbody>
          </table>
        `;
      } catch (e) {
        status.textContent = '';
        out.innerHTML = `<p style="color:#b5473c;">Error de red: ${e.message}</p>`;
      }
    }

    function renderGlossary() {
      const q = (document.getElementById('glossarySearch')?.value || '').trim().toLowerCase();
      const box = document.getElementById('glossaryContent');
      if (!box) return;

      const catHtml = glossaryData.map((cat) => {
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
      const minScore = Number(document.getElementById('minScoreInput')?.value || 55);
      const transBox = document.getElementById('challengeTransparency');
      transBox.innerHTML = '<div class="summary-box"><div class="label">Procesando</div><div class="value">...</div><div class="formula">Evaluando los 600 quipus</div></div>';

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
        <div style="padding:8px 10px;border:1px solid var(--border);border-radius:7px;background:#fff;margin-bottom:8px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong>#${i + 1} · ${c.codigo_qu} (${c.codigos_kh})</strong>
            <span class="badge">${c.score} pts</span>
          </div>
          <div style="font-size:0.78rem;color:var(--muted);margin:3px 0;">
            ${c.procedencia} · Bloques: ${c.block_a_sum.toLocaleString()} (${c.ratio_a}%) / ${c.block_b_sum.toLocaleString()} · Grupos: ${c.groups_count} · NULLs: ${c.null_cords}/${c.total_cords}
          </div>
          <div style="display:flex;gap:6px;margin-top:6px;">
            <button class="btn-sm" onclick="inspectQuipuInCorpus('${c.codigo_qu}')">Ver en Corpus</button>
            <button class="btn-sm" onclick="triggerPermutation('${c.codigo_qu}')">Validar Azar (Nivel 3)</button>
          </div>
        </div>
      `).join('');

      const cmp = data.comparison_5_vs_6;
      if (cmp) {
        const f = cmp.fifth;
        const s = cmp.sixth;
        const fmtDelta = (v) => (v > 0 ? `+${v}` : `${v}`);
        document.getElementById('compare5vs6').innerHTML = `
          <p style="margin-top:0;">Brecha entre #5 (<strong>${f.codigo_qu}</strong>: ${f.score} pts) y #6 (<strong>${s.codigo_qu}</strong>: ${s.score} pts): <strong>${cmp.score_gap} pts</strong>. Factor decisivo: <strong>${cmp.decisive_factor}</strong>.</p>
          <table>
            <thead><tr><th>Criterio</th><th>#5 (${f.codigo_qu})</th><th>#6 (${s.codigo_qu})</th><th>Diferencia</th></tr></thead>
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

      document.getElementById('compatibleTable').innerHTML = data.compatible.map((c) => `
        <tr>
          <td><strong>${c.codigo_qu}</strong> <span style="color:var(--muted);font-size:0.76rem;">(${c.codigos_kh})</span></td>
          <td style="font-size:0.78rem;color:var(--muted);">${c.procedencia}</td>
          <td><strong>${c.score}</strong></td>
          <td>${c.balance_score}</td>
          <td>${c.structure_score}</td>
          <td>${c.color_score}</td>
          <td>${c.completeness_score}</td>
          <td style="font-size:0.78rem;">${c.block_a_sum.toLocaleString()} / ${c.block_b_sum.toLocaleString()} (${c.ratio_a}%)</td>
          <td style="font-size:0.78rem;">${c.null_cords}/${c.total_cords}</td>
          <td>
            <button class="btn-sm" onclick="inspectQuipuInCorpus('${c.codigo_qu}')">Ver</button>
            <button class="btn-sm" onclick="triggerPermutation('${c.codigo_qu}')">Azar</button>
          </td>
        </tr>
      `).join('');

      if (data.top5.length && !document.getElementById('permQuInput').value) {
        document.getElementById('permQuInput').value = data.top5[0].codigo_qu;
        triggerPermutation(data.top5[0].codigo_qu);
      }
    }

    function inspectQuipuInCorpus(codigoQu) {
      switchTab('corpus');
      loadQuipuDetail(codigoQu);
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
      out.innerHTML = 'Ejecutando simulaciones de permutación...';

      const res = await fetch(`${API_BASE}/analysis/permutation/${encodeURIComponent(codigoQu)}?iterations=${iterations}`);
      const data = await res.json();
      if (!res.ok) {
        out.innerHTML = `<span style="color:#b5473c;font-weight:600;">${data.error}</span>`;
        return;
      }

      const maxCount = Math.max(1, ...data.histogram.map((b) => b.count));
      const realBinIdx = Math.min(19, Math.max(0, Math.floor(data.real_score / 5)));

      out.innerHTML = `
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
          <span><strong>${data.quipu.codigo_qu} (${data.quipu.codigos_kh})</strong></span>
          <span>Puntaje real: <strong style="color:var(--accent);">${data.real_score} pts</strong></span>
          <span>Media al azar (${data.iterations} mezclas): <strong>${data.shuffled_mean} pts</strong> (rango ${data.shuffled_min}–${data.shuffled_max})</span>
          <span>p-value empírico: <strong>${data.p_value}</strong> (${data.ge_count}/${data.iterations} mezclas ≥ real)</span>
          <span class="pill ${data.is_significant ? 'estatal' : 'fuera_del_resumen'}">
            ${data.is_significant ? 'Regularidad significativa (p ≤ 0.05)' : 'No supera umbral p ≤ 0.05'}
          </span>
        </div>
        <div class="hist-chart" title="Distribución de puntajes aleatorios vs puntaje real (barra roja)">
          ${data.histogram.map((b, idx) => {
            const pct = Math.round((b.count / maxCount) * 100);
            const isReal = idx === realBinIdx;
            return `
              <div class="hist-bar-wrap" title="Rango ${b.label} pts: ${b.count} mezclas${isReal ? ' (AQUÍ ESTÁ EL PUNTAJE REAL)' : ''}">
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
    }

    document.getElementById('runAnalysisBtn').addEventListener('click', loadChallengeAnalysis);
    document.getElementById('runPermBtn').addEventListener('click', runPermutation);
    document.getElementById('glossarySearch').addEventListener('input', renderGlossary);

    document.getElementById('searchInput').addEventListener('input', loadQuipus);
    document.getElementById('minCordsInput').addEventListener('input', (e) => {
      document.getElementById('minCordsLabel').textContent = e.target.value;
      loadQuipus();
    });

    setupSqlConsole();
    init();
  </script>
</body>
</html>
