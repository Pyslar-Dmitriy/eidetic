<?php

namespace App\Modules\Search\Services;

use DeepL\Translator;
use Illuminate\Support\Facades\Cache;

class QueryTranslationService
{
    public function __construct(
        private readonly LanguageDetectorInterface $detector,
        private readonly Translator $deepl,
    ) {}

    public function translate(string $rawQuery): TranslationResult
    {
        // Fast short-circuit: skip the API call for clearly-English ASCII text
        if ($this->detector->detect($rawQuery) === 'en') {
            return new TranslationResult('en', $rawQuery);
        }

        $cacheKey = 'qt:'.hash('sha256', strtolower($rawQuery));

        /** @var array{language: string, translated: string}|null $cached */
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            return new TranslationResult($cached['language'], $cached['translated']);
        }

        $result = $this->deepl->translateText($rawQuery, null, 'EN-US');

        $language  = $result->detectedSourceLang;
        $translated = $result->text;

        Cache::put($cacheKey, ['language' => $language, 'translated' => $translated], now()->addDays(7));

        return new TranslationResult($language, $translated);
    }
}
