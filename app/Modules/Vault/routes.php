<?php

use App\Modules\Vault\Controllers\SavePageController;
use App\Modules\Vault\Controllers\SavePictureController;
use App\Modules\Vault\Controllers\SaveTextController;
use Illuminate\Support\Facades\Route;

Route::prefix('saved-items')->middleware('auth:sanctum')->group(function () {
    /**
     * TEMP
     */
    Route::get('/', function (\App\Modules\Extractor\Services\LLMService $service) {
        $si = \App\Modules\Vault\Models\SavedItem::first();

        \App\Modules\Extractor\Jobs\AnalyzeSavedItemJob::dispatch($si);
        return 'ok';
    });
    /**
     * TEMP END
     */

    Route::post('picture', SavePictureController::class);
    Route::post('text', SaveTextController::class);
    Route::post('page', SavePageController::class);
});
