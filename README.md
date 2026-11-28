# Explorador y Analizador del Corpus Quipu — Hackatón Global del Quipu 2026

> **Guía rápida de contexto (para desarrolladores y asistentes de IA en VS Code / Claude):**  
> Este proyecto está desarrollado en **Laravel 12 (PHP 8.2+)** y responde a las **3 preguntas guía** de la **Hackatón Global del Quipu 2026** sobre el corpus de 600 quipus (Open Khipu Repository 2.1.0, base extensa *Large*: 52,706 cuerdas, de las cuales 37,526 son colgantes de nivel 1) y el modelo etnohistórico de referencia de **Huánuco (`QU10001` / `QU1001`)**.

---

## 1. Contexto y Reglas Clave del Concurso
- **Sitio oficial / Bases:** `https://hackatonquipu.com/bases`
- **Criterios de evaluación (100 pts):**
  1. Resultados, avance y respuesta a la pregunta guía (**35 pts** — 1.er criterio de desempate).
  2. Coherencia etnohistórica y aplicación del modelo (**25 pts** — 2.º criterio de desempate).
  3. Desarrollo y funcionamiento de la solución computacional (**25 pts**).
  4. Validación, documentación, transparencia y presentación (**15 pts**).
- **Reglas técnicas obligatorias:**
  - **`NULL` no equivale a `0`**: una cuerda sin valor numérico registrado indica dato faltante (`estado_valor`), nunca cero.
  - **No forzar coincidencias**: reportar explícitamente qué quipus fueron evaluables y cuáles quedaron fuera por falta de datos.
  - **Sección 8 (Protección del dataset)**: está prohibido redistribuir el dataset y los materiales oficiales. Por eso **no se incluyen en este repositorio** (excluidos en `.gitignore`): `quipus_large.sqlite`, `quipus_hackathon.sqlite`, los CSV de `storage/app/quipu/` y la lámina `public/images/huanuco-qu10001.png`. El código se publica con licencia **MIT** (`LICENSE`).
  - **Sección 9 (Transparencia de IA)**: se debe declarar qué herramientas de IA se usaron y en qué módulos.

---

## 2. El Modelo Etnohistórico de Referencia: Huánuco (`QU10001` / `QU1001`)
Basado en la visita de 1549 (servicios chupaychos al Inca):
- **26 cuerdas de nivel 1** agrupadas en **7 bloques** con espaciados ilustrativos (`2.0`, `4.0`, `2.0`, `3.0`, `6.0`, `2.0` cm) + **2 subsidiarias** (`#3.1` y `#4.1`) excluidas de los subtotales:
  - **Tramo Estatal:** `(800 + 700) + 500 = 2,000` (cuerdas `#1–#2`, `#3–#6`, `#25`).
  - **Tramo Local:** `(800 + 580) + 500 = 1,880` (cuerdas `#7–#12`, `#13–#21`, `#26`).
  - **Fuera del resumen:** cuerdas `#22–#24` (`BL`, `GG`) y subsidiarias `#3.1`, `#4.1`.
- Las 3 variables de análisis en el corpus son: **Valor**, **Posición / Grupos (`grupo_ordinal`)** y **Color Ascher** (operadores `-` helicoidal, `:` moteado, `%` con elemento).

---

## 3. Arquitectura del Proyecto (Laravel 12)

### Conexión de Base de Datos
- `config/database.php` define la conexión dedicada **`quipu`** (SQLite de solo lectura) apuntando a la base extensa oficial `storage/app/quipu/quipus_large.sqlite` (52,706 cuerdas: colgantes, subsidiarias y superiores, más las tablas OKR crudas). Con `QUIPU_DB_PATH` en `.env` se puede usar la base anterior `quipus_hackathon.sqlite`.
- La base extensa usa el esquema OKR en inglés (`quipu`, `cord`, `accepted_knot`, `accepted_color`, `okr_*`). **`app/Support/QuipuCompatLayer.php`** monta al abrir la conexión unas vistas temporales en español (`quipus`, `cuerdas`, `catalogo_colores`, `consultas_ejemplo`, `reto_color_valor_posicion`) definidas en **`database/quipu/compat_views.sql`**. El archivo `.sqlite` oficial no se modifica.
- Validación de la capa: en las 37,526 cuerdas colgantes, todas las columnas coinciden con `quipus_hackathon.sqlite`, y el Top 5 y las permutaciones son idénticos con ambas bases. `reto_color_valor_posicion` sigue limitada a cuerdas de nivel 1, así que el ranking es comparable.

### Modelos (`app/Models/`)
- `Quipu.php` (`quipus`, PK `codigo_qu`)
- `Cuerda.php` (`cuerdas`, PK `cuerda_uid`)
- `CatalogoColor.php` (`catalogo_colores`, PK `codigo`)
- `ConsultaEjemplo.php` (`consultas_ejemplo`, PK `titulo`)

### Servicios (`app/Services/`)
- **`QuipuCsvService.php`**: lee y parsea:
  - `storage/app/quipu/huanuco-QU10001.csv`
  - `storage/app/quipu/huanuco-QU10001-group_spacing.csv`
  - `storage/app/quipu/khipu-abbreviations.csv`
- **`QuipuCorpusService.php`**:
  - Estadísticas globales del corpus.
  - Listado de quipus con agregados en una sola consulta SQL (sin N+1).
  - Detalle de cuerdas desde `reto_color_valor_posicion`.
  - Ejecución de consultas de ejemplo y consola SQL restringida a `SELECT` / `WITH` / `PRAGMA` (sin sentencias encadenadas).
- **`HuanucoAnalysisService.php`** (resuelve las 3 preguntas guía):
  - **Nivel 1 (`analyzeCorpus`)**: evalúa cada quipu con $\ge 6$ cuerdas numéricas y suma $> 0$ sobre 100 puntos:
    - *Balance entre 2 bloques contiguos* (máx. 35 pts, cercanía a 50/50).
    - *Estructura de grupos* (máx. 25 pts, presencia de múltiples `grupo_ordinal` y corte alineado a frontera de grupo).
    - *Patrón cromático* (máx. 20 pts, cobertura, contraste Jaccard entre bloques y series consecutivas de 3+ cuerdas del mismo color).
    - *Completitud* (máx. 20 pts, proporción de cuerdas con valor no `NULL`).
  - **Nivel 2 (`top5` y `comparison_5_vs_6`)**: entrega el Top 5 de candidatos y una comparativa punto por punto entre el puesto **#5 y #6** indicando el factor decisivo.
  - **Nivel 3 (`runPermutationTest`)**: mezcla aleatoriamente el orden de las cuerdas $N$ veces ($100, 200, 500$) manteniendo juntas las propiedades `(valor, color)` de cada cuerda, calcula el *p-value* empírico y genera el histograma comparativo.

### Controladores, Rutas y Vista
- `app/Http/Controllers/ExplorerController.php` → `GET /` (`resources/views/explorer.blade.php`)
- `app/Http/Controllers/Api/QuipuApiController.php` (`routes/web.php` bajo prefijo `api/`):
  - `GET /api/summary`
  - `GET /api/quipus`
  - `GET /api/quipu/{codigoQu}`
  - `GET /api/example-query`
  - `POST /api/sql` (protegido con CSRF)
  - `GET /api/analysis/overview?minScore=55`
  - `GET /api/analysis/permutation/{codigoQu}?iterations=200`
- Estilos y scripts como archivos estáticos en `public/` (sin paso de compilación; con `?v=` automático por la directiva `@versioned` de `AppServiceProvider`):
  - CSS: `public/css/app.css`, `andean-background.css`, `games.css` y `utilities.css` (clases de utilidad que sustituyen a los antiguos `style=""`).
  - JS (scripts clásicos que comparten ámbito global y se cargan en este orden): `public/js/app.js`, `andean-background.js`, `games.js` y `main.js` (arranque).
- `resources/views/explorer.blade.php`: HTML limpio de la interfaz única con 6 pestañas (*Corpus*, *Reto Huánuco Niveles 1-3*, *Modelo Huánuco QU10001*, *Consultas de Ejemplo*, *Consola SQL Visual* y *Glosario de Códigos*).

---

## 4. Reproducción Local (XAMPP / Artisan)
1. Clona el repositorio e instala dependencias:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
2. Coloca los archivos oficiales del concurso (no incluidos en Git, Sección 8):
   - En `storage/app/quipu/`:
     - `quipus_large.sqlite` (base extensa, usada por defecto)
     - `huanuco-QU10001.csv`
     - `huanuco-QU10001-group_spacing.csv`
     - `khipu-abbreviations.csv`
     - *(opcional)* `quipus_hackathon.sqlite`, activándola con `QUIPU_DB_PATH`
   - En `public/images/`: `huanuco-qu10001.png` (lámina oficial QU1001)
3. Asegura la extensión `pdo_sqlite` habilitada en `php.ini`.
4. Ejecuta con `php artisan serve` o abre `http://localhost/quipu-explorer/public/` en XAMPP.

---

## 5. Despliegue en Producción
- Demo en vivo: `https://quipus.pachamamaspirit.com`
- En hosting compartido cPanel, el núcleo de Laravel se aloja en `quipu_core/` (bloqueado vía `.htaccess` con `Require all denied`) y la raíz pública solo expone `index.php`, `.htaccess` (con `AddHandler application/x-httpd-ea-php83 .php` para PHP 8.3) y assets estáticos, protegiendo `.env` y las bases `.sqlite` con error `403 Forbidden`.

---

## 6. Declaración de Uso de Inteligencia Artificial (Sección 9)
- Se utilizaron herramientas de asistencia con IA para migrar la aplicación inicial a Laravel 12, estructurar los servicios (`QuipuCsvService`, `QuipuCorpusService`, `HuanucoAnalysisService`), diseñar las visualizaciones en Blade y configurar el despliegue seguro en producción.
- **Claude Code (Anthropic, modelo Claude Opus 5.5) en VS Code** se usó para:
  - la migración a la base extensa: `app/Support/QuipuCompatLayer.php`, `database/quipu/compat_views.sql` y el cambio de conexión en `config/database.php`, incluida su validación fila a fila contra la base anterior;
  - el modal de Auditoría SQL y el rediseño de la cabecera y las estadísticas en `resources/views/explorer.blade.php`;
  - la revisión de este repositorio frente a las bases (Secciones 8 y 9) antes de publicarlo.
- Todas las reglas de puntuación, supuestos (`NULL != 0`, umbral mínimo de cuerdas evaluables) y resultados estadísticos son transparentes, deterministas y auditables en `app/Services/HuanucoAnalysisService.php`.
