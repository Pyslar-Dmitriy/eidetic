<?php

use Illuminate\Support\Facades\Route;
Route::get('/ping', function () {
   return 'pong';
});

require app_path('Modules/Auth/routes.php');
require app_path('Modules/Vault/routes.php');
