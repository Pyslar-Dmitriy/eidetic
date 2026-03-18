<?php

namespace App\Modules\Vault\Controllers;

use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Requests\ListSavedItemsRequest;
use App\Modules\Vault\Resources\SavedItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListSavedItemsController
{
    public function __invoke(ListSavedItemsRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = SavedItem::query()
            ->where('user_id', $user->id)
            ->with(['tags:id,slug', 'categories:id,slug']);

        if ($type = $request->input('type')) {
            $query->where('source_type', $type);
        }

        if ($tag = $request->input('tag')) {
            $query->whereHas('tags', fn ($q) => $q->where('slug', $tag)->where('user_id', $user->id));
        }

        if ($category = $request->input('category')) {
            $query->whereHas('categories', fn ($q) => $q->where('slug', $category)->where('user_id', $user->id));
        }

        if ($request->boolean('needs_review', false)) {
            $query->where('analysis_status', 'needs_review');
        }

        $sort = $request->input('sort', 'created_at_desc');
        $direction = $sort === 'created_at_asc' ? 'asc' : 'desc';
        $query->orderBy('created_at', $direction);

        $perPage = (int) $request->input('per_page', 20);

        return SavedItemResource::collection($query->paginate($perPage));
    }
}