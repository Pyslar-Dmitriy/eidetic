<?php

namespace Tests\Unit\Search;

use App\Modules\Search\Agents\QueryTranslationAgent;
use App\Modules\Search\Services\LanguageDetectorInterface;
use App\Modules\Search\Services\QueryTranslationService;
use App\Modules\Search\Services\TranslationResult;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class QueryTranslationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['config']->set('cache.default', 'array');
    }

    private function makeService(?string $detectorResult): QueryTranslationService
    {
        $detector = $this->createMock(LanguageDetectorInterface::class);
        $detector->method('detect')->willReturn($detectorResult);

        return new QueryTranslationService($detector);
    }

    public function test_english_query_is_returned_unchanged_without_calling_agent(): void
    {
        $service = $this->makeService('en');

        $result = $service->translate('how to write unit tests');

        $this->assertInstanceOf(TranslationResult::class, $result);
        $this->assertSame('en', $result->detectedLanguage);
        $this->assertSame('how to write unit tests', $result->translatedQuery);
    }

    public function test_non_english_query_calls_agent_and_caches_result(): void
    {
        QueryTranslationAgent::fake([['language' => 'ru', 'translated' => 'machine learning']]);

        $service = $this->makeService(null);
        $result = $service->translate('машинное обучение');

        $this->assertSame('ru', $result->detectedLanguage);
        $this->assertSame('machine learning', $result->translatedQuery);

        $cacheKey = 'qt:' . hash('sha256', strtolower('машинное обучение'));
        $this->assertNotNull(Cache::get($cacheKey));
    }

    public function test_cached_translation_is_returned_without_calling_agent(): void
    {
        $cacheKey = 'qt:' . hash('sha256', strtolower('машинное обучение'));
        Cache::put($cacheKey, ['language' => 'ru', 'translated' => 'machine learning']);

        // fake returns empty so that if the agent IS called it would throw
        QueryTranslationAgent::fake([]);

        $service = $this->makeService(null);
        $result = $service->translate('машинное обучение');

        $this->assertSame('ru', $result->detectedLanguage);
        $this->assertSame('machine learning', $result->translatedQuery);
    }

    public function test_uncertain_detection_falls_through_to_agent(): void
    {
        QueryTranslationAgent::fake([['language' => 'de', 'translated' => 'how to learn python']]);

        $service = $this->makeService(null);
        $result = $service->translate('wie man Python lernt');

        $this->assertSame('de', $result->detectedLanguage);
        $this->assertSame('how to learn python', $result->translatedQuery);
    }

}
