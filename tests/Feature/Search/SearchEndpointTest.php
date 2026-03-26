<?php

namespace Tests\Feature\Search;

use App\Modules\Auth\Models\User;
use App\Modules\Search\DTO\SearchQueryDTO;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Search\Services\EmbeddingService;
use App\Modules\Search\Services\QueryTranslationService;
use App\Modules\Search\Services\TranslationResult;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(EmbeddingService::class)
            ->shouldReceive('generate')
            ->andReturn(array_fill(0, 3072, 0.0));

        // Provide a default translation mock so tests that don't call mockTranslation()
        // (e.g. validation-failure tests) don't hit the real DeepL client.
        $this->mock(QueryTranslationService::class)
            ->shouldReceive('translate')
            ->andReturn(new TranslationResult('en', ''));
    }

    private function mockTranslation(string $lang, string $translated): void
    {
        $this->mock(QueryTranslationService::class)
            ->shouldReceive('translate')
            ->andReturn(new TranslationResult($lang, $translated));
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/search?q=laravel')->assertStatus(401);
    }

    public function test_missing_q_returns_422_with_validation_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/search')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['q']);
    }

    public function test_valid_query_returns_200_with_paginated_results(): void
    {
        $user = User::factory()->create();
        $item = SavedItem::factory()->for($user)->create();

        $this->mockTranslation('en', 'laravel');

        $this->mock(SearchEngineInterface::class)
            ->shouldReceive('search')
            ->once()
            ->andReturn(['ids' => [$item->id], 'total' => 1]);

        $response = $this->actingAs($user)->getJson('/api/search?q=laravel');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [['id']],
            'meta' => ['total', 'current_page'],
            'links',
        ]);
        $response->assertJsonPath('data.0.id', $item->id);
        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('meta.current_page', 1);
    }

    public function test_empty_opensearch_result_returns_200_with_empty_data(): void
    {
        $user = User::factory()->create();

        $this->mockTranslation('en', 'nothing');

        $this->mock(SearchEngineInterface::class)
            ->shouldReceive('search')
            ->once()
            ->andReturn(['ids' => [], 'total' => 0]);

        $this->actingAs($user)->getJson('/api/search?q=nothing')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('data', []);
    }

    public function test_pagination_params_are_forwarded_to_search_engine(): void
    {
        $user = User::factory()->create();

        $this->mockTranslation('en', 'php');

        $this->mock(SearchEngineInterface::class)
            ->shouldReceive('search')
            ->once()
            ->withArgs(function (SearchQueryDTO $dto) use ($user) {
                return $dto->getQuery() === 'php'
                    && $dto->getUserId() === $user->id
                    && $dto->getPage() === 2
                    && $dto->getPerPage() === 5;
            })
            ->andReturn(['ids' => [], 'total' => 0]);

        $this->actingAs($user)->getJson('/api/search?q=php&page=2&per_page=5')
            ->assertStatus(200);
    }

    public function test_detected_language_is_present_in_response(): void
    {
        $user = User::factory()->create();

        $this->mockTranslation('en', 'laravel');

        $this->mock(SearchEngineInterface::class)
            ->shouldReceive('search')
            ->andReturn(['ids' => [], 'total' => 0]);

        $this->actingAs($user)->getJson('/api/search?q=laravel')
            ->assertStatus(200)
            ->assertJsonPath('detected_language', 'en');
    }

    public function test_non_english_detected_language_is_forwarded_in_response(): void
    {
        $user = User::factory()->create();

        $this->mockTranslation('ru', 'machine learning');

        $this->mock(SearchEngineInterface::class)
            ->shouldReceive('search')
            ->andReturn(['ids' => [], 'total' => 0]);

        $this->actingAs($user)
            ->getJson('/api/search?q=%D0%BC%D0%B0%D1%88%D0%B8%D0%BD%D0%BD%D0%BE%D0%B5+%D0%BE%D0%B1%D1%83%D1%87%D0%B5%D0%BD%D0%B8%D0%B5')
            ->assertStatus(200)
            ->assertJsonPath('detected_language', 'ru');
    }
}