<?php

use App\Modules\Save\Controllers\SavePageController;
use App\Modules\Save\Controllers\SavePictureController;
use App\Modules\Save\Controllers\SaveTextController;
use Illuminate\Support\Facades\Route;

Route::prefix('saved-items')->middleware('auth:sanctum')->group(function () {
    /**
     * TEMP
     */
    Route::get('/', function () {
        return \App\Modules\Save\Models\SavedItem::first()->source;
    });
    /**
     * TEMP END
     */

    Route::post('picture', SavePictureController::class);
    Route::post('text', SaveTextController::class);
    Route::post('page', SavePageController::class);
});
