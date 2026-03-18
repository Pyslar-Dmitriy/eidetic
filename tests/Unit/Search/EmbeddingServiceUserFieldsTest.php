<?php

namespace Tests\Unit\Search;

use App\Modules\Search\Services\EmbeddingService;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class EmbeddingServiceUserFieldsTest extends TestCase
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

    public function test_build_text_prepends_user_description_before_title(): void
    {
        $item = $this->makeSavedItem([
            'title'            => 'Machine Learning',
            'user_description' => 'My personal notes about ML',
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('My personal notes about ML. Machine Learning', $result);
    }

    public function test_build_text_prepends_user_keywords_before_title(): void
    {
        $item = $this->makeSavedItem([
            'title'         => 'Machine Learning',
            'user_keywords' => ['neural nets', 'backprop'],
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('neural nets, backprop. Machine Learning', $result);
    }

    public function test_build_text_prepends_user_description_then_keywords_then_title(): void
    {
        $item = $this->makeSavedItem([
            'title'            => 'Deep Learning',
            'user_description' => 'User desc',
            'user_keywords'    => ['kw1', 'kw2'],
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('User desc. kw1, kw2. Deep Learning', $result);
    }

    public function test_build_text_skips_null_user_description(): void
    {
        $item = $this->makeSavedItem([
            'title'            => 'Title',
            'user_description' => null,
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('Title', $result);
        $this->assertStringNotContainsString('..', $result);
    }

    public function test_build_text_skips_null_user_keywords(): void
    {
        $item = $this->makeSavedItem([
            'title'         => 'Title',
            'user_keywords' => null,
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('Title', $result);
    }

    public function test_build_text_skips_empty_user_keywords_array(): void
    {
        $item = $this->makeSavedItem([
            'title'         => 'Title',
            'user_keywords' => [],
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('Title', $result);
    }

    public function test_build_text_user_fields_combined_with_analysis_fields(): void
    {
        $item = $this->makeSavedItem([
            'title'            => 'AI Basics',
            'summary'          => 'Overview of AI.',
            'user_description' => 'My bookmark',
            'user_keywords'    => ['deep learning'],
            'analysis_payload' => ['keyphrases' => ['neural networks']],
        ]);

        $result = (new EmbeddingService())->buildText($item);

        $this->assertSame('My bookmark. deep learning. AI Basics. Overview of AI.. neural networks', $result);
    }
}