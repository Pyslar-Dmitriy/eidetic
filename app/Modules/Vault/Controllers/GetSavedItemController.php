<?php

namespace App\Modules\Vault\Controllers;

use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Resources\SavedItemResource;
use Illuminate\Http\Request;

class GetSavedItemController
{
    public function __invoke(Request $request, int $id): SavedItemResource
    {
        $item = SavedItem::where('user_id', $request->user()->id)
            ->with(['tags', 'categories', 'source'])
            ->findOrFail($id);

        return new SavedItemResource($item);
    }
}