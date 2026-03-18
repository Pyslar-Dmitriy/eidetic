<?php

use App\Modules\Vault\Controllers\DeleteSavedItemController;
use App\Modules\Vault\Controllers\GetSavedItemController;
use App\Modules\Vault\Controllers\GetSavedItemStatusController;
use App\Modules\Vault\Controllers\ListSavedItemsController;
use App\Modules\Vault\Controllers\SavePageController;
use App\Modules\Vault\Controllers\SavePictureController;
use App\Modules\Vault\Controllers\SaveTextController;
use App\Modules\Vault\Controllers\UpdateSavedItemController;
use Illuminate\Support\Facades\Route;

Route::prefix('saved-items')->middleware('auth:sanctum')->group(function () {
    Route::get('/', ListSavedItemsController::class);
    Route::post('picture', SavePictureController::class);
    Route::post('text', SaveTextController::class);
    Route::post('page', SavePageController::class);
    Route::get('{id}/status', GetSavedItemStatusController::class);
    Route::get('{id}', GetSavedItemController::class);
    Route::patch('{id}', UpdateSavedItemController::class);
    Route::delete('{id}', DeleteSavedItemController::class);
});