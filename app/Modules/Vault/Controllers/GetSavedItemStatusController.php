<?php

namespace App\Modules\Vault\Controllers;

use App\Modules\Vault\Models\SavedItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetSavedItemStatusController
{
    public function __invoke(Request $request, int $id): JsonResponse
    {
        $item = SavedItem::where('user_id', $request->user()->id)
            ->select(['id', 'analysis_status', 'index_status', 'analyzed_at', 'indexed_at'])
            ->findOrFail($id);

        return response()->json([
            'id'              => $item->id,
            'analysis_status' => $item->analysis_status instanceof \BackedEnum
                ? $item->analysis_status->value
                : (string) $item->analysis_status,
            'index_status'    => $item->index_status,
            'analyzed_at'     => $item->analyzed_at?->toISOString(),
            'indexed_at'      => $item->indexed_at?->toISOString(),
        ]);
    }
}