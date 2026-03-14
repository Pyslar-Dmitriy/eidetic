<?php

namespace App\Providers;

use App\Modules\Extractor\Services\LLMService;
use App\Modules\Extractor\Services\OpenAIService;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Search\OpenSearch;
use App\Modules\Search\Services\LanguageDetectorInterface;
use App\Modules\Search\Services\PatrickschurLanguageDetector;
use App\Modules\Vault\Models\Text;
use App\Modules\Vault\Interfaces\VaultInterface;
use App\Modules\Vault\Vault;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public $bindings = [
        LLMService::class => OpenAIService::class,

        //Vault
        VaultInterface::class => Vault::class,

        //Search
        SearchEngineInterface::class => OpenSearch::class,
        LanguageDetectorInterface::class => PatrickschurLanguageDetector::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'text' => Text::class,
            /*'image' => Image::class,
            'video' => Video::class,
            'webpage' => Webpage::class,
            'instagram_post' => InstagramPost::class,*/
        ]);
    }
}
