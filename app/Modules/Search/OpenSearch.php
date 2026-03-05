<?php

namespace App\Modules\Search;

use App\Modules\Search\DTO\SearchDocumentDTO;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Support\Facades\Config;
use OpenSearch\Client;

class OpenSearch implements SearchEngineInterface
{
    private $index;

    public function __construct(private Client $client)
    {
        $this->index = Config::string('opensearch.index');
    }

    public function createIndex(): void
    {
        $this->client->indices()->create([
            'index' => $this->index,
        ]);
    }

    public function createDocument(SavedItem $item): void
    {
        $this->client->create([
            'index' => $this->index,
            'id' => $item->getKey(),
            'body' => (new SearchDocumentDTO($item))->toArray(),
            'routing' => $item->user_id,
            'refresh' => false,
        ]);
    }

    public function updateDocument()
    {
        // TODO: Implement updateDocument() method.
    }

    public function deleteDocument(int $id): void
    {
        $this->client->delete([
            'index' => $this->index,
            'id' => $id,
        ]);
    }

    public function search()
    {
        // TODO: Implement search() method.
    }

    public function getDocumentById($documentId)
    {
        // TODO: Implement getDocumentById() method.
    }
}
