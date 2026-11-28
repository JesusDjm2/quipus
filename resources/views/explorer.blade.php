<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Analizador Etnohistórico del Corpus Quipu — Hackatón 2026</title>
  <link rel="icon" type="image/jpeg" href="{{ asset('images/quipu-icon.jpg') }}" />
  <link rel="apple-touch-icon" href="{{ asset('images/quipu-icon.jpg') }}" />
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
  <meta name="api-base" content="{{ url('/api') }}" />
  <link rel="stylesheet" href="@versioned('css/app.css')" />
  <link rel="stylesheet" href="@versioned('css/andean-background.css')" />
  <link rel="stylesheet" href="@versioned('css/games.css')" />
  <link rel="stylesheet" href="@versioned('css/utilities.css')" />
</head>
<body>
  <div id="andeanBg" class="andean-bg" aria-hidden="true"></div>
  <header>
    <div class="top-inner header-inner">
      <div class="brand-wrap">
        <img src="{{ asset('images/quipu-icon.jpg') }}" alt="Ícono del Analizador Quipu" class="brand-icon" width="44" height="44" />
        <div>
          <h1>Analizador Etnohistórico del Corpus Quipu</h1>
          <div class="header-sub">Hackatón Global del Quipu 2026 · Corpus OKR 2.1.0 &amp; Modelo Huánuco (QU10001)</div>
        </div>
      </div>
      <div class="header-actions">
        <span class="badge">NULL ≠ 0 · Validación Determinista</span>
        <button id="openSqlAuditBtn" type="button" class="btn-secondary" aria-haspopup="dialog" title="Abrir auditoría SQL (Ctrl+Shift+K)">Auditoría SQL</button>
        <button id="openMethodologyBtn" type="button" class="btn-secondary" aria-haspopup="dialog">Metodología y Transparencia</button>
      </div>
    </div>
  </header>

  <div class="stats-wrap">
    <div class="top-inner stats-bar" id="statsBar">Cargando estadísticas del corpus...</div>
  </div>

  <div class="app-shell">
    <aside class="sidebar" role="tablist" aria-label="Navegación principal del analizador">
      <div class="nav-indicator" id="navIndicator" aria-hidden="true"></div>
      <div class="sidebar-label">Secciones del Reto</div>
      <button class="nav-item active" role="tab" aria-selected="true" aria-controls="tab-challenge" data-tab="challenge">
        <span class="nav-title">1. Reto Huánuco (Niveles 1–3)</span>
        <span class="nav-sub">Ranking Top 5, #5 vs #6 y Azar</span>
      </button>
      <button class="nav-item" role="tab" aria-selected="false" aria-controls="tab-corpus" data-tab="corpus">
        <span class="nav-title">2. Explorador del Corpus</span>
        <span class="nav-sub">600 quipus, cuerdas y cortes</span>
      </button>
      <button class="nav-item" role="tab" aria-selected="false" aria-controls="tab-huanuco" data-tab="huanuco">
        <span class="nav-title">3. Modelo Huánuco (1549)</span>
        <span class="nav-sub">Referencia QU10001 y Visita</span>
      </button>
      <button class="nav-item" role="tab" aria-selected="false" aria-controls="tab-glossary" data-tab="glossary">
        <span class="nav-title">4. Glosario General</span>
        <span class="nav-sub">Términos, códigos y colores Ascher</span>
      </button>
      <button class="nav-item" role="tab" aria-selected="false" aria-controls="tab-games" data-tab="games">
        <span class="nav-title">5. Juegos Quipu</span>
        <span class="nav-sub">Nudos, Azar vs Diseño y Corte 50/50</span>
      </button>
      <div class="sidebar-footer">
        <button id="openSqlAuditShortcut" type="button" class="btn-sm w-full justify-start" aria-haspopup="dialog">Auditoría SQL (Solo lectura)</button>
      </div>
    </aside>

    <main class="content-area">
      <section id="tab-corpus" class="hidden">
      <div class="split">
        <div class="card">
          <div class="controls">
            <input id="searchInput" type="search" placeholder="Buscar por QU, KH, alias, museo o procedencia..." />
            <label class="fs-082 text-muted">
              Mínimo de cuerdas: <span id="minCordsLabel">0</span>
              <input id="minCordsInput" type="range" min="0" max="150" value="0" />
            </label>
          </div>
          <div class="fs-080 text-muted mb-8" id="listCount"></div>
          <div class="quipu-list" id="quipuList"></div>
        </div>

        <div class="card" id="quipuDetail">
          <div id="top5QuickBar" class="filter-chips mt-0"></div>
          <div id="quipuDetailBody" class="text-muted">Selecciona un quipu de la lista o un candidato del Top 5 para visualizar sus cuerdas, colores Ascher, nudos y valores.</div>
        </div>
      </div>
    </section>

    <section id="tab-challenge">
      <div class="card">
        <div class="flex justify-between items-center flex-wrap gap-12">
          <div>
            <h2 class="m-0">Análisis del Reto: Niveles 1, 2 y 3</h2>
            <div class="fs-084 text-muted">
              Evaluación reproducible sobre Valor, Posición/Grupos y Color Ascher (sin tratar <code>NULL</code> como 0).
            </div>
          </div>
          <div class="flex gap-8 items-center flex-wrap">
            <label class="fs-082 text-muted">Umbral mínimo (Nivel 1):
              <input id="minScoreInput" type="number" min="0" max="100" value="55" class="w-74 inline-block" />
            </label>
            <button id="runAnalysisBtn" type="button" class="btn-primary">Recalcular análisis</button>
            <button id="validateTop5Btn" type="button" class="btn-secondary">Validar Top 5 (Nivel 3)</button>
            <a id="exportCsvLink" href="{{ url('/api/analysis/export?minScore=55') }}" class="btn-secondary">Exportar CSV (600)</a>
          </div>
        </div>

        <div class="guide-grid" id="guideQuestionsGrid">
          <div class="guide-card">
            <div class="q-title">Pregunta I · Patrones Compatibles</div>
            <div class="text-muted">¿Qué quipus replican la bipartición numérica, grupos y contraste cromático de Huánuco sin imputar <code>NULL = 0</code>?</div>
          </div>
          <div class="guide-card q2">
            <div class="q-title">Pregunta II · Top 5 y #5 vs #6</div>
            <div class="text-muted">¿Cuáles son los 5 mejores candidatos y qué factor matemático separa al puesto #5 del #6?</div>
          </div>
          <div class="guide-card q3">
            <div class="q-title">Pregunta III · Prueba contra el Azar</div>
            <div class="text-muted">¿Las coincidencias superan al azar al permutar cuerdas con semilla determinista (<em>p ≤ 0.05</em>)?</div>
          </div>
        </div>

        <div class="huanuco-summary" id="challengeTransparency">Cargando análisis del corpus...</div>

        <div class="grid-2">
          <div class="card bg-alt">
            <h3 class="mt-0">Nivel 2 · Ranking Top 5 Candidatos</h3>
            <div id="top5List" class="fs-085"></div>
          </div>
          <div class="card bg-alt">
            <h3 class="mt-0">Comparativa Crítica · Puesto #5 vs #6</h3>
            <div id="compare5vs6" class="fs-085"></div>
          </div>
        </div>

        <div class="card mt-16 bg-alt">
          <div class="flex justify-between items-center flex-wrap gap-10">
            <div>
              <h3 class="m-0">Nivel 3 · Prueba contra el Azar (Permutación)</h3>
              <div class="fs-082 text-muted">
                Mezcla el orden de las cuerdas manteniendo juntas sus propiedades (valor y color) y compara contra el orden real.
              </div>
            </div>
            <div class="perm-controls flex gap-8 items-center flex-wrap">
              <input id="permQuInput" type="text" placeholder="Ej. QU0291" class="w-120" />
              <select id="permIterInput" class="w-130">
                <option value="100">100 mezclas</option>
                <option value="200" selected>200 mezclas</option>
                <option value="500">500 mezclas</option>
              </select>
              <button id="runPermBtn" class="btn-primary">Probar permutación</button>
            </div>
          </div>
          <div id="permResult" class="mt-12 fs-085 text-muted">
            Selecciona un candidato del Top 5 o escribe un código QU para ejecutar la prueba.
          </div>
        </div>

        <div class="mt-16">
          <h3>Nivel 1 · Candidatos Compatibles y Datos No Evaluables</h3>
          <div class="mh-42vh overflow-auto">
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
        <div class="flex justify-between items-center flex-wrap gap-8">
          <div>
            <h2 class="m-0">Ficha de Referencia: Quipu de Huánuco (QU10001)</h2>
            <span class="fs-082 text-muted">26 cuerdas de nivel 1 + 2 subsidiarias (#3.1, #4.1) · Visita a los Chupaychos (1549)</span>
          </div>
          <button id="toggleOfficialPlateBtn" type="button" class="btn-secondary">Ver lámina oficial (Open Quipu)</button>
        </div>
        <div class="filter-chips" id="huanucoScopeFilters" role="group" aria-label="Filtrar cuerdas por ámbito histórico 1549">
          <span class="fs-078 text-muted fw-600">Ámbito Visita 1549:</span>
          <button type="button" class="chip active" data-scope="all">Todas (26)</button>
          <button type="button" class="chip" data-scope="cuzco">Cuzco / Élite Inca</button>
          <button type="button" class="chip" data-scope="frontera">Frontera Militar (Chachapoyas / Quito)</button>
          <button type="button" class="chip" data-scope="huanuco">Huánuco Pampa / Tampu</button>
          <button type="button" class="chip" data-scope="local">Tributo / Territorio Local</button>
        </div>
        <div class="huanuco-summary" id="huanucoSummary"></div>
        <div class="huanuco-board" id="huanucoCanvas"></div>
        <div id="officialPlateBox" class="official-plate hidden">
          <div class="flex justify-between items-center mb-8 fs-082 text-muted">
            <strong>Lámina de referencia oficial · Open Quipu / QU1001</strong>
            <span>Fuente: Murra (1982, 1983) · World History Commons (1549)</span>
          </div>
          <img src="{{ asset('images/huanuco-qu10001.png') }}" alt="Diagrama oficial del Quipu de Huánuco QU1001" loading="lazy" />
        </div>
        <div class="flex justify-between items-center flex-wrap gap-12 mt-10 fs-078 text-muted">
          <div>
            <code>#</code> = orden registrado · <strong>Negrita</strong> = valor total · Letras = color Ascher ·
            Pasa el cursor o toca una cuerda para ver su prestación en la <strong>Visita de 1549</strong>. Las subsidiarias #3.1 y #4.1 no se incluyen en los subtotales.
          </div>
          <div id="huanucoLegend" class="flex gap-10 flex-wrap"></div>
        </div>
        <div class="mh-46vh overflow-auto mt-14">
          <table>
            <thead>
              <tr><th>Cuerda</th><th>Nivel</th><th>Color Ascher</th><th>Valor</th><th>Tramo</th><th>Prestación Chupaychu (Visita 1549)</th><th>Destino</th></tr>
            </thead>
            <tbody id="huanucoTable"></tbody>
          </table>
        </div>
      </div>
    </section>

    <section id="tab-glossary" class="hidden">
      <div class="card">
        <div class="flex justify-between items-center flex-wrap gap-12 mb-12">
          <div>
            <h2 class="m-0">Glosario General, Códigos y Colores Ascher</h2>
            <div class="fs-085 text-muted">Términos de análisis del reto (Corpus, Niveles 1–3, Permutación, Azar) + abreviaturas Ascher y 64 colores</div>
          </div>
          <input id="glossarySearch" type="search" placeholder="Filtrar códigos, colores o significados..." class="maxw-320" />
        </div>
        <div id="glossaryContent"></div>
      </div>

    </section>

    <section id="tab-games" class="hidden">
      <div class="card mb-14">
        <div class="games-hud">
          <div>
            <h2 class="m-0">Laboratorio Lúdico Quipucamayoc</h2>
            <div class="game-sub">Aprende jugando con datos reales del corpus: decodifica nudos decimales, distingue azar de diseño y encuentra el corte dual 50/50.</div>
          </div>
          <div class="games-stats">
            <span class="badge tabular" id="gameScoreBadge">Puntos: 0</span>
            <span class="badge tabular bg-estatal-soft text-estatal border-estatal-soft" id="gameStreakBadge">Racha: 0</span>
            <button type="button" class="btn-sm" id="resetGameStatsBtn">Reiniciar marcador</button>
          </div>
        </div>
      </div>

      <div class="games-grid">
        <!-- Juego 1: Descifra el Nudo -->
        <article class="game-card">
          <div class="flex justify-between items-center gap-8">
            <h3>1. Descifra el Nudo</h3>
            <button type="button" class="btn-sm" id="nextKnotGameBtn">Nueva cuerda</button>
          </div>
          <div class="game-sub" id="knotGameMeta">Cargando cuerda real del corpus...</div>
          <div class="knot-stage">
            <div id="knotSvgBox" class="shrink-0"></div>
            <div class="knot-legend">
              <div><strong>Lectura de arriba a abajo:</strong></div>
              <div>• <code>S</code> Nudo simple (decenas, centenas, miles)</div>
              <div>• <code>L</code> Nudo largo con vueltas (unidades 2–9)</div>
              <div>• <code>E</code> Nudo en ocho (unidad 1)</div>
              <div>• Espacio vacío = <code>0</code> en esa posición</div>
            </div>
          </div>
          <div class="flex gap-8 items-center">
            <input id="knotGuessInput" type="number" min="1" max="9999" placeholder="¿Qué número es?" />
            <button type="button" class="btn-primary" id="checkKnotBtn">Comprobar</button>
          </div>
          <div id="knotFeedback" class="game-feedback hidden"></div>
        </article>

        <!-- Juego 2: ¿Azar o Diseño? -->
        <article class="game-card">
          <div class="flex justify-between items-center gap-8">
            <h3>2. ¿Azar o Diseño? (Nivel 3)</h3>
            <button type="button" class="btn-sm" id="nextAzarGameBtn">Otro reto</button>
          </div>
          <div class="game-sub" id="azarGameMeta">Una tira es un quipu real del ranking; la otra es una permutación mezclada al azar. ¿Cuál es el auténtico?</div>
          <div id="azarChoices" class="dual-choice-grid"></div>
          <div id="azarFeedback" class="game-feedback hidden"></div>
        </article>

        <!-- Juego 3: Encuentra el Corte Dual 50/50 -->
        <article class="game-card col-span-full">
          <div class="flex justify-between items-center gap-8 flex-wrap">
            <div>
              <h3>3. Encuentra el Corte Dual 50/50 (Bloque A | Bloque B)</h3>
              <div class="game-sub" id="splitGameMeta">Haz clic en la cuerda donde crees que el quipu se divide mejor en dos mitades balanceadas.</div>
            </div>
            <button type="button" class="btn-sm" id="nextSplitGameBtn">Otro quipu</button>
          </div>
          <div id="splitStage" class="split-stage"></div>
          <div id="splitFeedback" class="game-feedback hidden"></div>
        </article>
      </div>
    </section>
    </main>
  </div>

  <div id="cordTooltip" class="cord-tooltip" role="tooltip" aria-hidden="true"></div>

  <dialog id="methodologyDialog" class="methodology-dialog" aria-labelledby="methodologyTitle">
    <div class="dialog-head">
      <h3 id="methodologyTitle" class="m-0">Metodología, Reglas y Transparencia (Hackatón Quipu 2026)</h3>
      <button id="closeMethodologyBtn" type="button" class="btn-sm">Cerrar</button>
    </div>
    <div class="dialog-body">
      <p class="mt-0 text-muted">
        Esta solución responde de manera determinista y auditable a las <strong>3 preguntas guía</strong> sobre el corpus Open Khipu Repository 2.1.0 (600 quipus, 52,706 cuerdas; el ranking evalúa las 37,526 cuerdas colgantes) y el modelo etnohistórico de Huánuco (<code>QU10001</code>).
      </p>
      <h4>1. Reglas de Integridad de Datos (No imputación)</h4>
      <ul>
        <li><strong><code>NULL ≠ 0</code>:</strong> Una cuerda sin valor numérico indica dato faltante o ilegible (<code>estado_valor</code>), nunca cero.</li>
        <li><strong>Umbral de evaluabilidad:</strong> Solo se evalúan quipus con al menos <strong>6 cuerdas con valor numérico</strong> y suma total &gt; 0. Los demás se reportan explícitamente en el conteo de no evaluables.</li>
        <li><strong>No forzar coincidencias:</strong> Las compatibilidades representan afinidad estructural/cromática con el género de Huánuco, no una traducción literal de contenido.</li>
      </ul>
      <h4>2. Ponderación Transparente (100 puntos)</h4>
      <ul>
        <li><strong>Balance entre 2 bloques contiguos (35 pts):</strong> Cercanía del corte óptimo <code>Bloque A | Bloque B</code> a una proporción 50/50.</li>
        <li><strong>Estructura de grupos (25 pts):</strong> Presencia de múltiples <code>grupo_ordinal</code> en ambos bloques y alineación del corte con frontera de grupo.</li>
        <li><strong>Patrón cromático Ascher (20 pts):</strong> Cobertura de color, contraste de paleta entre bloques (distancia Jaccard) y series consecutivas de 3+ cuerdas del mismo color.</li>
        <li><strong>Completitud numérica (20 pts):</strong> Proporción de cuerdas con valor registrado (penaliza presencia de <code>NULL</code>).</li>
      </ul>
      <h4>3. Validación Estadística (Nivel 3 · Permutación Determinista)</h4>
      <ul>
        <li>Se mezclan aleatoriamente las cuerdas manteniendo juntas las propiedades <code>(valor, color)</code> de cada cuerda con semilla determinista (<code>Mt19937</code> derivada de <code>codigo_qu | iteraciones</code>) para garantizar 100% de reproducibilidad.</li>
        <li>Se calcula el <em>p-value</em> empírico <code>(k + 1) / (N + 1)</code> para demostrar si la estructura observada supera al azar (<code>p ≤ 0.05</code>).</li>
      </ul>
      <h4>4. Fuentes Etnohistóricas y Transparencia de IA (Secciones 8 y 9)</h4>
      <ul>
        <li><strong>Fuentes históricas:</strong> Visita de 1549 a los Chupaychos (<em>World History Commons</em>) y John V. Murra (1982, <em>The Mit'a Obligations of Ethnic Groups to the Inka State</em>; 1983, <em>La mit'a al Tawantinsuyu</em>).</li>
        <li>Las bases del corpus (<code>quipus_large.sqlite</code>, <code>quipus_hackathon.sqlite</code>) permanecen excluidas del repositorio público y se consultan en solo lectura.</li>
        <li>Se emplearon herramientas de asistencia con IA para la arquitectura Laravel 12, refactorización UX/UI y pruebas automatizadas; todas las reglas matemáticas son deterministas y auditables en <code>app/Services/HuanucoAnalysisService.php</code>.</li>
      </ul>
    </div>
  </dialog>

  <dialog id="sqlAuditDialog" class="methodology-dialog sql-dialog" aria-labelledby="sqlAuditTitle">
    <div class="dialog-head">
      <div>
        <h3 id="sqlAuditTitle" class="m-0">Auditoría Técnica SQL</h3>
        <div class="fs-080 text-muted">Solo lectura · Para evaluadores y desarrolladores</div>
      </div>
      <div class="head-actions">
        <span class="kbd-hint"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>K</kbd> abre · <kbd>Esc</kbd> cierra</span>
        <button id="closeSqlAuditBtn" type="button" class="btn-sm">Cerrar</button>
      </div>
    </div>
    <div class="dialog-body">
      <div class="p-12-14 bg-alt border rounded-10 mb-14 fs-084">
        <strong>Guía de Tablas y Variables del Sistema:</strong>
        <p class="my-6-8 text-muted">
          Los datos provienen de la base extensa oficial del concurso <code>quipus_large.sqlite</code> (esquema OKR: <code>quipu</code>, <code>cord</code>, <code>okr_*</code>), expuesta también con las vistas en español de abajo. Las métricas de puntaje (<code>score</code>, <code>balance_score</code>, <code>split_index</code>, <code>p_value</code>) son calculadas por nuestro motor en PHP.
        </p>
        <div class="grid grid-auto-240 gap-8">
          <div>
            <code>quipus</code><br>
            <span class="text-muted fs-078"><code>codigo_qu</code>, <code>codigos_kh</code>, <code>alias</code>, <code>museo</code>, <code>procedencia</code>, <code>cuerdas_colgantes</code>, <code>cuerdas_subsidiarias</code></span>
          </div>
          <div>
            <code>reto_color_valor_posicion</code> (vista · solo colgantes)<br>
            <span class="text-muted fs-078"><code>codigo_qu</code>, <code>codigo_kh</code>, <code>cuerda_uid</code>, <code>posicion</code>, <code>grupo_ordinal</code>, <code>color</code>, <code>valor</code>, <code>estado_valor</code>, <code>n_nudos</code>, <code>longitud_cm</code></span>
          </div>
          <div>
            <code>cuerdas</code> (todos los niveles)<br>
            <span class="text-muted fs-078">mismas columnas + <code>nivel</code> (1 colgante, 2+ subsidiaria, &lt;0 superior), <code>cuerda_padre_uid</code>, <code>conexion_estado</code></span>
          </div>
          <div>
            <code>catalogo_colores</code> &amp; tablas crudas<br>
            <span class="text-muted fs-078"><code>codigo</code>, <code>descripcion</code>, <code>r, g, b</code> · <code>cord</code>, <code>okr_cord</code>, <code>okr_knot</code>, <code>okr_cord_cluster</code></span>
          </div>
        </div>
      </div>

      <h3 class="m-0 mb-8">Consultas oficiales (<code>consultas_ejemplo</code>)</h3>
      <div class="flex gap-8 flex-wrap mb-10" id="queryButtons"></div>
      <pre id="querySql" class="hidden"></pre>
      <div class="mh-38vh overflow-auto mb-18" id="queryResults"></div>

      <h3 class="m-0 mb-6">Consola SQL Visual (solo lectura)</h3>
      <p class="fs-084 text-muted mt-0">
        Ejecuta consultas <code>SELECT</code> / <code>WITH</code> / <code>PRAGMA table_info</code> directo en el navegador.
      </p>
      <div class="flex gap-8 flex-wrap mb-10" id="sqlPresets"></div>
      <textarea id="sqlInput" class="sql-editor w-full fs-088 p-10 border rounded-8" rows="5">SELECT posicion, color, valor, estado_valor
FROM reto_color_valor_posicion
WHERE codigo_qu = 'QU0291' AND codigo_kh = 'KH0304'
ORDER BY posicion, cuerda_uid
LIMIT 8;</textarea>
      <div class="flex gap-10 items-center flex-wrap my-10">
        <button id="runSqlBtn" type="button" class="btn-primary">Ejecutar consulta (Ctrl+Enter)</button>
        <button id="copySqlBtn" type="button" class="btn-secondary">Copiar SQL</button>
        <span id="sqlStatus" class="fs-084 text-muted"></span>
      </div>
      <div class="mh-48vh overflow-auto" id="sqlResults"></div>
    </div>
  </dialog>

  <script src="@versioned('js/app.js')"></script>
  <script src="@versioned('js/andean-background.js')"></script>
  <script src="@versioned('js/games.js')"></script>
  <script src="@versioned('js/main.js')"></script>
</body>
</html>
