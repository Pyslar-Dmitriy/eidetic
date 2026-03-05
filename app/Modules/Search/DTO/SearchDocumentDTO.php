<?php

namespace App\Modules\Search\DTO;

use App\Modules\Vault\Models\SavedItem;

final readonly class SearchDocumentDTO
{
    public function __construct(private SavedItem $savedItem)
    {
    }

    public function toArray(): array
    {
        $item = $this->savedItem;
        $item->loadMissing(['tags:id,slug', 'categories:id,slug', 'source:id,content']);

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

            'tags' => $item->tags->pluck('slug')->values()->all(),
            'categories' => $item->categories->pluck('slug')->values()->all(),

            'created_at' => $item->created_at?->toAtomString(),
            'updated_at' => $item->updated_at?->toAtomString(),
        ];
    }
}
