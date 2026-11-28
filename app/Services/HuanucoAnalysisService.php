<?php

namespace App\Services;

use App\Support\QuipuCompatLayer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Motor de análisis para las 3 preguntas guía del reto:
 * - Nivel 1: Detección de patrones compatibles con el modelo de Huánuco (Valor, Posición/Grupos, Color).
 * - Nivel 2: Ranking Top 5 y comparativa explícita #5 vs #6.
 * - Nivel 3: Prueba de permutación determinista (azar vs regularidad) manteniendo juntas las propiedades de cada cuerda.
 */
class HuanucoAnalysisService
{
    private const MIN_CORDS_WITH_VALUE = 6;
    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Evalúa todo el corpus (con caché sobre la base inmutable) y filtra por umbral.
     */
    public function analyzeCorpus(int $minScore = 50): array
    {
        $base = Cache::remember(QuipuCompatLayer::cacheKey('quipu:huanuco:base_analysis:v2'), self::CACHE_TTL_SECONDS, function (): array {
            return $this->computeBaseAnalysis();
        });

        $candidates = $base['candidates'];
        $nonEvaluable = $base['non_evaluable'];

        $compatible = array_values(array_filter(
            $candidates,
            static fn (array $c) => $c['score'] >= $minScore
        ));

        $top10 = array_slice($candidates, 0, 10);

        return [
            'transparency' => [
                'total_quipus' => $base['total_quipus'],
                'evaluable_count' => count($candidates),
                'non_evaluable_count' => count($nonEvaluable),
                'compatible_count' => count($compatible),
                'min_score_threshold' => $minScore,
                'reasons' => $base['reasons'],
                'non_evaluable_sample' => array_slice($nonEvaluable, 0, 25),
                'non_evaluable' => $nonEvaluable,
            ],
            'top5' => array_slice($top10, 0, 5),
            'top10' => $top10,
            'comparison_5_vs_6' => $this->buildFifthVsSixthComparison($top10),
            'compatible' => $compatible,
        ];
    }

    /**
     * Evalúa un quipu individual para mostrar su desglose y corte Bloque A / Bloque B en el Corpus.
     */
    public function evaluateQuipu(string $codigoQu): ?array
    {
        $cords = DB::connection('quipu')->select('
            SELECT codigo_qu, codigo_kh, cuerda_uid, posicion, color, valor, estado_valor, grupo_ordinal
            FROM reto_color_valor_posicion
            WHERE codigo_qu = ?
            ORDER BY codigo_kh ASC, COALESCE(posicion, 999999) ASC, cuerda_uid ASC
        ', [$codigoQu]);

        if (count($cords) === 0) {
            return ['evaluable' => false, 'reason' => 'Sin cuerdas registradas'];
        }

        $valuedCords = array_filter($cords, static fn ($c) => $c->valor !== null);
        if (count($valuedCords) < self::MIN_CORDS_WITH_VALUE) {
            return [
                'evaluable' => false,
                'reason' => 'Menos de ' . self::MIN_CORDS_WITH_VALUE . ' cuerdas con valor numérico (NULL ≠ 0)',
            ];
        }

        $totalSum = array_sum(array_map(static fn ($c) => (int) $c->valor, $valuedCords));
        if ($totalSum <= 0) {
            return ['evaluable' => false, 'reason' => 'Suma de valores igual a 0'];
        }

        return [
            'evaluable' => true,
            ...$this->scoreCordSequence($cords),
        ];
    }

    /**
     * Ejecuta la prueba de permutación determinista sobre el Top 5 en lote.
     */
    public function runTop5Permutations(int $iterations = 200): array
    {
        return Cache::remember(QuipuCompatLayer::cacheKey("quipu:huanuco:top5_perm:{$iterations}:v2"), self::CACHE_TTL_SECONDS, function () use ($iterations): array {
            $overview = $this->analyzeCorpus(0);
            $results = [];

            foreach ($overview['top5'] as $rank => $candidate) {
                $perm = $this->runPermutationTest($candidate['codigo_qu'], $iterations);
                if ($perm) {
                    $results[] = [
                        'rank' => $rank + 1,
                        'codigo_qu' => $candidate['codigo_qu'],
                        'codigos_kh' => $candidate['codigos_kh'],
                        'real_score' => $perm['real_score'],
                        'shuffled_mean' => $perm['shuffled_mean'],
                        'p_value' => $perm['p_value'],
                        'is_significant' => $perm['is_significant'],
                        'seed' => $perm['seed'],
                    ];
                }
            }

            return $results;
        });
    }

    private function computeBaseAnalysis(): array
    {
        $quipus = DB::connection('quipu')->select('
            SELECT codigo_qu, codigos_kh, alias, museo, procedencia, cuerdas_colgantes
            FROM quipus
            ORDER BY ordinal ASC
        ');

        $allCords = DB::connection('quipu')->select('
            SELECT codigo_qu, codigo_kh, cuerda_uid, posicion, color, valor, estado_valor, grupo_ordinal
            FROM reto_color_valor_posicion
            ORDER BY codigo_qu ASC, codigo_kh ASC, COALESCE(posicion, 999999) ASC, cuerda_uid ASC
        ');

        $cordsByQuipu = [];
        foreach ($allCords as $cord) {
            $cordsByQuipu[$cord->codigo_qu][] = $cord;
        }

        $candidates = [];
        $nonEvaluable = [];
        $reasonsCount = [
            'sin_cuerdas' => 0,
            'pocos_valores' => 0,
            'suma_cero' => 0,
        ];

        foreach ($quipus as $q) {
            $cords = $cordsByQuipu[$q->codigo_qu] ?? [];
            $totalCords = count($cords);

            if ($totalCords === 0) {
                $reasonsCount['sin_cuerdas']++;
                $nonEvaluable[] = [
                    'codigo_qu' => $q->codigo_qu,
                    'codigos_kh' => $q->codigos_kh,
                    'reason' => 'Sin cuerdas registradas',
                ];
                continue;
            }

            $valuedCords = array_values(array_filter($cords, static fn ($c) => $c->valor !== null));
            if (count($valuedCords) < self::MIN_CORDS_WITH_VALUE) {
                $reasonsCount['pocos_valores']++;
                $nonEvaluable[] = [
                    'codigo_qu' => $q->codigo_qu,
                    'codigos_kh' => $q->codigos_kh,
                    'reason' => 'Menos de ' . self::MIN_CORDS_WITH_VALUE . ' cuerdas con valor numérico (NULL ≠ 0)',
                ];
                continue;
            }

            $totalSum = array_sum(array_map(static fn ($c) => (int) $c->valor, $valuedCords));
            if ($totalSum <= 0) {
                $reasonsCount['suma_cero']++;
                $nonEvaluable[] = [
                    'codigo_qu' => $q->codigo_qu,
                    'codigos_kh' => $q->codigos_kh,
                    'reason' => 'Suma de valores igual a 0',
                ];
                continue;
            }

            $eval = $this->scoreCordSequence($cords);
            $candidates[] = [
                'codigo_qu' => $q->codigo_qu,
                'codigos_kh' => $q->codigos_kh,
                'alias' => $q->alias,
                'procedencia' => $q->procedencia ?: ($q->museo ?: 'Sin procedencia'),
                'total_cords' => $totalCords,
                'valued_cords' => count($valuedCords),
                'null_cords' => $totalCords - count($valuedCords),
                'total_sum' => $totalSum,
                ...$eval,
            ];
        }

        usort($candidates, static function (array $a, array $b): int {
            if ($b['score'] !== $a['score']) {
                return $b['score'] <=> $a['score'];
            }
            return $b['completeness_score'] <=> $a['completeness_score'];
        });

        return [
            'total_quipus' => count($quipus),
            'reasons' => $reasonsCount,
            'candidates' => $candidates,
            'non_evaluable' => $nonEvaluable,
        ];
    }

    /**
     * Nivel 3: Ejecuta una prueba de permutación sobre un quipu específico.
     * Mezcla el orden de las cuerdas manteniendo juntas las propiedades (valor, color) de cada cuerda.
     */
    public function runPermutationTest(string $codigoQu, int $iterations = 200): ?array
    {
        $quipu = DB::connection('quipu')->selectOne(
            'SELECT codigo_qu, codigos_kh, alias, procedencia FROM quipus WHERE codigo_qu = ?',
            [$codigoQu]
        );
        if (!$quipu) {
            return null;
        }

        $cords = DB::connection('quipu')->select('
            SELECT codigo_qu, codigo_kh, cuerda_uid, posicion, color, valor, estado_valor, grupo_ordinal
            FROM reto_color_valor_posicion
            WHERE codigo_qu = ?
            ORDER BY codigo_kh ASC, COALESCE(posicion, 999999) ASC, cuerda_uid ASC
        ', [$codigoQu]);

        if (count($cords) < self::MIN_CORDS_WITH_VALUE) {
            return null;
        }

        $realEval = $this->scoreCordSequence($cords);
        $realScore = $realEval['score'];

        // En cada permutación se reordenan las propiedades (valor, color) de las cuerdas
        // manteniendo fija la estructura de grupos posicionales del quipu.
        $payloads = array_map(static fn ($c) => [
            'valor' => $c->valor,
            'color' => $c->color,
        ], $cords);

        $shuffledScores = [];
        $geCount = 0;
        $seed = abs(crc32($codigoQu . '|' . $iterations));
        $randomizer = new Randomizer(new Mt19937($seed));

        for ($i = 0; $i < $iterations; $i++) {
            $perm = $randomizer->shuffleArray($payloads);

            $syntheticCords = [];
            foreach ($cords as $idx => $orig) {
                $syntheticCords[] = (object) [
                    'valor' => $perm[$idx]['valor'],
                    'color' => $perm[$idx]['color'],
                    'grupo_ordinal' => $orig->grupo_ordinal,
                ];
            }

            $permEval = $this->scoreCordSequence($syntheticCords);
            $s = $permEval['score'];
            $shuffledScores[] = $s;
            if ($s >= $realScore) {
                $geCount++;
            }
        }

        sort($shuffledScores);
        $mean = round(array_sum($shuffledScores) / count($shuffledScores), 2);
        $pValue = round(($geCount + 1) / ($iterations + 1), 4);

        // Histograma en intervalos de 5 puntos (0-100)
        $bins = [];
        for ($start = 0; $start < 100; $start += 5) {
            $bins[] = [
                'label' => $start . '-' . ($start + 5),
                'min' => $start,
                'max' => $start + 5,
                'count' => 0,
            ];
        }
        foreach ($shuffledScores as $s) {
            $idx = min(19, max(0, (int) floor($s / 5)));
            $bins[$idx]['count']++;
        }

        return [
            'quipu' => $quipu,
            'iterations' => $iterations,
            'seed' => $seed,
            'real_score' => $realScore,
            'real_breakdown' => $realEval,
            'shuffled_mean' => $mean,
            'shuffled_min' => $shuffledScores[0],
            'shuffled_max' => $shuffledScores[count($shuffledScores) - 1],
            'ge_count' => $geCount,
            'p_value' => $pValue,
            'is_significant' => $pValue <= 0.05,
            'histogram' => $bins,
        ];
    }

    /**
     * Calcula el puntaje de compatibilidad (0-100) de una secuencia ordenada de cuerdas
     * respecto al modelo etnohistórico de Huánuco.
     */
    private function scoreCordSequence(array $cords): array
    {
        $n = count($cords);
        $prefixSum = [0];
        $valuedCount = 0;
        $colorCount = 0;

        foreach ($cords as $idx => $c) {
            $val = $c->valor !== null ? (int) $c->valor : 0;
            if ($c->valor !== null) {
                $valuedCount++;
            }
            if (!empty($c->color)) {
                $colorCount++;
            }
            $prefixSum[$idx + 1] = $prefixSum[$idx] + $val;
        }

        $totalSum = $prefixSum[$n];
        $bestSplit = 1;
        $bestDiff = INF;
        $bestOnGroupBoundary = false;

        for ($k = 1; $k < $n; $k++) {
            $sumA = $prefixSum[$k];
            $sumB = $totalSum - $sumA;
            if ($sumA <= 0 || $sumB <= 0) {
                continue;
            }
            $diff = abs(($sumA / $totalSum) - 0.5);
            $onBoundary = $this->isGroupBoundary($cords, $k);

            // Ligera preferencia por cortes que coinciden con frontera de grupo
            $effectiveDiff = $onBoundary ? max(0, $diff - 0.02) : $diff;
            if ($effectiveDiff < $bestDiff) {
                $bestDiff = $effectiveDiff;
                $bestSplit = $k;
                $bestOnGroupBoundary = $onBoundary;
            }
        }

        $sumA = $prefixSum[$bestSplit];
        $sumB = $totalSum - $sumA;
        $ratioA = $totalSum > 0 ? ($sumA / $totalSum) : 0.0;
        $rawDiff = abs($ratioA - 0.5);

        // 1. Balance entre dos bloques contiguos (máx 35 pts)
        $balanceScore = round(35 * max(0.0, 1.0 - min(1.0, $rawDiff / 0.25)), 1);

        // 2. Estructura de grupos y alineación del corte (máx 25 pts)
        $groupsAll = $this->countDistinctGroups($cords);
        $groupsA = $this->countDistinctGroups(array_slice($cords, 0, $bestSplit));
        $groupsB = $this->countDistinctGroups(array_slice($cords, $bestSplit));

        $structureScore = 0.0;
        if ($groupsAll >= 4) {
            $structureScore += 10.0;
        } elseif ($groupsAll >= 2) {
            $structureScore += 5.0;
        }
        if ($groupsA >= 2 && $groupsB >= 2) {
            $structureScore += 8.0;
        }
        if ($bestOnGroupBoundary) {
            $structureScore += 7.0;
        }

        // 3. Patrón cromático: series repetidas + contraste entre bloques (máx 20 pts)
        $colorStats = $this->evaluateColorPattern(
            array_slice($cords, 0, $bestSplit),
            array_slice($cords, $bestSplit),
            $colorCount,
            $n
        );
        $colorScore = $colorStats['score'];

        // 4. Completitud numérica sin imputar NULL como 0 (máx 20 pts)
        $completenessRatio = $n > 0 ? ($valuedCount / $n) : 0.0;
        $completenessScore = round(20 * $completenessRatio, 1);

        $totalScore = round($balanceScore + $structureScore + $colorScore + $completenessScore, 1);
        $nullsA = count(array_filter(array_slice($cords, 0, $bestSplit), static fn ($c) => $c->valor === null));
        $nullsB = count(array_filter(array_slice($cords, $bestSplit), static fn ($c) => $c->valor === null));

        return [
            'score' => $totalScore,
            'balance_score' => $balanceScore,
            'structure_score' => round($structureScore, 1),
            'color_score' => $colorScore,
            'completeness_score' => $completenessScore,
            'block_a_sum' => $sumA,
            'block_b_sum' => $sumB,
            'null_cords_a' => $nullsA,
            'null_cords_b' => $nullsB,
            'ratio_a' => round($ratioA * 100, 1),
            'split_index' => $bestSplit,
            'split_on_group_boundary' => $bestOnGroupBoundary,
            'groups_count' => $groupsAll,
            'dominant_colors_a' => $colorStats['top_a'],
            'dominant_colors_b' => $colorStats['top_b'],
            'color_runs' => $colorStats['runs'],
        ];
    }

    private function isGroupBoundary(array $cords, int $k): bool
    {
        $gPrev = $cords[$k - 1]->grupo_ordinal ?? null;
        $gCurr = $cords[$k]->grupo_ordinal ?? null;

        return $gPrev !== null && $gCurr !== null && $gPrev !== $gCurr;
    }

    private function countDistinctGroups(array $cords): int
    {
        $set = [];
        foreach ($cords as $c) {
            if ($c->grupo_ordinal !== null) {
                $set[(string) $c->grupo_ordinal] = true;
            }
        }

        return count($set);
    }

    private function evaluateColorPattern(array $blockA, array $blockB, int $colorCount, int $total): array
    {
        if ($colorCount === 0 || $total === 0) {
            return ['score' => 0.0, 'top_a' => [], 'top_b' => [], 'runs' => 0];
        }

        $freqA = $this->colorFrequencies($blockA);
        $freqB = $this->colorFrequencies($blockB);

        // Contraste entre paletas de bloque A y bloque B (distancia de Jaccard)
        $keysA = array_keys($freqA);
        $keysB = array_keys($freqB);
        $union = count(array_unique(array_merge($keysA, $keysB)));
        $inter = count(array_intersect($keysA, $keysB));
        $jaccardContrast = $union > 0 ? (1.0 - ($inter / $union)) : 0.0;

        // Series consecutivas de 3+ cuerdas del mismo color (como en Huánuco)
        $all = array_merge($blockA, $blockB);
        $runsOfThree = 0;
        $runLen = 0;
        $prevColor = null;
        foreach ($all as $c) {
            $col = $c->color ?: null;
            if ($col !== null && $col === $prevColor) {
                $runLen++;
                if ($runLen === 3) {
                    $runsOfThree++;
                }
            } else {
                $prevColor = $col;
                $runLen = $col !== null ? 1 : 0;
            }
        }

        $coveragePts = 6.0 * ($colorCount / $total);
        $contrastPts = 8.0 * min(1.0, $jaccardContrast * 1.3);
        $runsPts = min(6.0, $runsOfThree * 2.0);

        return [
            'score' => round($coveragePts + $contrastPts + $runsPts, 1),
            'top_a' => array_slice(array_keys($freqA), 0, 3),
            'top_b' => array_slice(array_keys($freqB), 0, 3),
            'runs' => $runsOfThree,
        ];
    }

    private function colorFrequencies(array $cords): array
    {
        $freq = [];
        foreach ($cords as $c) {
            if (!empty($c->color)) {
                $freq[$c->color] = ($freq[$c->color] ?? 0) + 1;
            }
        }
        arsort($freq);

        return $freq;
    }

    private function buildFifthVsSixthComparison(array $top10): ?array
    {
        if (count($top10) < 6) {
            return null;
        }

        $fifth = $top10[4];
        $sixth = $top10[5];

        $deltas = [
            'balance' => round($fifth['balance_score'] - $sixth['balance_score'], 1),
            'structure' => round($fifth['structure_score'] - $sixth['structure_score'], 1),
            'color' => round($fifth['color_score'] - $sixth['color_score'], 1),
            'completeness' => round($fifth['completeness_score'] - $sixth['completeness_score'], 1),
        ];

        $decisiveKey = array_keys($deltas, max($deltas))[0];
        $labels = [
            'balance' => 'balance numérico entre bloques',
            'structure' => 'estructura de grupos y corte alineado',
            'color' => 'contraste y series cromáticas',
            'completeness' => 'completitud de valores (menos NULLs)',
        ];

        return [
            'fifth' => $fifth,
            'sixth' => $sixth,
            'score_gap' => round($fifth['score'] - $sixth['score'], 1),
            'deltas' => $deltas,
            'decisive_factor' => $labels[$decisiveKey] ?? $decisiveKey,
        ];
    }
}
