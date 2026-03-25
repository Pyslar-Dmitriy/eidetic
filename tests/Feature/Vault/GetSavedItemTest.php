<?php

namespace Tests\Feature\Vault;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetSavedItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/saved-items/1')->assertStatus(401);
    }

    public function test_returns_own_item_with_full_detail(): void
    {
        $user = User::factory()->create();
        $item = SavedItem::factory()->for($user)->done()->create([
            'title'            => 'My Article',
            'summary'          => 'A great summary',
            'user_description' => 'Personal notes',
            'user_keywords'    => ['php', 'laravel'],
        ]);

        $response = $this->actingAs($user)->getJson("/api/saved-items/{$item->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $item->id);
        $response->assertJsonPath('data.title', 'My Article');
        $response->assertJsonPath('data.summary', 'A great summary');
        $response->assertJsonPath('data.user_description', 'Personal notes');
        $response->assertJsonPath('data.user_keywords', ['php', 'laravel']);
        $response->assertJsonPath('data.analysis_status', 'done');
    }

    public function test_response_includes_tags_and_categories_keys(): void
    {
        $user = User::factory()->create();
        $item = SavedItem::factory()->for($user)->create();

        $this->actingAs($user)->getJson("/api/saved-items/{$item->id}")
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['tags', 'categories']]);
    }

    public function test_returns_404_for_nonexistent_item(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->getJson('/api/saved-items/99999')->assertStatus(404);
    }

    public function test_returns_404_for_another_users_item(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $item  = SavedItem::factory()->for($owner)->create();

        $this->actingAs($other)->getJson("/api/saved-items/{$item->id}")->assertStatus(404);
    }
}