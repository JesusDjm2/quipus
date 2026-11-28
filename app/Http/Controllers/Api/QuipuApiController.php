<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HuanucoAnalysisService;
use App\Services\QuipuCorpusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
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
}
