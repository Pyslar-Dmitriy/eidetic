<?php

namespace App\Modules\Save\Controllers;

use App\Modules\Save\Enums\ContentType;
use App\Modules\Save\Enums\RenderMode;
use App\Modules\Save\Models\Text;
use App\Modules\Save\Requests\SaveTextRequest;
use App\Modules\Save\Resources\TextResource;
use Illuminate\Http\JsonResponse;

class SaveTextController
{
    //TODO AI analysis
    public function __invoke(SaveTextRequest $request): JsonResponse
    {
        $data = $request->validated();

        $type = ContentType::from($data['content_type']);

        $renderMode = $this->defaultRenderModeForType($type);

        $text = Text::create([
            'user_id'      => $request->user()->id,
            'content'      => $data['content'],
            'type'         => $type,
            'render_mode'  => $renderMode,
        ]);

        return (new TextResource($text))
            ->response()
            ->setStatusCode(201);
    }

    private function defaultRenderModeForType(ContentType $type): RenderMode
    {
        return match ($type) {
            ContentType::RICH => RenderMode::RICH,
            default => RenderMode::SAFE,
        };
    }
}
