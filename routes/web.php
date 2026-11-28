<?php

use App\Http\Controllers\Api\QuipuApiController;
use App\Http\Controllers\ExplorerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ExplorerController::class, 'index'])->name('explorer.index');

Route::prefix('api')->group(function () {
    Route::get('/summary', [QuipuApiController::class, 'summary']);
    Route::get('/quipus', [QuipuApiController::class, 'quipus']);
    Route::get('/quipu/{codigoQu}', [QuipuApiController::class, 'show']);
    Route::get('/example-query', [QuipuApiController::class, 'exampleQuery']);
    Route::post('/sql', [QuipuApiController::class, 'runSql']);
    Route::get('/analysis/overview', [QuipuApiController::class, 'analysisOverview']);
    Route::get('/analysis/permutation/{codigoQu}', [QuipuApiController::class, 'permutationTest']);
    Route::get('/analysis/top5-permutations', [QuipuApiController::class, 'top5Permutations']);
    Route::get('/analysis/export', [QuipuApiController::class, 'exportAnalysis']);
});
