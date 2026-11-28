<?php

namespace App\Support;

use PDO;

/**
 * Traduce el esquema extenso del concurso (quipus_large.sqlite: `quipu`, `cord`,
 * `okr_*`, ...) al esquema en español que usa la aplicación (`quipus`, `cuerdas`,
 * `catalogo_colores`, `consultas_ejemplo`, vista `reto_color_valor_posicion`).
 *
 * Todo se crea en el esquema `temp` de la conexión: el archivo .sqlite oficial
 * no se modifica. Ver database/quipu/compat_views.sql para las reglas de mapeo.
 */
class QuipuCompatLayer
{
    public const CONNECTION = 'quipu';

    /**
     * Instala las vistas si la base abierta usa el esquema extenso.
     * Devuelve false (sin hacer nada) con la base antigua quipus_hackathon.sqlite.
     */
    public static function install(PDO $pdo): bool
    {
        if (!self::hasObject($pdo, 'cord') || self::hasObject($pdo, 'cuerdas')) {
            return false;
        }

        $pdo->exec(file_get_contents(database_path('quipu/compat_views.sql')));

        return true;
    }

    private static function hasObject(PDO $pdo, string $name): bool
    {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM main.sqlite_master WHERE type IN ('table', 'view') AND name = ?"
        );
        $stmt->execute([$name]);

        return (bool) $stmt->fetchColumn();
    }
}
