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
  <style>
    :root {
      --bg: #f5f2eb;
      --surface: #ffffff;
      --surface-alt: #faf8f4;
      --ink: #1e1c18;
      --muted: #5f594e;
      --border: #dcd5c7;
      --accent: #8c3b2b;
      --accent-hover: #742f22;
      --accent-soft: #f5e6e2;
      --estatal: #1f5c6e;
      --estatal-soft: #e6f0f3;
      --local: #8c5a1a;
      --local-soft: #f6efe4;
      --fuera: #716a5f;
      --shadow-sm: 0 1px 2px rgba(30, 28, 24, 0.04), 0 4px 12px rgba(30, 28, 24, 0.04);
      --shadow-md: 0 4px 16px rgba(30, 28, 24, 0.08), 0 12px 28px rgba(30, 28, 24, 0.06);
      --radius: 12px;
    }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
      margin: 0;
      font-family: 'Instrument Sans', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      background: var(--bg);
      color: var(--ink);
      line-height: 1.45;
      overflow-x: hidden;
      min-height: 100dvh;
    }
    .tabular, table td, table th, .stat strong, .summary-box .value, .cord-val {
      font-variant-numeric: tabular-nums;
    }
    code, pre, textarea.sql-editor {
      font-family: ui-monospace, 'Cascadia Code', Consolas, monospace;
    }
    /* Franjas superiores: fondo a todo el ancho, contenido alineado con .app-shell */
    .top-inner {
      max-width: 1360px;
      margin: 0 auto;
      padding-left: clamp(14px, 2vw, 24px);
      padding-right: clamp(14px, 2vw, 24px);
    }
    header {
      background: var(--surface);
      border-bottom: 1px solid var(--border);
    }
    .header-inner {
      padding-top: 14px;
      padding-bottom: 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 12px;
    }
    .brand-wrap { display: flex; align-items: center; gap: 12px; }
    .brand-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      object-fit: cover;
      border: 1px solid var(--border);
      box-shadow: var(--shadow-sm);
      flex-shrink: 0;
    }
    header h1 { margin: 0; font-size: clamp(1.05rem, 2vw, 1.28rem); letter-spacing: -0.01em; }
    .header-sub { font-size: 0.82rem; color: var(--muted); }
    .header-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .badge {
      font-size: 0.76rem;
      background: var(--accent-soft);
      color: var(--accent);
      padding: 5px 11px;
      border-radius: 999px;
      font-weight: 600;
      border: 1px solid rgba(140, 59, 43, 0.18);
    }
    .stats-wrap {
      background: #ece6da;
      border-bottom: 1px solid var(--border);
    }
    .stats-bar {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 10px;
      padding-top: 12px;
      padding-bottom: 12px;
      font-size: 0.78rem;
      color: var(--muted);
    }
    .stat {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 10px;
      padding: 8px 12px;
      display: flex;
      flex-direction: column;
      gap: 1px;
      min-width: 0;
    }
    .stat strong { font-size: 1.08rem; color: var(--ink); line-height: 1.2; }
    .stat span { overflow-wrap: anywhere; }
    @media (max-width: 640px) {
      .stats-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .app-shell {
      max-width: 1360px;
      margin: 0 auto;
      padding: clamp(14px, 2vw, 24px);
      display: grid;
      grid-template-columns: 248px minmax(0, 1fr);
      gap: 22px;
      align-items: start;
    }
    .sidebar {
      position: sticky;
      top: 16px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 12px;
      box-shadow: var(--shadow-sm);
      display: flex;
      flex-direction: column;
      gap: 6px;
      z-index: 20;
    }
    .sidebar-label {
      font-size: 0.7rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--muted);
      padding: 4px 10px 2px;
    }
    .nav-item {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      gap: 2px;
      width: 100%;
      text-align: left;
      border: 1px solid transparent;
      border-left: 3px solid transparent;
      background: transparent;
      padding: 10px 12px;
      min-height: 44px;
      cursor: pointer;
      border-radius: 8px;
      color: var(--ink);
      transition: background-color 0.15s, border-color 0.15s;
    }
    .nav-item:hover { background: var(--surface-alt); }
    .nav-item.active {
      background: var(--accent-soft);
      border-color: rgba(140, 59, 43, 0.22);
      border-left-color: var(--accent);
      color: var(--accent);
    }
    .nav-item .nav-title { font-weight: 700; font-size: 0.88rem; }
    .nav-item .nav-sub { font-size: 0.74rem; color: var(--muted); font-weight: 400; }
    .nav-item.active .nav-sub { color: var(--accent); opacity: 0.85; }
    .sidebar-footer {
      margin-top: 8px;
      padding-top: 10px;
      border-top: 1px solid var(--border);
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .tab:focus-visible, .nav-item:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
      outline: 2px solid var(--accent);
      outline-offset: 2px;
    }
    .tab {
      border: 1px solid var(--border);
      background: var(--surface);
      padding: 8px 13px;
      min-height: 38px;
      cursor: pointer;
      font-weight: 600;
      font-size: 0.82rem;
      color: var(--muted);
      border-radius: 8px;
      white-space: nowrap;
      flex-shrink: 0;
      transition: color 0.15s, background-color 0.15s, border-color 0.15s;
    }
    .tab:hover { color: var(--ink); background: var(--surface-alt); }
    .tab.active {
      background: var(--accent-soft);
      color: var(--accent);
      border-color: var(--accent);
    }
    main.content-area {
      max-width: 1060px;
      width: 100%;
      min-width: 0;
      padding: 0;
      margin: 0;
    }
    @media (max-width: 900px) {
      .app-shell { grid-template-columns: 1fr; gap: 14px; }
      .sidebar {
        position: sticky;
        top: 0;
        flex-direction: row;
        overflow-x: auto;
        scrollbar-width: none;
        padding: 8px;
        border-radius: 0;
        margin: -14px -14px 0;
      }
      .sidebar::-webkit-scrollbar { display: none; }
      .sidebar-label, .sidebar-footer { display: none; }
      .nav-item {
        width: auto;
        flex-shrink: 0;
        border-left-width: 1px;
        border-bottom: 3px solid transparent;
        padding: 8px 12px;
      }
      .nav-item.active { border-left-color: rgba(140, 59, 43, 0.22); border-bottom-color: var(--accent); }
      .nav-item .nav-sub { display: none; }
    }
    section[id^="tab-"] { scroll-margin-top: 24px; }
    .hidden { display: none !important; }
    .split {
      display: grid;
      grid-template-columns: 310px minmax(0, 1fr);
      gap: 20px;
      align-items: start;
    }
    @media (max-width: 960px) { .split { grid-template-columns: 1fr; } }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: clamp(14px, 2vw, 18px);
      box-shadow: var(--shadow-sm);
    }
    .controls { display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px; }
    input, select {
      padding: 9px 12px;
      min-height: 40px;
      border: 1px solid var(--border);
      border-radius: 8px;
      font-size: 0.9rem;
      width: 100%;
      background: var(--surface);
      color: var(--ink);
    }
    .quipu-list {
      max-height: 64vh;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 6px;
      padding-right: 2px;
    }
    .quipu-item {
      padding: 10px 12px;
      border: 1px solid var(--border);
      border-radius: 8px;
      cursor: pointer;
      transition: background-color 0.14s, border-color 0.14s, transform 0.14s;
    }
    .quipu-item:hover { background: var(--surface-alt); border-color: #c8bfae; }
    .quipu-item.active { border-color: var(--accent); background: var(--accent-soft); }
    .quipu-item .top { display: flex; justify-content: space-between; font-weight: 700; font-size: 0.9rem; gap: 8px; }
    .quipu-item .meta { font-size: 0.78rem; color: var(--muted); margin-top: 3px; }
    .cords-canvas {
      display: flex;
      gap: 6px;
      overflow-x: auto;
      padding: 20px 12px 16px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-radius: 10px;
      border-top: 6px solid #5a4634;
      min-height: 220px;
      align-items: flex-start;
      position: relative;
    }
    .cord-col {
      display: flex;
      flex-direction: column;
      align-items: center;
      min-width: 36px;
      font-size: 0.72rem;
      padding: 3px 2px;
      border-radius: 6px;
      cursor: pointer;
      transition: background-color 0.12s;
    }
    .cord-col:hover, .cord-col:focus-visible { background: rgba(140, 59, 43, 0.08); }
    .cord-col.block-a { border-bottom: 2px solid var(--estatal); }
    .cord-col.block-b { border-bottom: 2px solid var(--local); }
    .cord-pos { color: var(--muted); margin-bottom: 4px; font-size: 0.68rem; }
    .cord-line {
      width: 11px;
      border-radius: 5px;
      border: 1px solid rgba(0,0,0,0.28);
      min-height: 36px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: space-evenly;
      padding: 3px 0;
    }
    .knot-dot {
      width: 5px;
      height: 5px;
      border-radius: 999px;
      background: rgba(30, 28, 24, 0.72);
      border: 1px solid rgba(255, 255, 255, 0.65);
      flex-shrink: 0;
    }
    .cord-val {
      margin-top: 6px;
      font-weight: 700;
      font-size: 0.76rem;
    }
    .cord-val.null { color: #b5473c; font-weight: 500; font-style: italic; }
    .cord-color-code {
      color: var(--muted);
      font-size: 0.67rem;
      max-width: 46px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .split-marker {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 0 8px;
      border-left: 2px dashed var(--accent);
      margin: 0 4px;
      min-height: 155px;
      flex-shrink: 0;
    }
    .split-badge {
      font-size: 0.68rem;
      font-weight: 700;
      color: #fff;
      background: var(--accent);
      padding: 3px 7px;
      border-radius: 999px;
      white-space: nowrap;
    }
    .analysis-banner {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      border-radius: 10px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      margin-bottom: 12px;
      font-size: 0.84rem;
    }
    table { width: 100%; border-collapse: collapse; font-size: 0.84rem; margin-top: 10px; }
    th, td { padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; }
    th { background: var(--surface-alt); font-weight: 600; position: sticky; top: 0; z-index: 2; }
    .pill {
      display: inline-block;
      padding: 3px 9px;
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
      grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
      gap: 10px;
      margin: 12px 0 16px;
    }
    .summary-box {
      padding: 12px 14px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-alt);
    }
    .summary-box .label { font-size: 0.74rem; color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; }
    .summary-box .value { font-size: 1.35rem; font-weight: 800; margin: 3px 0; }
    .summary-box .formula { font-size: 0.78rem; color: var(--muted); }
    .huanuco-board {
      display: flex;
      align-items: flex-start;
      overflow-x: auto;
      padding: 18px 14px 14px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-top: 6px solid #5a4634;
      border-radius: 10px;
      gap: 0;
    }
    .huanuco-group { display: flex; flex-direction: column; align-items: stretch; flex-shrink: 0; }
    .huanuco-group-cords { display: flex; gap: 8px; align-items: flex-start; }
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
    .huanuco-gap-line { height: 1px; width: 100%; border-top: 1px dashed #8a8377; position: relative; }
    .huanuco-gap-label { font-size: 0.7rem; color: var(--muted); margin-top: 4px; white-space: nowrap; }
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
      background: #ece6da;
      padding: 2px 6px;
      border-radius: 999px;
      white-space: nowrap;
    }
    .grid-2 {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(310px, 1fr));
      gap: 16px;
      margin-top: 14px;
    }
    .btn-sm, .btn-primary, .btn-secondary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.14s, border-color 0.14s, transform 0.1s;
      text-decoration: none;
    }
    .btn-sm {
      border: 1px solid var(--border);
      background: var(--surface-alt);
      color: var(--ink);
      padding: 6px 11px;
      min-height: 36px;
      font-size: 0.78rem;
    }
    .btn-sm:hover { background: var(--accent-soft); border-color: var(--accent); color: var(--accent); }
    .btn-secondary {
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--ink);
      padding: 8px 14px;
      min-height: 40px;
      font-size: 0.84rem;
    }
    .btn-secondary:hover { background: var(--surface-alt); border-color: #b8ae9c; }
    .btn-primary {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 9px 16px;
      min-height: 40px;
      font-size: 0.86rem;
    }
    .btn-primary:hover { background: var(--accent-hover); }
    @media (max-width: 640px) {
      .btn-sm { min-height: 44px; padding: 8px 12px; }
    }
    .hist-chart {
      display: flex;
      align-items: flex-end;
      gap: 4px;
      height: 155px;
      padding: 12px 10px 6px;
      background: var(--surface);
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
      transform-origin: bottom;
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
    .cord-tooltip {
      position: fixed;
      z-index: 60;
      pointer-events: none;
      background: #1e1c18;
      color: #f6f4ef;
      padding: 8px 11px;
      border-radius: 8px;
      font-size: 0.78rem;
      box-shadow: var(--shadow-md);
      max-width: 260px;
      opacity: 0;
      transition: opacity 0.12s;
    }
    .cord-tooltip.visible { opacity: 1; }
    dialog.methodology-dialog {
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 0;
      max-width: 720px;
      width: calc(100% - 28px);
      box-shadow: var(--shadow-md);
      background: var(--surface);
      color: var(--ink);
    }
    dialog.methodology-dialog::backdrop {
      background: rgba(30, 28, 24, 0.45);
      backdrop-filter: blur(2px);
    }
    .dialog-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
    }
    .dialog-body {
      padding: 18px 20px;
      max-height: 75dvh;
      overflow-y: auto;
      font-size: 0.9rem;
    }
    .dialog-body h4 { margin: 14px 0 6px; color: var(--accent); }
    dialog.sql-dialog { max-width: 1120px; }
    dialog.sql-dialog .dialog-body { max-height: 82dvh; }
    .dialog-head .head-actions { display: flex; align-items: center; gap: 10px; }
    .kbd-hint { font-size: 0.74rem; color: var(--muted); }
    kbd {
      font-family: ui-monospace, 'Cascadia Code', Consolas, monospace;
      font-size: 0.72rem;
      padding: 1px 5px;
      border: 1px solid var(--border);
      border-bottom-width: 2px;
      border-radius: 4px;
      background: var(--surface-alt);
    }
    .dialog-body ul { margin: 6px 0 12px; padding-left: 18px; }
    .guide-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 10px;
      margin: 14px 0;
    }
    .guide-card {
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-left: 4px solid var(--accent);
      border-radius: 10px;
      padding: 10px 12px;
      font-size: 0.82rem;
    }
    .guide-card.q2 { border-left-color: var(--estatal); }
    .guide-card.q3 { border-left-color: var(--local); }
    .guide-card .q-title { font-weight: 700; font-size: 0.84rem; margin-bottom: 3px; }
    .score-meters {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 6px;
      margin: 8px 0;
    }
    .score-meter { font-size: 0.7rem; color: var(--muted); }
    .score-track {
      height: 6px;
      background: #e6dfd3;
      border-radius: 999px;
      overflow: hidden;
      margin-top: 2px;
    }
    .score-fill {
      height: 100%;
      border-radius: 999px;
      transform-origin: left center;
      background: var(--accent);
    }
    .score-fill.estatal { background: var(--estatal); }
    .score-fill.local { background: var(--local); }
    .score-fill.fuera { background: var(--fuera); }
    .filter-chips {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin: 10px 0;
      align-items: center;
    }
    .chip {
      border: 1px solid var(--border);
      background: var(--surface);
      color: var(--ink);
      padding: 6px 12px;
      min-height: 36px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.14s, color 0.14s, border-color 0.14s;
    }
    .chip:hover { background: var(--surface-alt); border-color: var(--accent); }
    .chip.active { background: var(--accent); color: #fff; border-color: var(--accent); }
    .cord-wrap.dimmed { opacity: 0.24; transition: opacity 0.2s; }
    .cord-wrap { transition: opacity 0.2s, transform 0.15s; cursor: pointer; }
    .cord-wrap:hover { transform: translateY(-2px); }
    .minimap-wrap {
      margin-bottom: 10px;
      padding: 8px 10px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-radius: 8px;
    }
    .minimap-bar {
      display: flex;
      height: 12px;
      border-radius: 6px;
      overflow: hidden;
      gap: 1px;
      background: #e6dfd3;
    }
    .minimap-seg { flex: 1; min-width: 1px; }
    .official-plate {
      margin-top: 12px;
      padding: 12px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-radius: 10px;
    }
    .official-plate img {
      width: 100%;
      height: auto;
      border-radius: 6px;
      border: 1px solid var(--border);
      display: block;
    }

    /* Capa ambiental andina / quipu detrás de toda la interfaz */
    header, .stats-wrap { position: relative; z-index: 1; }
    .app-shell { position: relative; z-index: 1; pointer-events: none; }
    .sidebar, .app-shell > main { pointer-events: auto; }
    dialog { z-index: 20; }
    .andean-bg {
      position: fixed;
      inset: 0;
      z-index: 0;
      overflow: hidden;
      pointer-events: none;
    }
    .andean-threads {
      position: fixed;
      inset: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
    }
    .andean-icon {
      position: fixed;
      top: 0;
      left: 0;
      pointer-events: none;
      color: #7c674f;
      opacity: 0.22;
      transition: opacity 0.35s ease, color 0.35s ease;
      will-change: transform, opacity;
      user-select: none;
    }
    .andean-icon.c1 { color: #8c3b2b; }
    .andean-icon.c2 { color: #1f5c6e; }
    .andean-icon.c3 { color: #8c5a1a; }
    .andean-icon.active {
      opacity: 0.48;
    }
    @media (prefers-reduced-motion: reduce) {
      .andean-icon { transition: none; }
    }

    /* Laboratorio Lúdico (3 mini-juegos) */
    .games-hud {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .games-stats {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      align-items: center;
    }
    .games-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 14px;
    }
    .game-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 16px;
      box-shadow: var(--shadow-sm);
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .game-card h3 { margin: 0; font-size: 1rem; }
    .game-sub { font-size: 0.82rem; color: var(--muted); }
    .knot-stage {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 12px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-radius: 10px;
      min-height: 180px;
    }
    .knot-legend { font-size: 0.78rem; color: var(--muted); display: grid; gap: 6px; }
    .dual-choice-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 10px;
    }
    .dual-choice-btn {
      text-align: left;
      padding: 10px 12px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: var(--surface-alt);
      cursor: pointer;
      transition: border-color 0.16s, background 0.16s, transform 0.16s;
    }
    .dual-choice-btn:hover { border-color: var(--accent); background: #fff; transform: translateY(-1px); }
    .dual-choice-btn.correct { border-color: #2f7d4d; background: #edf7f1; }
    .dual-choice-btn.wrong { border-color: #b5473c; background: #fdf0ee; }
    .mini-strip {
      display: flex;
      align-items: flex-end;
      gap: 2px;
      height: 54px;
      padding: 6px;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 6px;
      overflow: hidden;
    }
    .mini-bar {
      flex: 1;
      min-width: 2px;
      border-radius: 2px 2px 0 0;
    }
    .split-stage {
      display: flex;
      align-items: flex-end;
      gap: 3px;
      height: 112px;
      padding: 10px 8px 6px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
      border-radius: 10px;
      overflow-x: auto;
    }
    .split-cord {
      flex: 1;
      min-width: 7px;
      height: 100%;
      display: flex;
      align-items: flex-end;
      cursor: pointer;
      position: relative;
      border-right: 2px solid transparent;
      transition: border-color 0.14s, transform 0.14s;
    }
    .split-cord:hover { border-right-color: var(--accent); transform: translateY(-2px); }
    .split-cord.user-cut { border-right: 3px dashed var(--estatal); }
    .split-cord.opt-cut { border-right: 3px solid var(--accent); }
    .split-cord-fill {
      width: 100%;
      border-radius: 3px 3px 0 0;
      min-height: 6px;
    }
    .game-feedback {
      font-size: 0.84rem;
      padding: 8px 10px;
      border-radius: 8px;
      background: var(--surface-alt);
      border: 1px solid var(--border);
    }
    .game-feedback.ok { background: #edf7f1; border-color: #9bd0ae; color: #1f5c37; }
    .game-feedback.bad { background: #fdf0ee; border-color: #e6b3ad; color: #8c2f25; }
  </style>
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
        <button id="openSqlAuditShortcut" type="button" class="btn-sm" aria-haspopup="dialog" style="width:100%;justify-content:flex-start;">Auditoría SQL (Solo lectura)</button>
      </div>
    </aside>

    <main class="content-area">
      <section id="tab-corpus" class="hidden">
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
          <div id="top5QuickBar" class="filter-chips" style="margin-top:0;"></div>
          <div id="quipuDetailBody" style="color:var(--muted);">Selecciona un quipu de la lista o un candidato del Top 5 para visualizar sus cuerdas, colores Ascher, nudos y valores.</div>
        </div>
      </div>
    </section>

    <section id="tab-challenge">
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <div>
            <h2 style="margin:0;">Análisis del Reto: Niveles 1, 2 y 3</h2>
            <div style="font-size:0.84rem;color:var(--muted);">
              Evaluación reproducible sobre Valor, Posición/Grupos y Color Ascher (sin tratar <code>NULL</code> como 0).
            </div>
          </div>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <label style="font-size:0.82rem;color:var(--muted);">Umbral mínimo (Nivel 1):
              <input id="minScoreInput" type="number" min="0" max="100" value="55" style="width:74px;display:inline-block;" />
            </label>
            <button id="runAnalysisBtn" type="button" class="btn-primary">Recalcular análisis</button>
            <button id="validateTop5Btn" type="button" class="btn-secondary">Validar Top 5 (Nivel 3)</button>
            <a id="exportCsvLink" href="{{ url('/api/analysis/export?minScore=55') }}" class="btn-secondary">Exportar CSV (600)</a>
          </div>
        </div>

        <div class="guide-grid" id="guideQuestionsGrid">
          <div class="guide-card">
            <div class="q-title">Pregunta I · Patrones Compatibles</div>
            <div style="color:var(--muted);">¿Qué quipus replican la bipartición numérica, grupos y contraste cromático de Huánuco sin imputar <code>NULL = 0</code>?</div>
          </div>
          <div class="guide-card q2">
            <div class="q-title">Pregunta II · Top 5 y #5 vs #6</div>
            <div style="color:var(--muted);">¿Cuáles son los 5 mejores candidatos y qué factor matemático separa al puesto #5 del #6?</div>
          </div>
          <div class="guide-card q3">
            <div class="q-title">Pregunta III · Prueba contra el Azar</div>
            <div style="color:var(--muted);">¿Las coincidencias superan al azar al permutar cuerdas con semilla determinista (<em>p ≤ 0.05</em>)?</div>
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
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
          <div>
            <h2 style="margin:0;">Ficha de Referencia: Quipu de Huánuco (QU10001)</h2>
            <span style="font-size:0.82rem;color:var(--muted);">26 cuerdas de nivel 1 + 2 subsidiarias (#3.1, #4.1) · Visita a los Chupaychos (1549)</span>
          </div>
          <button id="toggleOfficialPlateBtn" type="button" class="btn-secondary">Ver lámina oficial (Open Quipu)</button>
        </div>
        <div class="filter-chips" id="huanucoScopeFilters" role="group" aria-label="Filtrar cuerdas por ámbito histórico 1549">
          <span style="font-size:0.78rem;color:var(--muted);font-weight:600;">Ámbito Visita 1549:</span>
          <button type="button" class="chip active" data-scope="all">Todas (26)</button>
          <button type="button" class="chip" data-scope="cuzco">Cuzco / Élite Inca</button>
          <button type="button" class="chip" data-scope="frontera">Frontera Militar (Chachapoyas / Quito)</button>
          <button type="button" class="chip" data-scope="huanuco">Huánuco Pampa / Tampu</button>
          <button type="button" class="chip" data-scope="local">Tributo / Territorio Local</button>
        </div>
        <div class="huanuco-summary" id="huanucoSummary"></div>
        <div class="huanuco-board" id="huanucoCanvas"></div>
        <div id="officialPlateBox" class="official-plate hidden">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:0.82rem;color:var(--muted);">
            <strong>Lámina de referencia oficial · Open Quipu / QU1001</strong>
            <span>Fuente: Murra (1982, 1983) · World History Commons (1549)</span>
          </div>
          <img src="{{ asset('images/huanuco-qu10001.png') }}" alt="Diagrama oficial del Quipu de Huánuco QU1001" loading="lazy" />
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:10px;font-size:0.78rem;color:var(--muted);">
          <div>
            <code>#</code> = orden registrado · <strong>Negrita</strong> = valor total · Letras = color Ascher ·
            Pasa el cursor o toca una cuerda para ver su prestación en la <strong>Visita de 1549</strong>. Las subsidiarias #3.1 y #4.1 no se incluyen en los subtotales.
          </div>
          <div id="huanucoLegend" style="display:flex;gap:10px;flex-wrap:wrap;"></div>
        </div>
        <div style="max-height:46vh;overflow:auto;margin-top:14px;">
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
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
          <div>
            <h2 style="margin:0;">Glosario General, Códigos y Colores Ascher</h2>
            <div style="font-size:0.85rem;color:var(--muted);">Términos de análisis del reto (Corpus, Niveles 1–3, Permutación, Azar) + abreviaturas Ascher y 64 colores</div>
          </div>
          <input id="glossarySearch" type="search" placeholder="Filtrar códigos, colores o significados..." style="max-width:320px;" />
        </div>
        <div id="glossaryContent"></div>
      </div>

    </section>

    <section id="tab-games" class="hidden">
      <div class="card" style="margin-bottom:14px;">
        <div class="games-hud">
          <div>
            <h2 style="margin:0;">Laboratorio Lúdico Quipucamayoc</h2>
            <div class="game-sub">Aprende jugando con datos reales del corpus: decodifica nudos decimales, distingue azar de diseño y encuentra el corte dual 50/50.</div>
          </div>
          <div class="games-stats">
            <span class="badge tabular" id="gameScoreBadge">Puntos: 0</span>
            <span class="badge tabular" id="gameStreakBadge" style="background:var(--estatal-soft);color:var(--estatal);border-color:rgba(31,92,110,0.22);">Racha: 0</span>
            <button type="button" class="btn-sm" id="resetGameStatsBtn">Reiniciar marcador</button>
          </div>
        </div>
      </div>

      <div class="games-grid">
        <!-- Juego 1: Descifra el Nudo -->
        <article class="game-card">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <h3>1. Descifra el Nudo</h3>
            <button type="button" class="btn-sm" id="nextKnotGameBtn">Nueva cuerda</button>
          </div>
          <div class="game-sub" id="knotGameMeta">Cargando cuerda real del corpus...</div>
          <div class="knot-stage">
            <div id="knotSvgBox" style="flex-shrink:0;"></div>
            <div class="knot-legend">
              <div><strong>Lectura de arriba a abajo:</strong></div>
              <div>• <code>S</code> Nudo simple (decenas, centenas, miles)</div>
              <div>• <code>L</code> Nudo largo con vueltas (unidades 2–9)</div>
              <div>• <code>E</code> Nudo en ocho (unidad 1)</div>
              <div>• Espacio vacío = <code>0</code> en esa posición</div>
            </div>
          </div>
          <div style="display:flex;gap:8px;align-items:center;">
            <input id="knotGuessInput" type="number" min="1" max="9999" placeholder="¿Qué número es?" />
            <button type="button" class="btn-primary" id="checkKnotBtn">Comprobar</button>
          </div>
          <div id="knotFeedback" class="game-feedback hidden"></div>
        </article>

        <!-- Juego 2: ¿Azar o Diseño? -->
        <article class="game-card">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
            <h3>2. ¿Azar o Diseño? (Nivel 3)</h3>
            <button type="button" class="btn-sm" id="nextAzarGameBtn">Otro reto</button>
          </div>
          <div class="game-sub" id="azarGameMeta">Una tira es un quipu real del ranking; la otra es una permutación mezclada al azar. ¿Cuál es el auténtico?</div>
          <div id="azarChoices" class="dual-choice-grid"></div>
          <div id="azarFeedback" class="game-feedback hidden"></div>
        </article>

        <!-- Juego 3: Encuentra el Corte Dual 50/50 -->
        <article class="game-card" style="grid-column: 1 / -1;">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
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
      <h3 id="methodologyTitle" style="margin:0;">Metodología, Reglas y Transparencia (Hackatón Quipu 2026)</h3>
      <button id="closeMethodologyBtn" type="button" class="btn-sm">Cerrar</button>
    </div>
    <div class="dialog-body">
      <p style="margin-top:0;color:var(--muted);">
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
        <h3 id="sqlAuditTitle" style="margin:0;">Auditoría Técnica SQL</h3>
        <div style="font-size:0.8rem;color:var(--muted);">Solo lectura · Para evaluadores y desarrolladores</div>
      </div>
      <div class="head-actions">
        <span class="kbd-hint"><kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>K</kbd> abre · <kbd>Esc</kbd> cierra</span>
        <button id="closeSqlAuditBtn" type="button" class="btn-sm">Cerrar</button>
      </div>
    </div>
    <div class="dialog-body">
      <div style="padding:12px 14px;background:var(--surface-alt);border:1px solid var(--border);border-radius:10px;margin-bottom:14px;font-size:0.84rem;">
        <strong>Guía de Tablas y Variables del Sistema:</strong>
        <p style="margin:6px 0 8px;color:var(--muted);">
          Los datos provienen de la base extensa oficial del concurso <code>quipus_large.sqlite</code> (esquema OKR: <code>quipu</code>, <code>cord</code>, <code>okr_*</code>), expuesta también con las vistas en español de abajo. Las métricas de puntaje (<code>score</code>, <code>balance_score</code>, <code>split_index</code>, <code>p_value</code>) son calculadas por nuestro motor en PHP.
        </p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px;">
          <div>
            <code>quipus</code><br>
            <span style="color:var(--muted);font-size:0.78rem;"><code>codigo_qu</code>, <code>codigos_kh</code>, <code>alias</code>, <code>museo</code>, <code>procedencia</code>, <code>cuerdas_colgantes</code>, <code>cuerdas_subsidiarias</code></span>
          </div>
          <div>
            <code>reto_color_valor_posicion</code> (vista · solo colgantes)<br>
            <span style="color:var(--muted);font-size:0.78rem;"><code>codigo_qu</code>, <code>codigo_kh</code>, <code>cuerda_uid</code>, <code>posicion</code>, <code>grupo_ordinal</code>, <code>color</code>, <code>valor</code>, <code>estado_valor</code>, <code>n_nudos</code>, <code>longitud_cm</code></span>
          </div>
          <div>
            <code>cuerdas</code> (todos los niveles)<br>
            <span style="color:var(--muted);font-size:0.78rem;">mismas columnas + <code>nivel</code> (1 colgante, 2+ subsidiaria, &lt;0 superior), <code>cuerda_padre_uid</code>, <code>conexion_estado</code></span>
          </div>
          <div>
            <code>catalogo_colores</code> &amp; tablas crudas<br>
            <span style="color:var(--muted);font-size:0.78rem;"><code>codigo</code>, <code>descripcion</code>, <code>r, g, b</code> · <code>cord</code>, <code>okr_cord</code>, <code>okr_knot</code>, <code>okr_cord_cluster</code></span>
          </div>
        </div>
      </div>

      <h3 style="margin:0 0 8px;">Consultas oficiales (<code>consultas_ejemplo</code>)</h3>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;" id="queryButtons"></div>
      <pre id="querySql" class="hidden"></pre>
      <div style="max-height:38vh;overflow:auto;margin-bottom:18px;" id="queryResults"></div>

      <h3 style="margin:0 0 6px;">Consola SQL Visual (solo lectura)</h3>
      <p style="font-size:0.84rem;color:var(--muted);margin-top:0;">
        Ejecuta consultas <code>SELECT</code> / <code>WITH</code> / <code>PRAGMA table_info</code> directo en el navegador.
      </p>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;" id="sqlPresets"></div>
      <textarea id="sqlInput" class="sql-editor" rows="5" style="width:100%;font-size:0.88rem;padding:10px;border:1px solid var(--border);border-radius:8px;">SELECT posicion, color, valor, estado_valor
FROM reto_color_valor_posicion
WHERE codigo_qu = 'QU0291' AND codigo_kh = 'KH0304'
ORDER BY posicion, cuerda_uid
LIMIT 8;</textarea>
      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:10px 0;">
        <button id="runSqlBtn" type="button" class="btn-primary">Ejecutar consulta (Ctrl+Enter)</button>
        <button id="copySqlBtn" type="button" class="btn-secondary">Copiar SQL</button>
        <span id="sqlStatus" style="font-size:0.84rem;color:var(--muted);"></span>
      </div>
      <div style="max-height:48vh;overflow:auto;" id="sqlResults"></div>
    </div>
  </dialog>

  <script>
    const API_BASE = @json(url('/api'));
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
    const TAB_IDS = ['challenge', 'corpus', 'huanuco', 'glossary', 'games'];

    function switchTab(tabId, updateUrl = true) {
      // Enlaces antiguos (?tab=sql / ?tab=queries): la auditoría ahora es un modal.
      if (tabId === 'queries' || tabId === 'sql') {
        tabId = 'challenge';
        openSqlAudit();
      }
      if (!TAB_IDS.includes(tabId)) tabId = 'challenge';

      document.querySelectorAll('.sidebar .nav-item').forEach((b) => {
        const isActive = b.dataset.tab === tabId;
        b.classList.toggle('active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });
      TAB_IDS.forEach((id) => {
        const el = document.getElementById(`tab-${id}`);
        if (el) el.classList.toggle('hidden', id !== tabId);
      });
      const activeSection = document.getElementById(`tab-${tabId}`);
      if (activeSection) {
        animateWithGsap((g) => g.fromTo(activeSection, { opacity: 0, y: 8 }, { opacity: 1, y: 0, duration: 0.22, ease: 'power2.out' }));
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
        mouse.x = e.clientX;
        mouse.y = e.clientY;
        mouse.active = true;
        mouse.isIdle = false;
        clearTimeout(idleTimer);
        idleTimer = setTimeout(() => {
          if (mouse.active) mouse.isIdle = true;
        }, 550);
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

        // Hilos delgados cuando los íconos se juntan alrededor del mouse
        if (threadsSvg) {
          if (mouse.active) {
            const near = items
              .filter((it) => it.isNear)
              .map((it) => ({
                cx: it.x + 9,
                cy: it.y + 9,
                ang: Math.atan2(it.y + 9 - mouse.y, it.x + 9 - mouse.x),
                d: Math.hypot(it.x + 9 - mouse.x, it.y + 9 - mouse.y),
              }))
              .filter((p) => p.d < 175)
              .sort((a, b) => a.ang - b.ang);

            if (near.length >= 2) {
              const alphaRing = Math.min(0.42, 0.14 + idleBlend * 0.28);
              const alphaSpoke = Math.min(0.26, 0.08 + idleBlend * 0.18);
              const lines = [];
              for (let i = 0; i < near.length; i++) {
                const p1 = near[i];
                const p2 = near[(i + 1) % near.length];
                // Hilo delgado entre íconos vecinos del anillo
                if (i < near.length - 1 || idleBlend > 0.25) {
                  lines.push(`<line x1="${p1.cx.toFixed(1)}" y1="${p1.cy.toFixed(1)}" x2="${p2.cx.toFixed(1)}" y2="${p2.cy.toFixed(1)}" stroke="#8c3b2b" stroke-width="0.85" stroke-opacity="${alphaRing.toFixed(2)}" stroke-linecap="round"/>`);
                }
                // Hilo radial fino hacia el centro (cursor)
                lines.push(`<line x1="${p1.cx.toFixed(1)}" y1="${p1.cy.toFixed(1)}" x2="${mouse.x.toFixed(1)}" y2="${mouse.y.toFixed(1)}" stroke="#1f5c6e" stroke-width="0.6" stroke-opacity="${alphaSpoke.toFixed(2)}" stroke-dasharray="3 3"/>`);
              }
              threadsSvg.innerHTML = lines.join('');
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

    initAndeanBackground();
    setupSqlConsole();
    init();
  </script>
</body>
</html>
