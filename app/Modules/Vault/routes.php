<?php

use App\Modules\Vault\Controllers\SavePageController;
use App\Modules\Vault\Controllers\SavePictureController;
use App\Modules\Vault\Controllers\SaveTextController;
use Illuminate\Support\Facades\Route;

Route::prefix('saved-items')->middleware('auth:sanctum')->group(function () {
    Route::post('picture', SavePictureController::class);
    Route::post('text', SaveTextController::class);
    Route::post('page', SavePageController::class);
});
