<?php

namespace Tests\Feature\Vault;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Models\Category;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListSavedItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/saved-items')->assertStatus(401);
    }

    public function test_returns_paginated_items_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        SavedItem::factory()->for($user)->create(['title' => 'Item A']);
        SavedItem::factory()->for($user)->create(['title' => 'Item B']);

        $this->actingAs($user)->getJson('/api/saved-items')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_does_not_return_other_users_items(): void
    {
        $user  = User::factory()->create();
        $other = User::factory()->create();
        SavedItem::factory()->for($other)->create();

        $this->actingAs($user)->getJson('/api/saved-items')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_response_contains_expected_fields(): void
    {
        $user = User::factory()->create();
        SavedItem::factory()->for($user)->create([
            'title'            => 'My Item',
            'user_description' => 'Some notes',
            'user_keywords'    => ['foo', 'bar'],
        ]);

        $response = $this->actingAs($user)->getJson('/api/saved-items');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [[
                'id', 'user_id', 'source_type', 'title',
                'user_description', 'user_keywords',
                'analysis_status', 'index_status',
                'created_at', 'updated_at',
            ]],
        ]);
        $response->assertJsonPath('data.0.user_description', 'Some notes');
        $response->assertJsonPath('data.0.user_keywords', ['foo', 'bar']);
    }

    public function test_filters_by_source_type(): void
    {
        $user = User::factory()->create();
        SavedItem::factory()->for($user)->create(['source_type' => 'text',    'title' => 'Text item']);
        SavedItem::factory()->for($user)->create(['source_type' => 'webpage', 'title' => 'Page item']);

        $response = $this->actingAs($user)->getJson('/api/saved-items?type=text');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.source_type', 'text');
    }

    public function test_invalid_type_filter_returns_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/saved-items?type=invalid')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_filters_by_tag_slug(): void
    {
        $user   = User::factory()->create();
        $tagged = SavedItem::factory()->for($user)->create(['title' => 'Tagged']);
        SavedItem::factory()->for($user)->create(['title' => 'Untagged']);

        $tag = Tag::factory()->for($user)->create(['name' => 'Laravel', 'name_original' => 'Laravel', 'slug' => 'laravel']);
        $tagged->tags()->attach($tag->id);

        $response = $this->actingAs($user)->getJson('/api/saved-items?tag=laravel');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $tagged->id);
    }

    public function test_filters_by_category_slug(): void
    {
        $user        = User::factory()->create();
        $categorised = SavedItem::factory()->for($user)->create(['title' => 'Categorised']);
        SavedItem::factory()->for($user)->create(['title' => 'Uncategorised']);

        $category = Category::factory()->for($user)->create(['name' => 'Tech', 'name_original' => 'Tech', 'slug' => 'tech']);
        $categorised->categories()->attach($category->id);

        $response = $this->actingAs($user)->getJson('/api/saved-items?category=tech');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $categorised->id);
    }

    public function test_filters_by_needs_review(): void
    {
        $user   = User::factory()->create();
        SavedItem::factory()->for($user)->done()->create(['title' => 'Done']);
        $review = SavedItem::factory()->for($user)->create(['title' => 'Needs review', 'analysis_status' => 'needs_review']);

        $response = $this->actingAs($user)->getJson('/api/saved-items?needs_review=1');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $review->id);
    }

    public function test_sorts_by_created_at_asc(): void
    {
        $user  = User::factory()->create();
        $first = SavedItem::factory()->for($user)->create(['title' => 'First', 'created_at' => now()->subMinutes(5)]);
        $last  = SavedItem::factory()->for($user)->create(['title' => 'Last',  'created_at' => now()]);

        $response = $this->actingAs($user)->getJson('/api/saved-items?sort=created_at_asc');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.id', $first->id);
        $response->assertJsonPath('data.1.id', $last->id);
    }

    public function test_sorts_by_created_at_desc_by_default(): void
    {
        $user  = User::factory()->create();
        $first = SavedItem::factory()->for($user)->create(['title' => 'First', 'created_at' => now()->subMinutes(5)]);
        $last  = SavedItem::factory()->for($user)->create(['title' => 'Last',  'created_at' => now()]);

        $response = $this->actingAs($user)->getJson('/api/saved-items');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.id', $last->id);
        $response->assertJsonPath('data.1.id', $first->id);
    }

    public function test_per_page_limits_results(): void
    {
        $user = User::factory()->create();
        SavedItem::factory()->for($user)->count(5)->create();

        $this->actingAs($user)->getJson('/api/saved-items?per_page=2')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_per_page_above_max_returns_422(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/saved-items?per_page=101')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);
    }
}