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

    private static int $seq = 0;

    private function makeUser(): User
    {
        return User::create([
            'name'     => 'Test User',
            'email'    => 'test' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    private function makeSavedItem(User $user, array $overrides = []): SavedItem
    {
        return SavedItem::create(array_merge([
            'user_id'         => $user->id,
            'source_type'     => 'text',
            'source_id'       => ++self::$seq,
            'title'           => 'Test Item',
            'analysis_status' => 'done',
        ], $overrides));
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/saved-items')->assertStatus(401);
    }

    public function test_returns_paginated_items_for_authenticated_user(): void
    {
        $user = $this->makeUser();
        $this->makeSavedItem($user, ['title' => 'Item A']);
        $this->makeSavedItem($user, ['title' => 'Item B']);

        $response = $this->actingAs($user)->getJson('/api/saved-items');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    public function test_does_not_return_other_users_items(): void
    {
        $user  = $this->makeUser();
        $other = $this->makeUser();
        $this->makeSavedItem($other, ['title' => 'Other user item']);

        $response = $this->actingAs($user)->getJson('/api/saved-items');

        $response->assertStatus(200);
        $response->assertJsonCount(0, 'data');
    }

    public function test_response_contains_expected_fields(): void
    {
        $user = $this->makeUser();
        $this->makeSavedItem($user, [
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
        $user = $this->makeUser();
        $this->makeSavedItem($user, ['source_type' => 'text',    'title' => 'Text item']);
        $this->makeSavedItem($user, ['source_type' => 'webpage', 'title' => 'Page item']);

        $response = $this->actingAs($user)->getJson('/api/saved-items?type=text');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.source_type', 'text');
    }

    public function test_invalid_type_filter_returns_422(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->getJson('/api/saved-items?type=invalid')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_filters_by_tag_slug(): void
    {
        $user     = $this->makeUser();
        $tagged   = $this->makeSavedItem($user, ['title' => 'Tagged']);
        $this->makeSavedItem($user, ['title' => 'Untagged']);

        $tag = Tag::create(['name' => 'Laravel', 'name_original' => 'Laravel', 'slug' => 'laravel', 'user_id' => $user->id]);
        $tagged->tags()->attach($tag->id);

        $response = $this->actingAs($user)->getJson('/api/saved-items?tag=laravel');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $tagged->id);
    }

    public function test_filters_by_category_slug(): void
    {
        $user          = $this->makeUser();
        $categorised   = $this->makeSavedItem($user, ['title' => 'Categorised']);
        $this->makeSavedItem($user, ['title' => 'Uncategorised']);

        $category = Category::create(['name' => 'Tech', 'name_original' => 'Tech', 'slug' => 'tech', 'user_id' => $user->id]);
        $categorised->categories()->attach($category->id);

        $response = $this->actingAs($user)->getJson('/api/saved-items?category=tech');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $categorised->id);
    }

    public function test_filters_by_needs_review(): void
    {
        $user   = $this->makeUser();
        $this->makeSavedItem($user, ['title' => 'Done',         'analysis_status' => 'done']);
        $review = $this->makeSavedItem($user, ['title' => 'Needs review', 'analysis_status' => 'needs_review']);

        $response = $this->actingAs($user)->getJson('/api/saved-items?needs_review=1');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $review->id);
    }

    public function test_sorts_by_created_at_asc(): void
    {
        $user  = $this->makeUser();
        $first = $this->makeSavedItem($user, ['title' => 'First', 'created_at' => now()->subMinutes(5)]);
        $last  = $this->makeSavedItem($user, ['title' => 'Last',  'created_at' => now()]);

        $response = $this->actingAs($user)->getJson('/api/saved-items?sort=created_at_asc');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.id', $first->id);
        $response->assertJsonPath('data.1.id', $last->id);
    }

    public function test_sorts_by_created_at_desc_by_default(): void
    {
        $user  = $this->makeUser();
        $first = $this->makeSavedItem($user, ['title' => 'First', 'created_at' => now()->subMinutes(5)]);
        $last  = $this->makeSavedItem($user, ['title' => 'Last',  'created_at' => now()]);

        $response = $this->actingAs($user)->getJson('/api/saved-items');

        $response->assertStatus(200);
        $response->assertJsonPath('data.0.id', $last->id);
        $response->assertJsonPath('data.1.id', $first->id);
    }

    public function test_per_page_limits_results(): void
    {
        $user = $this->makeUser();
        foreach (range(1, 5) as $i) {
            $this->makeSavedItem($user, ['title' => "Item {$i}"]);
        }

        $response = $this->actingAs($user)->getJson('/api/saved-items?per_page=2');

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'data');
    }

    public function test_per_page_above_max_returns_422(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->getJson('/api/saved-items?per_page=101')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page']);
    }
}