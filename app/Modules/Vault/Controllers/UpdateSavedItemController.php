<?php

namespace App\Modules\Vault\Controllers;

use App\Modules\Vault\Actions\External\UpdateSavedItemAction;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Requests\UpdateSavedItemRequest;
use App\Modules\Vault\Resources\SavedItemResource;

class UpdateSavedItemController
{
    public function __invoke(UpdateSavedItemRequest $request, int $id, UpdateSavedItemAction $action): SavedItemResource
    {
        $item = SavedItem::where('user_id', $request->user()->id)->findOrFail($id);

        $item = $action->execute($item, $request->only(['user_description', 'user_keywords']));

        $item->load(['tags', 'categories', 'source']);

        return new SavedItemResource($item);
    }
}
