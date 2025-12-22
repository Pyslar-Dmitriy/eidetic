<?php

namespace App\Providers;

use App\Modules\Save\Models\Text;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
