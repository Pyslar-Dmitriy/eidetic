<?php

namespace Tests\Unit\Search;

use App\Modules\Search\Services\EmbeddingService;
use App\Modules\Vault\Models\Category;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Ai\Embeddings;
use Tests\TestCase;

class EmbeddingServiceTest extends TestCase
{
    private function makeSavedItem(array $attributes = []): SavedItem
    {
        $item = new SavedItem(array_merge([
            'id'               => 1,
            'user_id'          => 1,
            'source_type'      => 'text',
            'source_id'        => 1,
            'analysis_payload' => null,
        ], $attributes));

        $item->setRelation('tags', new Collection());
        $item->setRelation('categories', new Collection());

        return $item;
    }

    public function test_generate_returns_float_array_of_correct_dimension(): void
    {
        Embeddings::fake();

        $service = new EmbeddingService();
        $result = $service->generate('test text');

        $this->assertIsArray($result);
        $this->assertCount(EmbeddingService::DIMENSIONS, $result);
        $this->assertIsFloat($result[0]);
    }

    public function test_generate_calls_embeddings_with_configured_dimensions(): void
    {
        Embeddings::fake();

        $service = new EmbeddingService();
        $service->generate('test text');

        Embeddings::assertGenerated(fn ($prompt) => $prompt->dimensions === EmbeddingService::DIMENSIONS);
    }

    public function test_build_text_concatenates_all_english_fields(): void
    {
        $item = $this->makeSavedItem([
            'title'            => 'Machine Learning Basics',
            'summary'          => 'An introduction to ML.',
            'analysis_payload' => ['keyphrases' => ['neural networks', 'gradient descent']],
        ]);
        $item->setRelation('tags', new Collection([
            new Tag(['name' => 'AI', 'name_original' => 'ИИ', 'slug' => 'ai']),
        ]));
        $item->setRelation('categories', new Collection([
            new Category(['name' => 'Technology', 'name_original' => 'Технологии', 'slug' => 'technology']),
        ]));

        $service = new EmbeddingService();
        $result = $service->buildText($item);

        $this->assertSame(
            'Machine Learning Basics. An introduction to ML.. neural networks, gradient descent. AI. Technology',
            $result
        );
    }

    public function test_build_text_skips_null_fields(): void
    {
        $item = $this->makeSavedItem([
            'title'   => 'Only Title',
            'summary' => null,
        ]);

        $service = new EmbeddingService();
        $result = $service->buildText($item);

        $this->assertSame('Only Title', $result);
        $this->assertStringNotContainsString('..', $result);
    }

    public function test_build_text_skips_empty_keyphrases(): void
    {
        $item = $this->makeSavedItem([
            'title'            => 'Title',
            'summary'          => 'Summary',
            'analysis_payload' => ['keyphrases' => []],
        ]);

        $service = new EmbeddingService();
        $result = $service->buildText($item);

        $this->assertSame('Title. Summary', $result);
    }
}
