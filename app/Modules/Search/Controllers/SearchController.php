<?php

namespace App\Modules\Search\Controllers;

use App\Modules\Search\DTO\SearchQueryDTO;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Search\Requests\SearchRequest;
use App\Modules\Search\Services\EmbeddingService;
use App\Modules\Search\Services\QueryTranslationService;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Resources\SavedItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

class SearchController
{
    public function __construct(
        private SearchEngineInterface $searchEngine,
        private QueryTranslationService $translationService,
        private EmbeddingService $embeddingService,
    ) {}

    public function __invoke(SearchRequest $request): AnonymousResourceCollection
    {
        $rawDto = $request->getDTO();

        $translation = $this->translationService->translate($rawDto->getQuery());

        $embedding = null;
        try {
            $embedding = $this->embeddingService->generate($translation->translatedQuery);
        } catch (\Throwable $e) {
            report($e);
        }

        $dto = new SearchQueryDTO(
            query: $translation->translatedQuery,
            userId: $rawDto->getUserId(),
            page: $rawDto->getPage(),
            perPage: $rawDto->getPerPage(),
            embedding: $embedding,
        );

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

        return SavedItemResource::collection($paginator)
            ->additional(['detected_language' => $translation->detectedLanguage]);
    }
}
