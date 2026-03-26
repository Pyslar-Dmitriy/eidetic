<?php

namespace App\Modules\Vault\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SavedItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sourceType = $this->source_type;
        $analysisStatus = $this->analysis_status;

        return [
            'id'      => $this->id,
            'user_id' => $this->user_id,

            'source_type' => $sourceType instanceof \BackedEnum ? $sourceType->value : (string) $sourceType,
            'source_id'   => $this->source_id,

            'title'            => $this->title,
            'title_original'   => $this->title_original,
            'summary'          => $this->summary,
            'summary_original' => $this->summary_original,
            'url'              => $this->url,
            'language_original' => $this->language_original,
            'content_hash'     => $this->content_hash,

            'user_description'    => $this->user_description,
            'user_description_en' => $this->user_description_en,
            'user_keywords'       => $this->user_keywords,
            'user_keywords_en'    => $this->user_keywords_en,

            'analysis_status' => $analysisStatus instanceof \BackedEnum ? $analysisStatus->value : (string) $analysisStatus,
            'index_status'    => $this->index_status,

            'tags'       => $this->whenLoaded('tags', fn () => $this->tags->pluck('slug')->values()),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->pluck('slug')->values()),
            'source'     => $this->whenLoaded('source', fn () => $this->source),

            'analyzed_at' => $this->analyzed_at?->toISOString(),
            'indexed_at'  => $this->indexed_at?->toISOString(),
            'created_at'  => $this->created_at?->toISOString(),
            'updated_at'  => $this->updated_at?->toISOString(),
        ];
    }
}
