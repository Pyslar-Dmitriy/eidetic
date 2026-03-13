<?php

namespace App\Modules\Search\Controllers;

use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Search\Requests\SearchRequest;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Resources\SavedItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchController
{
    public function __construct(private SearchEngineInterface $searchEngine) {}

    public function __invoke(SearchRequest $request): AnonymousResourceCollection
    {
        $dto = $request->getDTO();

        $result = $this->searchEngine->search($dto);
        $ids = $result['ids'];
        $total = $result['total'];

        $items = SavedItem::whereIn('id', $ids)
            ->with(['tags', 'categories'])
            ->get()
            ->sortBy(fn ($item) => array_search($item->id, $ids))
            ->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $total,
            $dto->getPerPage(),
            $dto->getPage(),
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return SavedItemResource::collection($paginator);
    }
}
