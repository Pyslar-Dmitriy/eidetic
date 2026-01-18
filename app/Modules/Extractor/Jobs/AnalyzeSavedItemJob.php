<?php

namespace App\Modules\Extractor\Jobs;

use App\Modules\Extractor\Services\LLMService;
use App\Modules\Save\Enums\AnalysisStatus;
use App\Modules\Save\Models\Category;
use App\Modules\Save\Models\SavedItem;
use App\Modules\Save\Models\Tag;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AnalyzeSavedItemJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private SavedItem $savedItem)
    {
    }

    public function handle(LLMService $LLMService): void
    {
        $savedItem = $this->savedItem;
        $savedItem->update(['analysis_status' => AnalysisStatus::PROCESSING]);

        DB::beginTransaction();
        try {
            $report = $LLMService->analyze($savedItem);

            $savedItem->summary = $report->summary;

            foreach ($report->categories as $categoryArray) {
                //TODO consider confidence
                $slug = Str::slug($categoryArray['name']);
                $category = Category::firstOrCreate(['slug' => $slug, 'user_id' => $savedItem->user->getKey()], ['name' => $categoryArray['name']]);
                $savedItem->categories()->attach($category->id);
            }

            foreach ($report->tags as $tagArray) {
                //TODO consider confidence
                $slug = Str::slug($tagArray['name']);
                $tag = Tag::firstOrCreate(['slug' => $slug, 'user_id' => $savedItem->user->getKey()], ['name' => $tagArray['name']]);
                $savedItem->tags()->attach($tag->id);
            }

            $savedItem->analysis_status = $report->needsReview ? AnalysisStatus::NEEDS_REVIEW : AnalysisStatus::DONE;
            $savedItem->save();
            DB::commit();
        } catch (Exception $exception) {
            Log::error($exception->getMessage());
            DB::rollBack();
            $savedItem->update(['analysis_status' => AnalysisStatus::FAILED]);

            return;
        }
    }
}
