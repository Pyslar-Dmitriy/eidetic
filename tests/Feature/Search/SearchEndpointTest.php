<?php

namespace Tests\Feature\Search;

use App\Modules\Search\DTO\SearchQueryDTO;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): \App\Modules\Auth\Models\User
    {
        return \App\Modules\Auth\Models\User::create([
            'name'     => 'Test User',
            'email'    => 'test' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    private function makeSavedItem(\App\Modules\Auth\Models\User $user, int $index = 1): SavedItem
    {
        return SavedItem::create([
            'user_id'     => $user->id,
            'source_type' => 'text',
            'source_id'   => $index,
            'title'       => "Item {$index}",
        ]);
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $response = $this->getJson('/api/search?q=laravel');

        $response->assertStatus(401);
    }

    public function test_missing_q_returns_422_with_validation_error(): void
    {
        $user = $this->makeUser();

        $response = $this->actingAs($user)->getJson('/api/search');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['q']);
    }

    public function test_valid_query_returns_200_with_paginated_results(): void
    {
        $user = $this->makeUser();
        $item = $this->makeSavedItem($user, 1);

        $mock = $this->mock(SearchEngineInterface::class);
        $mock->shouldReceive('search')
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
        $user = $this->makeUser();

        $mock = $this->mock(SearchEngineInterface::class);
        $mock->shouldReceive('search')
            ->once()
            ->andReturn(['ids' => [], 'total' => 0]);

        $response = $this->actingAs($user)->getJson('/api/search?q=nothing');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.total', 0);
        $response->assertJsonPath('data', []);
    }

    public function test_pagination_params_are_forwarded_to_search_engine(): void
    {
        $user = $this->makeUser();

        $mock = $this->mock(SearchEngineInterface::class);
        $mock->shouldReceive('search')
            ->once()
            ->withArgs(function (SearchQueryDTO $dto) use ($user) {
                return $dto->getQuery() === 'php'
                    && $dto->getUserId() === $user->id
                    && $dto->getPage() === 2
                    && $dto->getPerPage() === 5;
            })
            ->andReturn(['ids' => [], 'total' => 0]);

        $response = $this->actingAs($user)->getJson('/api/search?q=php&page=2&per_page=5');

        $response->assertStatus(200);
    }
}
