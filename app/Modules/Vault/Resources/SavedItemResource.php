<?php

namespace App\Modules\Vault\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;

class SavedItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sourceType = $this->source_type;
        $analysisStatus = $this->analysis_status;

        //TODO Actualize, according to the latest state
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,

            'source_type' => $sourceType instanceof \BackedEnum ? $sourceType->value : (string) $sourceType,
            'source_id' => $this->source_id,

            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'url' => $this->url,
            'content_hash' => $this->content_hash,

            'analysis_status' => $analysisStatus,

            'tags' => $this->whenLoaded('tags', fn() => $this->tags->pluck('slug')->values()),
            'categories' => $this->whenLoaded('categories', fn() => $this->categories->pluck('slug')->values()),

            'source' => $this->whenLoaded('source', fn() => $this->source),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
