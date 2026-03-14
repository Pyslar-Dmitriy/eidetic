<?php

namespace App\Modules\Search\Interfaces;

use App\Modules\Search\DTO\SearchQueryDTO;
use App\Modules\Vault\Models\SavedItem;

interface SearchEngineInterface
{
    public function createIndex(): void;

    public function createDocument(SavedItem $item): void;

    public function updateDocument(SavedItem $item): void;

    public function deleteDocument(int $id): void;

    public function search(SearchQueryDTO $query): array;

    public function getDocumentById($documentId);
}
