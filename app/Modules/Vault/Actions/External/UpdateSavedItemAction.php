<?php

namespace App\Modules\Vault\Actions\External;

use App\Modules\Search\Jobs\IndexSavedItemJob;
use App\Modules\Vault\Models\SavedItem;

class UpdateSavedItemAction
{
    public function execute(SavedItem $item, array $data): SavedItem
    {
        $changed = false;

        if (array_key_exists('user_description', $data)) {
            $item->user_description = $data['user_description'];
            $changed = true;
        }

        if (array_key_exists('user_keywords', $data)) {
            $item->user_keywords = $data['user_keywords'];
            $changed = true;
        }

        if ($changed) {
            // Force re-embedding on next index pass
            $item->embedding = null;
            $item->index_status = 'pending';
            $item->save();

            dispatch(new IndexSavedItemJob($item));
        }

        return $item;
    }
}