<?php

namespace Tests\Feature\Vault;

use App\Modules\Auth\Models\User;
use App\Modules\Search\Jobs\IndexSavedItemJob;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DeleteSavedItemTest extends TestCase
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
            'user_id'     => $user->id,
            'source_type' => 'text',
            'source_id'   => ++self::$seq,
            'title'       => 'Test Item',
        ], $overrides));
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->deleteJson('/api/saved-items/1')->assertStatus(401);
    }

    public function test_returns_204_on_successful_delete(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)->deleteJson("/api/saved-items/{$item->id}")->assertStatus(204);
    }

    public function test_soft_deletes_the_item(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)->deleteJson("/api/saved-items/{$item->id}");

        $this->assertSoftDeleted('saved_items', ['id' => $item->id]);
    }

    public function test_deleted_item_not_returned_in_list(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)->deleteJson("/api/saved-items/{$item->id}");

        $response = $this->actingAs($user)->getJson('/api/saved-items');
        $response->assertStatus(200);
        $response->assertJsonCount(0, 'data');
    }

    public function test_deleted_item_returns_404_on_direct_fetch(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)->deleteJson("/api/saved-items/{$item->id}");

        $this->actingAs($user)->getJson("/api/saved-items/{$item->id}")->assertStatus(404);
    }

    public function test_dispatches_index_job_on_delete(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)->deleteJson("/api/saved-items/{$item->id}");

        Queue::assertPushed(IndexSavedItemJob::class);
    }

    public function test_returns_404_for_nonexistent_item(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->deleteJson('/api/saved-items/99999')->assertStatus(404);
    }

    public function test_returns_404_for_another_users_item(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $item  = $this->makeSavedItem($owner);

        $this->actingAs($other)->deleteJson("/api/saved-items/{$item->id}")->assertStatus(404);
    }
}