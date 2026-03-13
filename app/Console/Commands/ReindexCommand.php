<?php

namespace App\Console\Commands;

use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Search\Jobs\IndexSavedItemJob;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Console\Command;
use OpenSearch\Client;

class ReindexCommand extends Command
{
    protected $signature = 'search:reindex {--schema-only : Recreate the index without re-dispatching existing documents}';
    protected $description = 'Drop and recreate the OpenSearch index, then re-dispatch all analyzed items for indexing';

    public function handle(SearchEngineInterface $search, Client $client): int
    {
        $index = config('opensearch.index');

        try {
            $client->indices()->delete(['index' => $index]);
            $this->info("Dropped index: {$index}");
        } catch (\OpenSearch\Common\Exceptions\Missing404Exception) {
            $this->info("Index {$index} did not exist, skipping drop.");
        }

        $search->createIndex();
        $this->info("Created index: {$index}");

        if ($this->option('schema-only')) {
            return self::SUCCESS;
        }

        $count = 0;
        SavedItem::whereNotNull('analyzed_at')->each(function (SavedItem $item) use (&$count) {
            IndexSavedItemJob::dispatch($item);
            $count++;
        });

        $this->info("Dispatched {$count} items for re-indexing.");

        return self::SUCCESS;
    }
}
