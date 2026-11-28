-- Capa de compatibilidad para quipus_large.sqlite (esquema OKR en inglés).
--
-- La base extensa del concurso expone tablas `quipu`, `cord`, `accepted_knot`,
-- `accepted_color`, `source_record` y las tablas crudas `okr_*` / `as1_as9_*`.
-- La aplicación fue escrita contra el esquema en español de quipus_hackathon.sqlite
-- (`quipus`, `cuerdas`, `catalogo_colores`, vista `reto_color_valor_posicion`).
--
-- Estas vistas son TEMPORALES: se crean en el esquema `temp` de cada conexión,
-- así que el archivo .sqlite oficial nunca se modifica.
-- Se instalan desde App\Support\QuipuCompatLayer solo si la base abierta
-- tiene el esquema extenso (tabla `cord`) y no el antiguo (tabla `cuerdas`).
--
-- Reglas de traducción (verificadas fila a fila contra quipus_hackathon.sqlite
-- en el nivel 1, que es el único que contenía la base antigua):
--   valor          = cord.total_value (suma de knot_value_type de la fuente; NULL ≠ 0)
--   estado_valor   available → suma_de_valores_registrados
--                  no_knots → sin_nudos_registrados
--                  invalid_contribution → valor_de_nudo_cero_o_no_valido
--                  omitted_knots → nudos_fuera_de_tabla_aceptada
--   estado_color   complete + 1 intervalo → un_codigo; complete + >1 → varios_codigos
--                  partial → sin_codigo_completo; absent → sin_registro_color
--   posicion       = CORD_ORDINAL; posicion_cm = ATTACH_POS; longitud_cm = CORD_LENGTH
--   grupo_ordinal  = ORDINAL del cord_cluster; grupo_inicio_cm = START_POSITION
--   nivel          = okr_level (1 colgante, 2+ subsidiarias, negativos = cuerdas superiores)

-- Las tablas TEMP se guardan en memoria: en hosting compartido el directorio
-- temporal de SQLite puede no ser escribible ("unable to open database file").
PRAGMA temp_store = MEMORY;

DROP VIEW IF EXISTS temp.reto_color_valor_posicion;
DROP VIEW IF EXISTS temp.cuerdas;
DROP VIEW IF EXISTS temp.fuentes_quipu;
DROP VIEW IF EXISTS temp.quipus;
DROP VIEW IF EXISTS temp.catalogo_colores;
DROP TABLE IF EXISTS temp.consultas_ejemplo;

CREATE TEMP VIEW fuentes_quipu AS
SELECT
    sr.source || ':khipu:' || sr.okr_quipu_id AS fuente_uid,
    sr.source                                AS fuente,
    sr.okr_id                                AS codigo_kh,
    sr.okr_quipu_id                          AS khipu_id_fuente,
    sr.quipu_id                              AS codigo_qu,
    sr.record_index                          AS record_index
FROM main.source_record sr;

-- Todas las cuerdas (todos los niveles). La base antigua solo tenía nivel 1.
-- Rendimiento: las tablas crudas okr_* no tienen índice por CORD_ID/CLUSTER_ID y el
-- archivo oficial no se toca, así que se hace una copia indexada de las columnas
-- necesarias en tablas TEMP (≈0.3 s por conexión) en lugar de unir sobre las crudas.
DROP TABLE IF EXISTS temp._cuerda_cruda;
DROP TABLE IF EXISTS temp._grupo_crudo;
DROP TABLE IF EXISTS temp._cuerda_conteos;

CREATE TEMP TABLE _cuerda_cruda AS
SELECT 'okr' AS fuente, CORD_ID, KHIPU_ID, PENDANT_FROM, CORD_ORDINAL, ATTACH_POS,
       NULLIF(CORD_LENGTH, '') AS CORD_LENGTH, INVESTIGATOR_CORD_NUM
FROM main.okr_cord
UNION ALL
SELECT 'as1_as9', CORD_ID, KHIPU_ID, PENDANT_FROM, CORD_ORDINAL, ATTACH_POS,
       NULLIF(CORD_LENGTH, ''), INVESTIGATOR_CORD_NUM
FROM main.as1_as9_cord;
CREATE UNIQUE INDEX temp._cuerda_cruda_pk ON _cuerda_cruda (fuente, CORD_ID);

DROP TABLE IF EXISTS temp._cuerda_primaria;
CREATE TEMP TABLE _cuerda_primaria AS
SELECT 'okr' AS fuente, PCORD_ID, KHIPU_ID FROM main.okr_primary_cord
UNION ALL
SELECT 'as1_as9', PCORD_ID, KHIPU_ID FROM main.as1_as9_primary_cord;
CREATE INDEX temp._cuerda_primaria_ix ON _cuerda_primaria (fuente, PCORD_ID, KHIPU_ID);

CREATE TEMP TABLE _grupo_crudo AS
SELECT 'okr' AS fuente, CLUSTER_ID, ORDINAL, START_POSITION FROM main.okr_cord_cluster
UNION ALL
SELECT 'as1_as9', CLUSTER_ID, ORDINAL, START_POSITION FROM main.as1_as9_cord_cluster;
CREATE INDEX temp._grupo_crudo_pk ON _grupo_crudo (fuente, CLUSTER_ID);

DROP TABLE IF EXISTS temp._registro_fuente;
CREATE TEMP TABLE _registro_fuente AS
SELECT source, quipu_id, record_index, okr_quipu_id, okr_id FROM main.source_record;
CREATE UNIQUE INDEX temp._registro_fuente_pk ON _registro_fuente (source, quipu_id, record_index);

CREATE TEMP TABLE _cuerda_conteos AS
SELECT c.cord_id,
       substr(c.cord_id, 1, instr(c.cord_id, ':') - 1)                    AS fuente,
       CAST(substr(c.cord_id, instr(c.cord_id, ':cord:') + 6) AS INTEGER) AS cord_num,
       (SELECT COUNT(*) FROM main.accepted_knot k WHERE k.cord_id = c.cord_id)                    AS n_nudos,
       (SELECT COUNT(*) FROM main.accepted_color a WHERE a.cord_id = c.cord_id)                   AS n_color,
       (SELECT COUNT(DISTINCT a.expression) FROM main.accepted_color a WHERE a.cord_id = c.cord_id) AS n_codigos
FROM main.cord c;
CREATE UNIQUE INDEX temp._cuerda_conteos_pk ON _cuerda_conteos (cord_id);

CREATE TEMP VIEW cuerdas AS
SELECT
    b.cord_id                                        AS cuerda_uid,
    b.quipu_id                                       AS codigo_qu,
    x.fuente || ':khipu:' || sr.okr_quipu_id         AS fuente_uid,
    x.cord_num                                       AS cord_id_fuente,
    r.CORD_ORDINAL                                   AS posicion,
    r.INVESTIGATOR_CORD_NUM                          AS numero_investigador,
    r.ATTACH_POS                                     AS posicion_cm,
    r.CORD_LENGTH                                    AS longitud_cm,
    b.okr_level                                      AS nivel,
    b.parent_cord_id                                 AS cuerda_padre_uid,
    CASE WHEN NULLIF(b.okr_group_id, 0) IS NOT NULL
         THEN x.fuente || ':cord_group:' || b.okr_group_id END AS grupo_uid,
    cl.ORDINAL                                       AS grupo_ordinal,
    cl.START_POSITION                                AS grupo_inicio_cm,
    b.group_spacing_cm                               AS grupo_espaciado_cm,
    b.color_pattern                                  AS color,
    CASE b.color_status
        WHEN 'complete' THEN CASE WHEN x.n_codigos > 1 THEN 'varios_codigos' ELSE 'un_codigo' END
        WHEN 'partial'  THEN 'sin_codigo_completo'
        WHEN 'absent'   THEN 'sin_registro_color'
    END                                              AS estado_color,
    b.total_value                                    AS valor,
    CASE b.value_status
        WHEN 'available'            THEN 'suma_de_valores_registrados'
        WHEN 'no_knots'             THEN 'sin_nudos_registrados'
        WHEN 'invalid_contribution' THEN 'valor_de_nudo_cero_o_no_valido'
        WHEN 'omitted_knots'        THEN 'nudos_fuera_de_tabla_aceptada'
    END                                              AS estado_valor,
    x.n_nudos                                        AS n_nudos,
    x.n_color                                        AS n_registros_color,
    -- Regla verificada contra la base antigua (37 526/37 526 coincidencias en nivel 1).
    CASE
        WHEN b.okr_level < 0  THEN 'superior'
        WHEN b.okr_level >= 2 THEN CASE WHEN b.parent_cord_id IS NOT NULL THEN 'subsidiaria' ELSE 'unresolved' END
        WHEN r.PENDANT_FROM IS NULL OR r.PENDANT_FROM = 0 THEN 'primary_inferred_zero_sentinel'
        WHEN EXISTS (SELECT 1 FROM temp._cuerda_primaria p
                     WHERE p.fuente = x.fuente AND p.PCORD_ID = r.PENDANT_FROM AND p.KHIPU_ID = r.KHIPU_ID)
             THEN 'primary'
        WHEN r.PENDANT_FROM = r.KHIPU_ID
             AND NOT EXISTS (SELECT 1 FROM temp._cuerda_primaria p
                             WHERE p.fuente = x.fuente AND p.PCORD_ID = r.PENDANT_FROM)
             THEN 'primary'
        ELSE 'unresolved'
    END                                              AS conexion_estado,
    b.okr_classification                             AS clasificacion,
    (SELECT group_concat(value, '+') FROM json_each(q.okr_ids)) AS grupo_particion,
    sr.okr_id                                        AS codigo_kh,
    x.fuente                                         AS fuente,
    b.record_index                                   AS record_index
FROM main.cord b
JOIN temp._cuerda_conteos x  ON x.cord_id = b.cord_id
JOIN main.quipu q            ON q.quipu_id = b.quipu_id
LEFT JOIN temp._registro_fuente sr
       ON sr.source = x.fuente AND sr.quipu_id = b.quipu_id AND sr.record_index = b.record_index
LEFT JOIN temp._cuerda_cruda r ON r.fuente = x.fuente AND r.CORD_ID = x.cord_num
LEFT JOIN temp._grupo_crudo cl ON cl.fuente = x.fuente AND cl.CLUSTER_ID = b.okr_group_id;

CREATE TEMP VIEW quipus AS
SELECT
    q.quipu_id                                              AS codigo_qu,
    CAST(substr(q.quipu_id, 3) AS INTEGER)                  AS ordinal,
    (SELECT group_concat(value, ' y ') FROM json_each(q.okr_ids)) AS codigos_kh,
    q.alias                                                 AS alias,
    q.museum                                                AS museo,
    q.provenance                                            AS procedencia,
    q.image_url                                             AS imagen_url,
    CASE
        WHEN COALESCE(n.colgantes, 0) + COALESCE(n.subsidiarias, 0) + COALESCE(n.superiores, 0) > 0
             THEN 'Ficha y cuerdas disponibles'
        WHEN (SELECT COUNT(*) FROM main.quipu q2 WHERE q2.okr_ids = q.okr_ids) > 1
             THEN 'Segmento sin cuerdas individualizadas en SQLite'
        WHEN EXISTS (SELECT 1 FROM main.source_record s WHERE s.quipu_id = q.quipu_id)
             THEN 'Ficha sin filas de cuerdas'
        ELSE 'Catálogo sin ficha SQLite'
    END                                                     AS disponibilidad_origen,
    COALESCE(n.colgantes, 0)                                AS cuerdas_colgantes,
    COALESCE(n.subsidiarias, 0)                             AS cuerdas_subsidiarias,
    COALESCE(n.superiores, 0)                               AS cuerdas_superiores
FROM main.quipu q
LEFT JOIN (
    SELECT quipu_id,
           SUM(okr_level = 1)  AS colgantes,
           SUM(okr_level >= 2) AS subsidiarias,
           SUM(okr_level < 0)  AS superiores
    FROM main.cord GROUP BY quipu_id
) n ON n.quipu_id = q.quipu_id;

-- Vista del reto: igual que en la base antigua, solo cuerdas colgantes (nivel 1),
-- para que las puntuaciones de los Niveles 1–3 sean comparables.
CREATE TEMP VIEW reto_color_valor_posicion AS
SELECT c.codigo_qu, c.codigo_kh, q.alias, c.cuerda_uid, c.posicion, c.posicion_cm,
       c.color, c.valor, c.estado_color, c.estado_valor, c.n_nudos,
       c.n_registros_color, c.numero_investigador, c.grupo_uid, c.grupo_ordinal, c.grupo_inicio_cm,
       c.longitud_cm, c.conexion_estado, c.grupo_particion, c.fuente, c.cord_id_fuente, c.nivel
FROM cuerdas c
JOIN quipus q ON q.codigo_qu = c.codigo_qu
WHERE c.nivel = 1;

CREATE TEMP VIEW catalogo_colores AS
SELECT AS_COLOR_CD AS codigo, COLOR_DESCR AS descripcion, R_DEC AS r, G_DEC AS g, B_DEC AS b
FROM main.okr_ascher_color_dc;

CREATE TEMP TABLE consultas_ejemplo (titulo TEXT PRIMARY KEY, consulta_sql TEXT NOT NULL);
INSERT INTO temp.consultas_ejemplo (titulo, consulta_sql) VALUES
('Ver cuerdas en orden',
 'SELECT codigo_qu,codigo_kh,posicion,color,valor,estado_valor FROM reto_color_valor_posicion ORDER BY codigo_qu,codigo_kh,posicion,cuerda_uid LIMIT 30;'),
('Frecuencias de patrones de color',
 'SELECT color,COUNT(*) cuerdas FROM cuerdas WHERE estado_color IN (''un_codigo'',''varios_codigos'') GROUP BY color ORDER BY cuerdas DESC;'),
('Valores registrados por color',
 'SELECT color,COUNT(*) cuerdas,AVG(valor) promedio FROM cuerdas WHERE estado_valor=''suma_de_valores_registrados'' AND estado_color=''un_codigo'' GROUP BY color ORDER BY cuerdas DESC;'),
('Unidades sin colgantes exportables',
 'SELECT codigo_qu,codigos_kh,procedencia FROM quipus WHERE cuerdas_colgantes=0 ORDER BY ordinal;'),
('Ejemplo AS011 del bootcamp',
 'SELECT codigo_kh,posicion,color,valor FROM reto_color_valor_posicion WHERE codigo_kh=''KH0012'' AND posicion=1;'),
('Cuerdas por nivel (base extensa)',
 'SELECT nivel, COUNT(*) cuerdas, SUM(valor IS NOT NULL) con_valor FROM cuerdas GROUP BY nivel ORDER BY nivel;'),
('Colgantes con sus subsidiarias (base extensa)',
 'SELECT p.codigo_qu, p.posicion, p.color, p.valor AS valor_colgante, COUNT(s.cuerda_uid) n_subsidiarias, SUM(s.valor) suma_subsidiarias FROM cuerdas p JOIN cuerdas s ON s.cuerda_padre_uid = p.cuerda_uid WHERE p.nivel = 1 GROUP BY p.cuerda_uid ORDER BY n_subsidiarias DESC LIMIT 30;');
