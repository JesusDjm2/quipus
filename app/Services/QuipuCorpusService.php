<?php

namespace App\Services;

use App\Models\CatalogoColor;
use App\Models\ConsultaEjemplo;
use App\Models\Quipu;
use App\Support\QuipuCompatLayer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Servicio de consulta de solo lectura sobre la base SQLite del corpus Quipu.
 */
class QuipuCorpusService
{
    public function __construct(
        private readonly QuipuCsvService $csvService
    ) {}

    public function getSummary(): array
    {
        return Cache::remember(QuipuCompatLayer::cacheKey('quipu:corpus:summary:v2'), 3600, function (): array {
            $stats = DB::connection('quipu')->selectOne("
                SELECT
                    (SELECT COUNT(*) FROM quipus) AS total_quipus,
                    (SELECT COUNT(*) FROM cuerdas) AS total_cuerdas,
                    (SELECT COUNT(*) FROM cuerdas WHERE valor IS NOT NULL) AS cuerdas_con_valor,
                    (SELECT COUNT(*) FROM cuerdas WHERE color IS NOT NULL AND color != '') AS cuerdas_con_color,
                    (SELECT COUNT(*) FROM catalogo_colores) AS total_colores
            ");

            $colors = CatalogoColor::query()
                ->select(['codigo', 'descripcion', 'r', 'g', 'b'])
                ->get();

            $queries = ConsultaEjemplo::query()
                ->select(['titulo', 'consulta_sql'])
                ->get();

            return [
                'stats' => $stats,
                'colors' => $colors,
                'queries' => $queries,
                'huanuco' => $this->csvService->getHuanucoCords(),
                'huanucoSpacing' => $this->csvService->getHuanucoSpacing(),
                'glossary' => $this->csvService->getGlossary(),
            ];
        });
    }

    public function listQuipus(string $search = '', int $minCords = 0): array
    {
        $rows = Cache::remember(QuipuCompatLayer::cacheKey('quipu:corpus:list:v1'), 3600, static function (): array {
            return DB::connection('quipu')->select("
                SELECT
                    q.codigo_qu, q.codigos_kh, q.alias, q.museo, q.procedencia,
                    q.cuerdas_colgantes,
                    COUNT(c.cuerda_uid) AS cuerdas_registradas,
                    SUM(CASE WHEN c.valor IS NOT NULL THEN 1 ELSE 0 END) AS con_valor,
                    SUM(CASE WHEN c.color IS NOT NULL AND c.color != '' THEN 1 ELSE 0 END) AS con_color,
                    SUM(COALESCE(c.valor, 0)) AS suma_valores_disponibles
                FROM quipus q
                LEFT JOIN cuerdas c ON c.codigo_qu = q.codigo_qu
                GROUP BY q.codigo_qu
                ORDER BY q.ordinal ASC
            ");
        });

        $toLower = static fn (string $v): string => function_exists('mb_strtolower') ? mb_strtolower($v) : strtolower($v);
        $q = $toLower(trim($search));
        $filtered = array_values(array_filter($rows, static function ($r) use ($q, $minCords, $toLower) {
            if ((int) $r->cuerdas_colgantes < $minCords) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            $haystack = $toLower(implode(' ', [
                $r->codigo_qu ?? '',
                $r->codigos_kh ?? '',
                $r->alias ?? '',
                $r->museo ?? '',
                $r->procedencia ?? '',
            ]));

            return str_contains($haystack, $q);
        }));

        return [
            'total' => count($filtered),
            'items' => $filtered,
        ];
    }

    public function getQuipuDetail(string $codigoQu): ?array
    {
        $quipu = Quipu::query()->find($codigoQu);
        if (!$quipu) {
            return null;
        }

        $cords = DB::connection('quipu')->select("
            SELECT codigo_qu, codigo_kh, cuerda_uid, posicion, posicion_cm,
                   color, valor, estado_color, estado_valor, n_nudos,
                   grupo_uid, grupo_ordinal, longitud_cm, conexion_estado
            FROM reto_color_valor_posicion
            WHERE codigo_qu = ?
            ORDER BY codigo_kh ASC, COALESCE(posicion, 999999) ASC, cuerda_uid ASC
        ", [$codigoQu]);

        return [
            'quipu' => $quipu,
            'cords' => $cords,
        ];
    }

    public function runExampleQuery(string $title): ?array
    {
        $row = ConsultaEjemplo::query()->find($title);
        if (!$row) {
            return null;
        }

        $results = DB::connection('quipu')->select($row->consulta_sql);

        return [
            'titulo' => $row->titulo,
            'sql' => $row->consulta_sql,
            'results' => array_slice($results, 0, 100),
        ];
    }

    public function runReadOnlySql(string $sql): array
    {
        $clean = trim($sql);
        if (!preg_match('/^(select|with|pragma)\b/i', $clean)) {
            throw new InvalidArgumentException('Solo se permiten consultas de lectura (SELECT / WITH / PRAGMA).');
        }

        // Restringir PRAGMA a introspección de esquema segura
        if (preg_match('/^pragma\b/i', $clean) && !preg_match('/^pragma\s+(table_info|table_list|index_list|database_list)\b/i', $clean)) {
            throw new InvalidArgumentException('Solo se permiten PRAGMA de lectura de esquema (table_info, table_list, index_list, database_list).');
        }

        // Evitar múltiples sentencias encadenadas que puedan ocultar escrituras
        $withoutTrailingSemicolon = rtrim($clean, "; \t\n\r\0\x0B");
        if (str_contains($withoutTrailingSemicolon, ';')) {
            throw new InvalidArgumentException('Solo se permite una consulta por ejecución.');
        }

        if (preg_match('/\b(attach|detach|insert|update|delete|drop|alter|create|replace|vacuum|reindex)\b/i', $withoutTrailingSemicolon)) {
            throw new InvalidArgumentException('La consulta contiene palabras clave no permitidas en modo de solo lectura.');
        }

        $rows = DB::connection('quipu')->select($clean);

        return [
            'total' => count($rows),
            'results' => array_slice($rows, 0, 500),
        ];
    }
}
