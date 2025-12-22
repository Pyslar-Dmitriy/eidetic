<?php

namespace App\Modules\Save\Resources;

use BackedEnum;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Request;

class TextResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->type;
        $renderMode = $this->render_mode;

        return [
            'id'          => $this->id,
            'user_id'     => $this->user_id,
            'type'        => $type instanceof BackedEnum ? $type->value : (string) $type,
            'render_mode' => $renderMode instanceof BackedEnum ? $renderMode->value : (string) $renderMode,
            'size'        => $this->size,
            'content'     => $this->content,
            'created_at'  => $this->created_at?->toISOString(),
            'updated_at'  => $this->updated_at?->toISOString(),
        ];
    }
}
