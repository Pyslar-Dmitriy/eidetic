<?php

namespace Tests\Feature\Vault;

use App\Modules\Auth\Models\User;
use App\Modules\Search\Jobs\IndexSavedItemJob;
use App\Modules\Vault\Models\SavedItem;
use DeepL\TextResult;
use DeepL\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UpdateSavedItemEndpointTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Re-bind the DeepL Translator singleton so no real HTTP calls are made.
        $translatorMock = $this->createMock(Translator::class);
        $translatorMock->method('translateText')
            ->willReturnCallback(function ($texts) {
                if (is_array($texts)) {
                    return array_map(fn ($t) => new TextResult($t, 'en', 0), $texts);
                }
                return new TextResult($texts, 'en', 0);
            });
        $this->app->singleton(Translator::class, fn () => $translatorMock);
    }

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
            'user_id'      => $user->id,
            'source_type'  => 'text',
            'source_id'    => ++self::$seq,
            'title'        => 'Test Item',
            'embedding'    => array_fill(0, 3072, 0.1),
            'index_status' => 'indexed',
        ], $overrides));
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->patchJson('/api/saved-items/1', [])->assertStatus(401);
    }

    public function test_updates_user_description(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $response = $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_description' => 'My notes',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user_description', 'My notes');
        $this->assertDatabaseHas('saved_items', ['id' => $item->id, 'user_description' => 'My notes']);
    }

    public function test_updates_user_keywords(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $response = $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_keywords' => ['php', 'laravel'],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user_keywords', ['php', 'laravel']);
    }

    public function test_can_update_both_fields_at_once(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $response = $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_description' => 'Notes',
            'user_keywords'    => ['tag1'],
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user_description', 'Notes');
        $response->assertJsonPath('data.user_keywords', ['tag1']);
    }

    public function test_can_clear_fields_with_null(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user, [
            'user_description' => 'Old desc',
            'user_keywords'    => ['old'],
        ]);

        $response = $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_description' => null,
            'user_keywords'    => null,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.user_description', null);
        $response->assertJsonPath('data.user_keywords', null);
    }

    public function test_dispatches_index_job_on_update(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_description' => 'Changed',
        ]);

        Queue::assertPushed(IndexSavedItemJob::class);
    }

    public function test_nullifies_embedding_on_update(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user, ['embedding' => array_fill(0, 3072, 0.5)]);

        $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_description' => 'Changed',
        ]);

        $this->assertNull($item->fresh()->embedding);
    }

    public function test_user_keywords_must_be_array(): void
    {
        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)
            ->patchJson("/api/saved-items/{$item->id}", ['user_keywords' => 'not-an-array'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user_keywords']);
    }

    public function test_each_keyword_must_be_a_string(): void
    {
        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $this->actingAs($user)
            ->patchJson("/api/saved-items/{$item->id}", ['user_keywords' => [123, true]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user_keywords.0']);
    }

    public function test_returns_404_for_nonexistent_item(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->patchJson('/api/saved-items/99999', ['user_description' => 'x'])
            ->assertStatus(404);
    }

    public function test_returns_404_for_another_users_item(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $item  = $this->makeSavedItem($owner);

        $this->actingAs($other)
            ->patchJson("/api/saved-items/{$item->id}", ['user_description' => 'x'])
            ->assertStatus(404);
    }

    public function test_response_includes_tags_and_categories(): void
    {
        Queue::fake();

        $user = $this->makeUser();
        $item = $this->makeSavedItem($user);

        $response = $this->actingAs($user)->patchJson("/api/saved-items/{$item->id}", [
            'user_description' => 'Notes',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['tags', 'categories', 'source']]);
    }
}