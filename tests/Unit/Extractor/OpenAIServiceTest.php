<?php

namespace Tests\Unit\Extractor;

use App\Modules\Extractor\Agents\ContentAnalysisAgent;
use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Extractor\Services\OpenAIService;
use App\Modules\Vault\Enums\SourceType;
use App\Modules\Vault\Models\SavedItem;
use Tests\TestCase;

class OpenAIServiceTest extends TestCase
{
    private function makeDefaultAnalysisPayload(): array
    {
        return [
            'title' => 'Test Title in English',
            'title_original' => 'Тестовый заголовок',
            'summary' => 'This is a short summary of the content in English.',
            'summary_original' => 'Краткое описание контента на языке оригинала.',
            'language' => 'ru',
            'categories' => [
                ['name' => 'Technology', 'name_original' => 'Технологии', 'confidence' => 0.95],
                ['name' => 'Programming', 'name_original' => 'Программирование', 'confidence' => 0.88],
            ],
            'tags' => [
                ['name' => 'Laravel', 'name_original' => 'Laravel', 'confidence' => 0.9],
                ['name' => 'PHP', 'name_original' => 'PHP', 'confidence' => 0.92],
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
        $user->setRelation('tags', collect());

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

    public function test_analyze_returns_correct_analysis_report_from_openai_response(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        ContentAnalysisAgent::fake([$payload]);

        $report = (new OpenAIService)->analyze($this->createSavedItemMock());

        $this->assertInstanceOf(AnalysisReport::class, $report);
        $this->assertSame($payload['title'], $report->getTitle());
        $this->assertSame($payload['summary'], $report->getSummary());
        $this->assertSame($payload['summary_original'], $report->getSummaryOriginal());
        $this->assertSame($payload['language'], $report->getLanguage());
        $this->assertSame($payload['categories'], $report->getCategories());
        $this->assertSame($payload['tags'], $report->getTags());
        $this->assertSame($payload['keyphrases'], $report->getKeyphrases());
        $this->assertSame($payload['needs_review'], $report->getNeedsReview());
        $this->assertArrayHasKey('title', $report->getAnalysisPayload());
        $this->assertArrayHasKey('summary', $report->getAnalysisPayload());
    }

    public function test_analysis_report_handles_needs_review_true(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        $payload['needs_review'] = true;
        ContentAnalysisAgent::fake([$payload]);

        $report = (new OpenAIService)->analyze($this->createSavedItemMock());

        $this->assertTrue($report->getNeedsReview());
    }

    public function test_analysis_report_handles_missing_keyphrases(): void
    {
        $payload = $this->makeDefaultAnalysisPayload();
        unset($payload['keyphrases']);
        ContentAnalysisAgent::fake([$payload]);

        $report = (new OpenAIService)->analyze($this->createSavedItemMock());

        $this->assertIsArray($report->getKeyphrases());
        $this->assertEmpty($report->getKeyphrases());
    }

    public function test_analysis_report_to_array_structure(): void
    {
        ContentAnalysisAgent::fake([$this->makeDefaultAnalysisPayload()]);

        $array = (new OpenAIService)->analyze($this->createSavedItemMock())->toArray();

        $this->assertArrayHasKey('title', $array);
        $this->assertArrayHasKey('summary', $array);
        $this->assertArrayHasKey('summary_original', $array);
        $this->assertArrayHasKey('language', $array);
        $this->assertArrayHasKey('categories', $array);
        $this->assertArrayHasKey('tags', $array);
        $this->assertArrayHasKey('keyphrases', $array);
        $this->assertArrayHasKey('needs_review', $array);
        $this->assertArrayHasKey('analysis_payload', $array);
    }
}
