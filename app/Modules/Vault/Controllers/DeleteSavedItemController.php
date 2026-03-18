<?php

namespace App\Modules\Vault\Controllers;

use App\Modules\Search\Jobs\IndexSavedItemJob;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteSavedItemController
{
    public function __invoke(Request $request, int $id): JsonResponse
    {
        $item = SavedItem::where('user_id', $request->user()->id)->findOrFail($id);

        $item->delete();

        // IndexSavedItemJob checks deleted_at and removes the document from OpenSearch
        dispatch(new IndexSavedItemJob($item));

        return response()->json(null, 204);
    }
}