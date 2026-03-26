<?php

namespace Tests\Feature\Vault;

use App\Modules\Auth\Models\User;
use App\Modules\Extractor\Services\TranslationService;
use App\Modules\Search\Jobs\IndexSavedItemJob;
use App\Modules\Vault\Actions\External\UpdateSavedItemAction;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UpdateSavedItemActionTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 0;

    private function makeTranslation(): TranslationService
    {
        $mock = $this->createMock(TranslationService::class);
        $mock->method('translateToEnglish')->willReturnArgument(0);
        $mock->method('translateManyToEnglish')->willReturnArgument(0);

        return $mock;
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

    public function test_updates_user_description(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $result = $action->execute($item, ['user_description' => 'New description']);

        $this->assertSame('New description', $result->user_description);
        $this->assertDatabaseHas('saved_items', [
            'id'               => $item->id,
            'user_description' => 'New description',
        ]);
    }

    public function test_updates_user_keywords(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $result = $action->execute($item, ['user_keywords' => ['kw1', 'kw2']]);

        $this->assertSame(['kw1', 'kw2'], $result->user_keywords);
        $this->assertDatabaseHas('saved_items', ['id' => $item->id]);
        $fresh = $item->fresh();
        $this->assertSame(['kw1', 'kw2'], $fresh->user_keywords);
    }

    public function test_nullifies_embedding_on_change(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user, ['embedding' => array_fill(0, 3072, 0.5)]);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $action->execute($item, ['user_description' => 'Changed']);

        $this->assertNull($item->fresh()->embedding);
    }

    public function test_resets_index_status_to_pending_on_change(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user, ['index_status' => 'indexed']);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $action->execute($item, ['user_description' => 'Changed']);

        $this->assertSame('pending', $item->fresh()->index_status);
    }

    public function test_dispatches_index_job_on_change(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $action->execute($item, ['user_description' => 'Changed']);

        Queue::assertPushed(IndexSavedItemJob::class);
    }

    public function test_does_not_dispatch_job_when_no_recognized_fields_given(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $action->execute($item, []);

        Queue::assertNothingPushed();
    }

    public function test_accepts_null_to_clear_user_description(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user, ['user_description' => 'Old desc']);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $result = $action->execute($item, ['user_description' => null]);

        $this->assertNull($result->fresh()->user_description);
    }

    public function test_accepts_null_to_clear_user_keywords(): void
    {
        Queue::fake();

        $user   = $this->makeUser();
        $item   = $this->makeSavedItem($user, ['user_keywords' => ['old']]);
        $action = new UpdateSavedItemAction($this->makeTranslation());

        $result = $action->execute($item, ['user_keywords' => null]);

        $this->assertNull($result->fresh()->user_keywords);
    }
}