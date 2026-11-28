<?php

namespace App\Services;

/**
 * Servicio para leer y estructurar los CSV de referencia del corpus Quipu.
 */
class QuipuCsvService
{
    public function getHuanucoCords(): array
    {
        return $this->parseAssocCsv(
            storage_path('app/quipu/huanuco-QU10001.csv'),
            ['valor']
        );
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
