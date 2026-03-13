<?php

use App\Modules\Search\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('search', SearchController::class);
});
