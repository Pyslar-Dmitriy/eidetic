<?php

use Illuminate\Support\Facades\Route;
Route::get('/kek', function () {
    \App\Modules\Extractor\Jobs\AnalyzeSavedItemJob::dispatch(\App\Modules\Vault\Models\SavedItem::find(12));
    return 'pek';
});

require app_path('Modules/Auth/routes.php');
require app_path('Modules/Vault/routes.php');
