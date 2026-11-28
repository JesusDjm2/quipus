<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HuanucoAnalysisService;
use App\Services\QuipuCorpusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class QuipuApiController extends Controller
{
    public function __construct(
        private readonly QuipuCorpusService $corpus,
        private readonly HuanucoAnalysisService $analysis
    ) {}

    public function summary(): JsonResponse
    {
        return response()->json($this->corpus->getSummary());
    }

    public function quipus(Request $request): JsonResponse
    {
        $q = (string) $request->query('q', '');
        $minCords = max(0, (int) $request->query('minCords', 0));

        return response()->json($this->corpus->listQuipus($q, $minCords));
    }

    public function show(string $codigoQu): JsonResponse
    {
        $detail = $this->corpus->getQuipuDetail($codigoQu);
        if (!$detail) {
            return response()->json(['error' => 'Quipu no encontrado'], 404);
        }

        $detail['analysis'] = $this->analysis->evaluateQuipu($codigoQu);

        return response()->json($detail);
    }

    public function exampleQuery(Request $request): JsonResponse
    {
        $title = (string) $request->query('title', '');
        $result = $this->corpus->runExampleQuery($title);
        if (!$result) {
            return response()->json(['error' => 'Consulta no encontrada'], 404);
        }

        return response()->json($result);
    }

    public function runSql(Request $request): JsonResponse
    {
        $sql = (string) $request->input('sql', '');

        try {
            return response()->json($this->corpus->runReadOnlySql($sql));
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function analysisOverview(Request $request): JsonResponse
    {
        $minScore = max(0, min(100, (int) $request->query('minScore', 50)));

        return response()->json($this->analysis->analyzeCorpus($minScore));
    }

    public function permutationTest(Request $request, string $codigoQu): JsonResponse
    {
        $iterations = max(50, min(1000, (int) $request->query('iterations', 200)));
        $result = $this->analysis->runPermutationTest($codigoQu, $iterations);
        if (!$result) {
            return response()->json(['error' => 'Quipu no encontrado o sin suficientes cuerdas evaluables'], 404);
        }

        return response()->json($result);
    }

    public function top5Permutations(Request $request): JsonResponse
    {
        $iterations = max(50, min(1000, (int) $request->query('iterations', 200)));

        return response()->json([
            'iterations' => $iterations,
            'items' => $this->analysis->runTop5Permutations($iterations),
        ]);
    }

    public function exportAnalysis(Request $request): StreamedResponse
    {
        $minScore = max(0, min(100, (int) $request->query('minScore', 55)));
        $data = $this->analysis->analyzeCorpus(0);
        $nonEvaluable = $data['transparency']['non_evaluable'] ?? [];
        $evaluables = $data['compatible'] ?? [];

        return response()->streamDownload(function () use ($evaluables, $nonEvaluable, $minScore): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'codigo_qu', 'codigos_kh', 'procedencia', 'evaluable', 'compatible',
                'score', 'balance_35', 'estructura_25', 'color_20', 'completitud_20',
                'cuerdas_totales', 'cuerdas_con_valor', 'nulls', 'bloque_a_suma', 'bloque_b_suma', 'motivo_exclusion',
            ]);

            foreach ($evaluables as $c) {
                fputcsv($out, [
                    $c['codigo_qu'],
                    $c['codigos_kh'],
                    $c['procedencia'],
                    'SI',
                    $c['score'] >= $minScore ? 'SI' : 'NO',
                    $c['score'],
                    $c['balance_score'],
                    $c['structure_score'],
                    $c['color_score'],
                    $c['completeness_score'],
                    $c['total_cords'],
                    $c['valued_cords'],
                    $c['null_cords'],
                    $c['block_a_sum'],
                    $c['block_b_sum'],
                    '',
                ]);
            }

            foreach ($nonEvaluable as $n) {
                fputcsv($out, [
                    $n['codigo_qu'],
                    $n['codigos_kh'],
                    '',
                    'NO',
                    'NO',
                    '', '', '', '', '', '', '', '', '', '',
                    $n['reason'],
                ]);
            }

            fclose($out);
        }, 'auditoria-corpus-quipu-huanuco.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
