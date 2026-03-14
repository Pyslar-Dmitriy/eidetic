<?php

namespace Tests\Unit\Search;

use App\Modules\Search\DTO\SearchDocumentDTO;
use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Models\Category;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class SearchDocumentDTOTest extends TestCase
{
    private function makeSavedItem(array $attributes = []): SavedItem
    {
        $item = new SavedItem(array_merge([
            'id' => 1,
            'user_id' => 1,
            'source_type' => 'text',
            'source_id' => 1,
            'analysis_payload' => null,
        ], $attributes));

        // Pre-load relations so loadMissing() skips DB queries
        $item->setRelation('tags', new Collection);
        $item->setRelation('categories', new Collection);
        $item->setRelation('source', null);

        return $item;
    }

    private function makeTag(array $attributes): Tag
    {
        return new Tag($attributes);
    }

    private function makeCategory(array $attributes): Category
    {
        return new Category($attributes);
    }

    public function test_keyphrases_are_pulled_from_analysis_payload(): void
    {
        $item = $this->makeSavedItem([
            'analysis_payload' => ['keyphrases' => ['Laravel', 'PHP', 'Unit Testing']],
        ]);

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame(['Laravel', 'PHP', 'Unit Testing'], $result['keyphrases']);
    }

    public function test_keyphrases_default_to_empty_array_when_missing(): void
    {
        $item = $this->makeSavedItem(['analysis_payload' => null]);

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame([], $result['keyphrases']);
    }

    public function test_keyphrases_default_to_empty_array_when_key_absent(): void
    {
        $item = $this->makeSavedItem(['analysis_payload' => ['title' => 'something']]);

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame([], $result['keyphrases']);
    }

    public function test_tag_names_and_tag_names_original_are_present(): void
    {
        $item = $this->makeSavedItem();
        $item->setRelation('tags', new Collection([
            $this->makeTag(['name' => 'Laravel', 'name_original' => 'Ларавел', 'slug' => 'laravel']),
        ]));

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame(['Laravel'], $result['tag_names']);
        $this->assertSame(['Ларавел'], $result['tag_names_original']);
    }

    public function test_category_names_and_category_names_original_are_present(): void
    {
        $item = $this->makeSavedItem();
        $item->setRelation('categories', new Collection([
            $this->makeCategory(['name' => 'Technology', 'name_original' => 'Технологии', 'slug' => 'technology']),
        ]));

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame(['Technology'], $result['category_names']);
        $this->assertSame(['Технологии'], $result['category_names_original']);
    }

    public function test_tag_names_are_empty_when_no_tags(): void
    {
        $item = $this->makeSavedItem();

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame([], $result['tag_names']);
        $this->assertSame([], $result['tag_names_original']);
    }

    public function test_category_names_are_empty_when_no_categories(): void
    {
        $item = $this->makeSavedItem();

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame([], $result['category_names']);
        $this->assertSame([], $result['category_names_original']);
    }

    public function test_high_confidence_tags_are_indexed_and_low_confidence_excluded(): void
    {
        $item = $this->makeSavedItem([
            'analysis_payload' => [
                'tags' => [
                    ['name' => 'Laravel', 'name_original' => 'Laravel', 'confidence' => 0.9],
                    ['name' => 'Obscure', 'name_original' => 'Непонятное', 'confidence' => 0.4],
                ],
                'categories' => [],
            ],
        ]);

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame(['Laravel'], $result['tag_names']);
        $this->assertSame(['Laravel'], $result['tag_names_original']);
    }

    public function test_all_tags_indexed_when_analysis_payload_absent(): void
    {
        $item = $this->makeSavedItem(['analysis_payload' => null]);
        $item->setRelation('tags', new Collection([
            $this->makeTag(['name' => 'PHP', 'name_original' => 'PHP', 'slug' => 'php']),
            $this->makeTag(['name' => 'Laravel', 'name_original' => 'Laravel', 'slug' => 'laravel']),
        ]));

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertSame(['PHP', 'Laravel'], $result['tag_names']);
    }

    public function test_needs_review_is_true_when_analysis_status_is_needs_review(): void
    {
        $item = $this->makeSavedItem(['analysis_status' => AnalysisStatus::NEEDS_REVIEW]);

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertTrue($result['needs_review']);
    }

    public function test_needs_review_is_false_when_analysis_status_is_done(): void
    {
        $item = $this->makeSavedItem(['analysis_status' => AnalysisStatus::DONE]);

        $result = (new SearchDocumentDTO($item))->toArray();

        $this->assertFalse($result['needs_review']);
    }
}
