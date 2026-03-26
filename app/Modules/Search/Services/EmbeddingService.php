<?php

namespace App\Modules\Search\Services;

use App\Modules\Vault\Models\SavedItem;
use Laravel\Ai\Embeddings;

class EmbeddingService
{
    public const int DIMENSIONS = 3072;

    public function buildText(SavedItem $item): string
    {
        $userKeywords = ($item->user_keywords_en ?? $item->user_keywords)
            ? implode(', ', $item->user_keywords_en ?? $item->user_keywords)
            : null;

        $parts = array_filter([
            $item->user_description_en ?? $item->user_description,
            $userKeywords,
            $item->title,
            $item->summary,
            implode(', ', $item->analysis_payload['keyphrases'] ?? []),
            implode(', ', $item->tags->pluck('name')->all()),
            implode(', ', $item->categories->pluck('name')->all()),
        ]);

        return implode('. ', $parts);
    }

    public function generate(string $text): array
    {
        $response = Embeddings::for([$text])
            ->dimensions(self::DIMENSIONS)
            ->generate();

        return $response->embeddings[0];
    }
}
