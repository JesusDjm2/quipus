<?php

namespace App\Services;

/**
 * Servicio para leer y estructurar los CSV de referencia del corpus Quipu.
 */
class QuipuCsvService
{
    public function getHuanucoCords(): array
    {
        $rows = $this->parseAssocCsv(
            storage_path('app/quipu/huanuco-QU10001.csv'),
            ['valor']
        );

        $visita1549 = $this->getVisita1549Map();

        return array_map(static function (array $row) use ($visita1549): array {
            $key = (string) ($row['cuerda'] ?? '');
            $info = $visita1549[$key] ?? null;

            $row['servicio_1549'] = $info['servicio'] ?? 'Subsidiaria registrada en el modelo moderno';
            $row['destino_1549'] = $info['destino'] ?? 'Subordinada';
            $row['ambito_1549'] = $info['ambito'] ?? 'subsidiaria';

            return $row;
        }, $rows);
    }

    /**
     * Correspondencia oficial de las 26 cuerdas de la Visita de 1549 a los Chupaychos
     * (Murra, 1982 / World History Commons).
     */
    private function getVisita1549Map(): array
    {
        return [
            '1' => ['servicio' => 'Construcción de muros a tiempo completo en el Cuzco', 'destino' => 'Cuzco', 'ambito' => 'cuzco'],
            '2' => ['servicio' => 'Cultivo de campos en el Cuzco para sustento', 'destino' => 'Cuzco', 'ambito' => 'cuzco'],
            '3' => ['servicio' => 'Servidores personales de Huayna Cápac', 'destino' => 'Cuzco / Élite Inca', 'ambito' => 'cuzco'],
            '3.1' => ['servicio' => 'Subsidiaria asociada al servicio de Huayna Cápac (fuera de subtotal)', 'destino' => 'Subordinada', 'ambito' => 'subsidiaria'],
            '4' => ['servicio' => 'Custodia de la panaca / cuerpo de Túpac Inca Yupanqui', 'destino' => 'Cuzco / Élite Inca', 'ambito' => 'cuzco'],
            '4.1' => ['servicio' => 'Subsidiaria asociada a custodia de Túpac Inca Yupanqui (fuera de subtotal)', 'destino' => 'Subordinada', 'ambito' => 'subsidiaria'],
            '5' => ['servicio' => 'Asistentes para custodiar las armas del Inca', 'destino' => 'Cuzco / Élite Inca', 'ambito' => 'cuzco'],
            '6' => ['servicio' => 'Custodia militar de la región de Chachapoyas', 'destino' => 'Frontera Chachapoyas', 'ambito' => 'frontera'],
            '7' => ['servicio' => 'Custodia militar en Quito', 'destino' => 'Frontera Quito', 'ambito' => 'frontera'],
            '8' => ['servicio' => 'Custodia del cuerpo de Huayna Cápac tras su muerte', 'destino' => 'Cuzco / Élite Inca', 'ambito' => 'cuzco'],
            '9' => ['servicio' => 'Elaboración de adornos de plumas', 'destino' => 'Tributo artesanal', 'ambito' => 'local'],
            '10' => ['servicio' => 'Recolección de miel', 'destino' => 'Tributo productivo', 'ambito' => 'local'],
            '11' => ['servicio' => 'Tejido de telas finas (cumbi)', 'destino' => 'Tributo textil', 'ambito' => 'local'],
            '12' => ['servicio' => 'Preparación de tintes y colorantes', 'destino' => 'Tributo artesanal', 'ambito' => 'local'],
            '13' => ['servicio' => 'Cuidado de ganado (camélidos)', 'destino' => 'Pastoreo regional', 'ambito' => 'local'],
            '14' => ['servicio' => 'Vigilancia de cultivos de maíz (mayor parte al Cuzco, resto a depósitos)', 'destino' => 'Cuzco / Huánuco Pampa', 'ambito' => 'huanuco'],
            '15' => ['servicio' => 'Cultivo de ajíes llevados al Cuzco', 'destino' => 'Cuzco', 'ambito' => 'cuzco'],
            '16' => ['servicio' => 'Producción de sal (60, a veces 45 indígenas)', 'destino' => 'Producción local', 'ambito' => 'local'],
            '17' => ['servicio' => 'Cultivo de coca para el Cuzco y depósitos de Huánuco Pampa', 'destino' => 'Cuzco / Huánuco Pampa', 'ambito' => 'huanuco'],
            '18' => ['servicio' => 'Acompañantes del Inca en la caza de ciervos', 'destino' => 'Servicio al Inca', 'ambito' => 'cuzco'],
            '19' => ['servicio' => 'Fabricación de suelas para el Cuzco y los depósitos', 'destino' => 'Cuzco / Huánuco Pampa', 'ambito' => 'huanuco'],
            '20' => ['servicio' => 'Carpinteros de platos y cuencos llevados al Cuzco', 'destino' => 'Cuzco', 'ambito' => 'cuzco'],
            '21' => ['servicio' => 'Alfareros de vasijas llevadas a Huánuco Pampa', 'destino' => 'Huánuco Pampa', 'ambito' => 'huanuco'],
            '22' => ['servicio' => 'Custodia del tampu (puesto de paso) en Huánuco', 'destino' => 'Huánuco Pampa / Tampu', 'ambito' => 'huanuco'],
            '23' => ['servicio' => 'Transporte de cargas entre tampu, Pumpu y Sutun Cancha', 'destino' => 'Red vial / Tampu', 'ambito' => 'huanuco'],
            '24' => ['servicio' => 'Custodia de las mujeres del Inca', 'destino' => 'Servicio al Inca', 'ambito' => 'cuzco'],
            '25' => ['servicio' => 'Guerreros y cargadores de hamacas del Inca hasta Quito', 'destino' => 'Cuzco / Quito', 'ambito' => 'frontera'],
            '26' => ['servicio' => 'Labores agrícolas y tareas locales sin salir de su territorio', 'destino' => 'Territorio Chupaychu', 'ambito' => 'local'],
        ];
    }

    public function getHuanucoSpacing(): array
    {
        return $this->parseAssocCsv(
            storage_path('app/quipu/huanuco-QU10001-group_spacing.csv'),
            ['model_group', 'first_order', 'last_order', 'group_spacing_cm']
        );
    }

    public function getGlossary(): array
    {
        $path = storage_path('app/quipu/khipu-abbreviations.csv');
        if (!is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return [];
        }

        $categories = [];
        $currentIndex = null;

        for ($i = 4; $i < count($lines); $i++) {
            $cols = str_getcsv($lines[$i]);
            $cols = array_map(static fn ($v) => trim((string) $v), $cols);

            if (count(array_filter($cols, static fn ($v) => $v !== '')) === 0) {
                continue;
            }

            $c0 = $cols[0] ?? '';
            $c1 = $cols[1] ?? '';
            $c2 = $cols[2] ?? '';
            $c3 = $cols[3] ?? '';
            $c4 = $cols[4] ?? '';
            $c5 = $cols[5] ?? '';
            $c6 = $cols[6] ?? '';
            $c7 = $cols[7] ?? '';

            if ($c0 !== '' && $c1 === '' && $c3 !== '' && $c4 === '') {
                $categories[] = [
                    'en_title' => $c0,
                    'es_title' => $c3,
                    'items' => [],
                ];
                $currentIndex = count($categories) - 1;
                continue;
            }

            if ($currentIndex !== null && $c0 !== '') {
                $esCode = $c3 !== '' ? $c3 : ($c4 !== '' ? $c4 : $c0);
                $esName = $c3 !== '' ? $c4 : $c5;
                $esDesc = $c3 !== '' ? $c5 : ($c6 !== '' ? $c6 : $c7);

                $categories[$currentIndex]['items'][] = [
                    'code' => $c0,
                    'en' => $c1,
                    'en_desc' => $c2,
                    'es_code' => $esCode,
                    'es' => $esName,
                    'es_desc' => $esDesc,
                ];
            }
        }

        return $categories;
    }

    /**
     * Lee un CSV con cabecera y convierte las columnas numéricas indicadas.
     */
    private function parseAssocCsv(string $path, array $numericColumns = []): array
    {
        if (!is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false || count($lines) < 2) {
            return [];
        }

        $headers = array_map(static fn ($h) => trim((string) $h), str_getcsv(array_shift($lines)));
        $numericSet = array_flip($numericColumns);
        $rows = [];

        foreach ($lines as $line) {
            $cols = str_getcsv($line);
            $row = [];
            foreach ($headers as $idx => $header) {
                $val = isset($cols[$idx]) ? trim((string) $cols[$idx]) : '';
                if (isset($numericSet[$header])) {
                    $row[$header] = $val === '' ? null : (str_contains($val, '.') ? (float) $val : (int) $val);
                } else {
                    $row[$header] = $val;
                }
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
