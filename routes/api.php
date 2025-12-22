<?php

use Illuminate\Support\Facades\Route;
Route::get('/kek', function () {
    return 'pek';
});

require app_path('Modules/Auth/routes.php');
require app_path('Modules/Save/routes.php');
