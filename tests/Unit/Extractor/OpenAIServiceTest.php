<?php

namespace Tests\Unit\Extractor;

use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Extractor\Services\OpenAIService;
use App\Modules\Save\Enums\SourceType;
use App\Modules\Save\Models\SavedItem;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAIServiceTest extends TestCase
{
    private OpenAIService $service;

    private function makeMockOpenAIResponse(array $analysisPayload): array
    {
        return [
            'output' => [
                [
                    'type' => 'message',
                    'content' => [
                        [
                            'type' => 'output_text',
                            'text' => json_encode($analysisPayload, JSON_THROW_ON_ERROR),
                        ],
                    ],
                ],
            ],
        ];
    }

    private function makeDefaultAnalysisPayload(): array
    {
        return [
            'title' => 'Test Title in English',
            'title_original' => 'Тестовый заголовок',
            'summary' => 'This is a short summary of the content in English.',
            'summary_original' => 'Краткое описание контента на языке оригинала.',
            'language' => 'ru',
            'categories' => [
                [
                    'name' => 'Technology',
                    'name_original' => 'Технологии',
                    'confidence' => 0.95,
                ],
                [
                    'name' => 'Programming',
                    'name_original' => 'Программирование',
                    'confidence' => 0.88,
                ],
            ],
            'tags' => [
                [
                    'name' => 'Laravel',
                    'name_original' => 'Laravel',
                    'confidence' => 0.9,
                ],
                [
                    'name' => 'PHP',
                    'name_original' => 'PHP',
                    'confidence' => 0.92,
                ],
            ],
            'keyphrases' => ['Laravel', 'PHP', 'Unit Testing', 'OpenAI API'],
            'needs_review' => false,
        ];
    }

    private function createSavedItemMock(string $content = 'Sample text content', array $categories = []): SavedItem
    {
        $user = new \App\Modules\Auth\Models\User([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        $user->setRelation('categories', collect($categories)->map(fn (string $name) => (object) ['name' => $name]));

        $source = (object) ['content' => $content];

        $item = $this->createMock(SavedItem::class);
        $item->method('__get')->willReturnMap([
            ['user', $user],
            ['source', $source],
            ['source_type', SourceType::TEXT],
        ]);
        $item->source_type = SourceType::TEXT;

        return $item;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.openai.model', 'gpt-4o-mini');
        Config::set('services.openai.base', 'https://api.openai.com/v1');
        Config::set('services.openai.key', 'test-api-key');

        $this->service = new OpenAIService();
    }

    public function test_analyze_returns_correct_analysis_report_from_openai_response(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        $mockResponse = $this->makeMockOpenAIResponse($payload);

        Http::fake([
            '*/responses' => Http::response($mockResponse, 200),
        ]);

        $savedItem = $this->createSavedItemMock();

        $report = $this->service->analyze($savedItem);

        $this->assertInstanceOf(AnalysisReport::class, $report);
        $this->assertSame($payload['title'], $report->title);
        $this->assertSame($payload['summary'], $report->summary);
        $this->assertSame($payload['summary_original'], $report->summary_original);
        $this->assertSame($payload['language'], $report->language);
        $this->assertSame($payload['categories'], $report->categories);
        $this->assertSame($payload['tags'], $report->tags);
        $this->assertSame($payload['keyphrases'], $report->keyphrases);
        $this->assertSame($payload['needs_review'], $report->needsReview);
        $this->assertArrayHasKey('title', $report->analysisPayload);
        $this->assertArrayHasKey('summary', $report->analysisPayload);
    }

    public function test_analysis_report_handles_needs_review_true(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        $payload['needs_review'] = true;
        $mockResponse = $this->makeMockOpenAIResponse($payload);

        Http::fake([
            '*/responses' => Http::response($mockResponse, 200),
        ]);

        $savedItem = $this->createSavedItemMock();

        $report = $this->service->analyze($savedItem);

        $this->assertTrue($report->needsReview);
    }

    public function test_analysis_report_handles_missing_keyphrases(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        unset($payload['keyphrases']);
        $mockResponse = $this->makeMockOpenAIResponse($payload);

        Http::fake([
            '*/responses' => Http::response($mockResponse, 200),
        ]);

        $savedItem = $this->createSavedItemMock();

        $report = $this->service->analyze($savedItem);

        $this->assertIsArray($report->keyphrases);
        $this->assertEmpty($report->keyphrases);
    }

    public function test_analysis_report_to_array_structure(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        $mockResponse = $this->makeMockOpenAIResponse($payload);

        Http::fake([
            '*/responses' => Http::response($mockResponse, 200),
        ]);

        $savedItem = $this->createSavedItemMock();

        $report = $this->service->analyze($savedItem);
        $array = $report->toArray();

        $this->assertArrayHasKey('title', $array);
        $this->assertArrayHasKey('summary', $array);
        $this->assertArrayHasKey('summary_original', $array);
        $this->assertArrayHasKey('language', $array);
        $this->assertArrayHasKey('categories', $array);
        $this->assertArrayHasKey('tags', $array);
        $this->assertArrayHasKey('keyphrases', $array);
        $this->assertArrayHasKey('needs_review', $array);
        $this->assertArrayHasKey('analysis_payload', $array);
        $this->assertArrayHasKey('analyzed_at', $array);
    }
}
