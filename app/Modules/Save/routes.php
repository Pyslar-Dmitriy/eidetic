<?php

use App\Modules\Save\Controllers\SavePageController;
use App\Modules\Save\Controllers\SavePictureController;
use App\Modules\Save\Controllers\SaveTextController;
use Illuminate\Support\Facades\Route;

Route::prefix('save')->middleware('auth:sanctum')->group(function () {
    Route::post('picture', SavePictureController::class);
    Route::post('text', SaveTextController::class);
    Route::post('page', SavePageController::class);
});
