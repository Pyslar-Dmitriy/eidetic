<?php

namespace App\Modules\Search\Jobs;

use App\Modules\Search\DTO\SearchDocumentDTO;
use App\Modules\Vault\Actions\External\SearchDocumentIndexedAction;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;
use OpenSearch\Client;

class IndexSavedItemJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private SavedItem $savedItem)
    {
    }

    public function handle(Client $client, SearchDocumentIndexedAction $action): void
    {
        $item = $this->savedItem;
        $index = Config::string('opensearch.index');

        if ($item->deleted_at) {
            $client->delete([
                'index' => $index,
                'id' => $item->getKey(),
            ]);
            return;
        }

        $client->index([
            'index' => $index,
            'id' => $item->getKey(),
            'body' => (new SearchDocumentDTO($item))->toArray(),
            'routing' => $item->user_id,
            'refresh' => false,
        ]);

        $action->execute($item);
    }
}
