<?php

use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Support\Facades\Route;
Route::get('/kek', function () {
    /** @var \App\Modules\Search\OpenSearch $search */
    $search = App::make(SearchEngineInterface::class);
    $search->deleteDocument(21);
    /*dd($search->createDocument(SavedItem::find(21)));
    dd($client->get());*/
    return 'pek';
});

require app_path('Modules/Auth/routes.php');
require app_path('Modules/Vault/routes.php');
