<?php

namespace Tests\Unit\Search;

use App\Modules\Search\Services\LanguageDetectorInterface;
use App\Modules\Search\Services\QueryTranslationService;
use App\Modules\Search\Services\TranslationResult;
use DeepL\TextResult;
use DeepL\Translator;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class QueryTranslationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['config']->set('cache.default', 'array');
    }

    private function makeDeeplResult(string $text, string $lang): TextResult
    {
        return new TextResult($text, $lang, 0);
    }

    private function makeService(?string $detectorResult, ?Translator $deepl = null): QueryTranslationService
    {
        $detector = $this->createMock(LanguageDetectorInterface::class);
        $detector->method('detect')->willReturn($detectorResult);

        $deepl ??= $this->createMock(Translator::class);

        return new QueryTranslationService($detector, $deepl);
    }

    public function test_english_query_is_returned_unchanged_without_calling_deepl(): void
    {
        $deepl = $this->createMock(Translator::class);
        $deepl->expects($this->never())->method('translateText');

        $service = $this->makeService('en', $deepl);

        $result = $service->translate('how to write unit tests');

        $this->assertInstanceOf(TranslationResult::class, $result);
        $this->assertSame('en', $result->detectedLanguage);
        $this->assertSame('how to write unit tests', $result->translatedQuery);
    }

    public function test_non_english_query_calls_deepl_and_caches_result(): void
    {
        $deepl = $this->createMock(Translator::class);
        $deepl->method('translateText')
            ->willReturn($this->makeDeeplResult('machine learning', 'RU'));

        $service = $this->makeService(null, $deepl);
        $result  = $service->translate('машинное обучение');

        $this->assertSame('ru', $result->detectedLanguage);
        $this->assertSame('machine learning', $result->translatedQuery);

        $cacheKey = 'qt:' . hash('sha256', strtolower('машинное обучение'));
        $this->assertNotNull(Cache::get($cacheKey));
    }

    public function test_cached_translation_is_returned_without_calling_deepl(): void
    {
        $cacheKey = 'qt:' . hash('sha256', strtolower('машинное обучение'));
        Cache::put($cacheKey, ['language' => 'ru', 'translated' => 'machine learning']);

        $deepl = $this->createMock(Translator::class);
        $deepl->expects($this->never())->method('translateText');

        $service = $this->makeService(null, $deepl);
        $result  = $service->translate('машинное обучение');

        $this->assertSame('ru', $result->detectedLanguage);
        $this->assertSame('machine learning', $result->translatedQuery);
    }

    public function test_uncertain_detection_falls_through_to_deepl(): void
    {
        $deepl = $this->createMock(Translator::class);
        $deepl->method('translateText')
            ->willReturn($this->makeDeeplResult('how to learn python', 'DE'));

        $service = $this->makeService(null, $deepl);
        $result  = $service->translate('wie man Python lernt');

        $this->assertSame('de', $result->detectedLanguage);
        $this->assertSame('how to learn python', $result->translatedQuery);
    }
}