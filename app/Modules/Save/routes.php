<?php

use App\Modules\Save\Controllers\SavePageController;
use App\Modules\Save\Controllers\SavePictureController;
use App\Modules\Save\Controllers\SaveTextController;
use Illuminate\Support\Facades\Route;

Route::prefix('saved-items')->middleware('auth:sanctum')->group(function () {
    /**
     * TEMP
     */
    Route::get('/', function (\App\Modules\Extractor\Services\LLMService $service) {
        $si = \App\Modules\Save\Models\SavedItem::first();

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
