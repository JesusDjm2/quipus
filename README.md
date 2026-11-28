# Explorador y Analizador del Corpus Quipu — Hackatón Global del Quipu 2026

Aplicación web desarrollada en **Laravel 12** para explorar el corpus de 600 quipus, visualizar la ficha de referencia de **Huánuco (`QU10001` / `QU1001`)** con sus 7 grupos espaciados y subsidiarias, y responder de forma reproducible las **tres preguntas guía** del reto.

## Arquitectura y Módulos
- **Conexión dedicada de solo lectura (`quipu`)** en `config/database.php` apuntando a `storage/app/quipu/quipus_hackathon.sqlite`.
- **`App\Services\QuipuCsvService`**: lectura de `huanuco-QU10001.csv`, `huanuco-QU10001-group_spacing.csv` y `khipu-abbreviations.csv`.
- **`App\Services\QuipuCorpusService`**: estadísticas del corpus, listado filtrado, detalle desde `reto_color_valor_posicion` y consola SQL de solo lectura (`SELECT` / `WITH` / `PRAGMA`).
- **`App\Services\HuanucoAnalysisService`**:
  - **Nivel 1 (Reconocimiento)**: evalúa cada quipu sobre **Valor** (bipartición contigua cercana a 50/50), **Posición/Grupos** (`grupo_ordinal` y cortes alineados a fronteras de grupo), **Color Ascher** (contraste de paletas entre bloques y series consecutivas) y **Completitud** (penalizando valores `NULL` sin imputarlos como `0`).
  - **Nivel 2 (Ranking Top 5)**: ordena los candidatos y genera una comparativa explícita entre el **puesto #5 y #6** indicando el factor decisivo.
  - **Nivel 3 (Validación contra el azar)**: ejecuta pruebas de permutación ($N = 100, 200, 500$ mezclas) manteniendo juntas las propiedades `(valor, color)` de cada cuerda y calcula el *p-value* empírico.

## Requisitos y Reproducción
- PHP 8.2+ con extensión `pdo_sqlite` habilitada
- Composer

1. Coloca `quipus_hackathon.sqlite` y los CSV oficiales en `storage/app/quipu/`.
2. Instala dependencias y genera la clave si clonas el repo:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
3. Inicia el servidor:
   - Con **XAMPP**: abre `http://localhost/quipu-explorer/public/`
   - O con **Artisan**: `php artisan serve` y abre `http://127.0.0.1:8000`

## Transparencia y Uso de Inteligencia Artificial (Sección 9)
- Se utilizaron herramientas de asistencia con IA para acelerar la migración de la interfaz a Laravel 12 (controladores, servicios, vistas Blade) y estructurar el servicio de evaluación y pruebas de permutación.
- Todas las reglas de puntuación, supuestos (como `NULL != 0` y exclusión de quipus con menos de 6 cuerdas con valor) y resultados son auditables directamente en `app/Services/HuanucoAnalysisService.php` y en la pestaña **Reto Huánuco (Niveles 1, 2 y 3)**.

## Nota sobre el Dataset (Sección 8)
Por disposición de las bases de la Hackatón Global del Quipu 2026, el archivo `.sqlite` del corpus está excluido del repositorio mediante `.gitignore`.
