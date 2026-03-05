<?php

namespace App\Modules\Vault\Actions\External;

use App\Modules\Vault\Models\SavedItem;

final readonly class SearchDocumentIndexedAction
{
    public function execute(SavedItem $savedItem): SavedItem
    {
        $savedItem->forceFill([
            'index_status' => 'indexed',
            'indexed_at' => now(),
            'index_error' => null,
        ])->save();

        return $savedItem;
    }
}
