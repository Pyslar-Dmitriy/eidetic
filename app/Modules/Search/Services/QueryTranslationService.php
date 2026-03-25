<?php

namespace App\Modules\Search\Services;

use App\Modules\Search\Agents\QueryTranslationAgent;
use Illuminate\Support\Facades\Cache;

class QueryTranslationService
{
    public function __construct(private LanguageDetectorInterface $detector) {}

    public function translate(string $rawQuery): TranslationResult
    {
        //TODO remove later. Temporary for real time results
        //Cache::flush();
        $lang = $this->detector->detect($rawQuery);

        if ($lang === 'en') {
            return new TranslationResult('en', $rawQuery);
        }

        $cacheKey = 'qt:'.hash('sha256', strtolower($rawQuery));

        /** @var array{language: string, translated: string}|null $cached */
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            return new TranslationResult($cached['language'], $cached['translated']);
        }

        $response = (new QueryTranslationAgent)->prompt($rawQuery)->toArray();

        Cache::put($cacheKey, $response, now()->addDays(7));

        return new TranslationResult($response['language'], $response['translated']);
    }
}
