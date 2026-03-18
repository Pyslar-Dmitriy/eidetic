<?php

namespace Tests\Feature\Vault;

use App\Modules\Auth\Models\User;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GetSavedItemStatusTest extends TestCase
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
            'analysis_status' => 'pending',
            'index_status'    => 'pending',
        ], $overrides));
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/saved-items/1/status')->assertStatus(401);
    }

    public function test_returns_status_fields(): void
    {
        $user = $this->makeUser();
        $item = $this->makeSavedItem($user, [
            'analysis_status' => 'done',
            'index_status'    => 'indexed',
        ]);

        $response = $this->actingAs($user)->getJson("/api/saved-items/{$item->id}/status");

        $response->assertStatus(200);
        $response->assertJsonPath('id', $item->id);
        $response->assertJsonPath('analysis_status', 'done');
        $response->assertJsonPath('index_status', 'indexed');
        $response->assertJsonStructure(['id', 'analysis_status', 'index_status', 'analyzed_at', 'indexed_at']);
    }

    public function test_analyzed_at_and_indexed_at_are_null_when_not_set(): void
    {
        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $response = $this->actingAs($user)->getJson("/api/saved-items/{$item->id}/status");

        $response->assertStatus(200);
        $response->assertJsonPath('analyzed_at', null);
        $response->assertJsonPath('indexed_at', null);
    }

    public function test_returns_404_for_nonexistent_item(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->getJson('/api/saved-items/99999/status')->assertStatus(404);
    }

    public function test_returns_404_for_another_users_item(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $item  = $this->makeSavedItem($owner);

        $this->actingAs($other)->getJson("/api/saved-items/{$item->id}/status")->assertStatus(404);
    }
}