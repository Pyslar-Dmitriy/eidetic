<?php

namespace App\Modules\Search\DTO;

use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Support\Facades\Config;

final readonly class SearchDocumentDTO
{
    public function __construct(private SavedItem $savedItem) {}

    public function toArray(): array
    {
        $item = $this->savedItem;
        $item->loadMissing(['tags:id,slug,name,name_original', 'categories:id,slug,name,name_original', 'source:id,content']);

        $payload = $item->analysis_payload ?? [];
        $minConfidence = Config::float('opensearch.min_confidence', 0.6);

        [$tagNames, $tagNamesOriginal] = $this->filteredNames(
            $payload['tags'] ?? null,
            $item->tags->map(fn ($t) => ['name' => $t->name, 'name_original' => $t->name_original])->all(),
            $minConfidence,
        );

        [$categoryNames, $categoryNamesOriginal] = $this->filteredNames(
            $payload['categories'] ?? null,
            $item->categories->map(fn ($c) => ['name' => $c->name, 'name_original' => $c->name_original])->all(),
            $minConfidence,
        );

        return [
            'id' => $item->id,
            'user_id' => $item->user_id,
            'source_type' => $item->source_type,
            'source_id' => $item->source_id,

            'title' => $item->title,
            'title_original' => $item->title_original,
            'summary' => $item->summary,
            'summary_original' => $item->summary_original,

            'language_original' => $item->language_original,
            'url' => $item->url,

            'content_hash' => $item->content_hash,
            'content' => $item->source?->content ? mb_substr($item->source->content, 0, 50000) : null,

            'keyphrases' => $payload['keyphrases'] ?? [],
            'tag_names' => $tagNames,
            'tag_names_original' => $tagNamesOriginal,
            'category_names' => $categoryNames,
            'category_names_original' => $categoryNamesOriginal,

            'tags' => $item->tags->pluck('slug')->values()->all(),
            'categories' => $item->categories->pluck('slug')->values()->all(),

            'user_description' => $item->user_description,
            'user_description_en' => $item->user_description_en,
            'user_keywords' => $item->user_keywords,
            'user_keywords_en' => $item->user_keywords_en,

            'needs_review' => $item->analysis_status === AnalysisStatus::NEEDS_REVIEW,

            'embedding' => $item->embedding,

            'created_at' => $item->created_at?->toAtomString(),
            'updated_at' => $item->updated_at?->toAtomString(),
        ];
    }

    /**
     * Returns [names[], names_original[]] filtered by confidence threshold.
     * Falls back to $fallback when the payload array is absent (legacy items without confidence data).
     *
     * @param  array<array{name: string, name_original: string, confidence?: float}>|null  $payloadEntries
     * @param  array<array{name: string, name_original: string}>  $fallback
     */
    private function filteredNames(?array $payloadEntries, array $fallback, float $minConfidence): array
    {
        if ($payloadEntries === null) {
            return [
                array_column($fallback, 'name'),
                array_column($fallback, 'name_original'),
            ];
        }

        $filtered = array_filter(
            $payloadEntries,
            fn ($entry) => ($entry['confidence'] ?? 1.0) >= $minConfidence,
        );

        return [
            array_values(array_column($filtered, 'name')),
            array_values(array_column($filtered, 'name_original')),
        ];
    }
}
