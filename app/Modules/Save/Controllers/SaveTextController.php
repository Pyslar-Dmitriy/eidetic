<?php

namespace App\Modules\Save\Controllers;

use App\Modules\Extractor\Jobs\AnalyzeSavedItemJob;
use App\Modules\Save\Enums\AnalysisStatus;
use App\Modules\Save\Enums\ContentType;
use App\Modules\Save\Enums\RenderMode;
use App\Modules\Save\Enums\SourceType;
use App\Modules\Save\Models\SavedItem;
use App\Modules\Save\Models\Text;
use App\Modules\Save\Requests\SaveTextRequest;
use App\Modules\Save\Resources\SavedItemResource;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SaveTextController
{
    //TODO AI analysis
    /**
     * @throws Exception
     */
    public function __invoke(SaveTextRequest $request): JsonResponse
    {
        $data = $request->validated();

        $type = ContentType::from($data['content_type']);

        $renderMode = $this->defaultRenderModeForType($type);

        DB::beginTransaction();
        try {
            $text = Text::create([
                'user_id'      => $request->user()->id,
                'content'      => $data['content'],
                'type'         => $type,
                'render_mode'  => $renderMode,
            ]);

            $contentHash = hash('sha256', $text->content);

            $savedItem = SavedItem::firstOrCreate(
                [
                    'user_id'      => $request->user()->id,
                    'source_type'  => SourceType::TEXT->value,
                    'source_id'    => $text->id,
                ],
                [
                    'title'        => $data['title'] ?? null,
                    'url'          => $data['pageUrl'] ?? null,
                    'content_hash' => $contentHash,
                    'analysis_status' => AnalysisStatus::PENDING->value,
                ]
            );
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
        DB::commit();
        AnalyzeSavedItemJob::dispatch($savedItem);

        return (new SavedItemResource($savedItem->load(['tags', 'categories', 'source'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    private function defaultRenderModeForType(ContentType $type): RenderMode
    {
        return match ($type) {
            ContentType::RICH => RenderMode::RICH,
            default => RenderMode::SAFE,
        };
    }
}
