<?php

namespace App\Modules\Vault\Actions\Internal;

use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Vault\Enums\AnalysisStatus;
use App\Modules\Vault\Models\Category;
use App\Modules\Vault\Models\SavedItem;
use App\Modules\Vault\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final readonly class UpdateSavedItemWithReportData
{
    public function execute(SavedItem $savedItem, AnalysisReport $report): void
    {
        $savedItem->title = $report->getTitle();
        $savedItem->title_original = $report->getTitleOriginal();
        $savedItem->summary = $report->getSummary();
        $savedItem->summary_original = $report->getSummaryOriginal();
        $savedItem->language_original = $report->getLanguage();
        $savedItem->analysis_payload = $report->getAnalysisPayload();
        $savedItem->analyzed_at = Carbon::now();
        $savedItem->analysis_status = $report->getNeedsReview() ? AnalysisStatus::NEEDS_REVIEW : AnalysisStatus::DONE;

        $this->attachCategories($savedItem, $report);
        $this->attachTags($savedItem, $report);

        $savedItem->save();
    }

    private function attachCategories(SavedItem $savedItem, AnalysisReport $report): void
    {
        $categories = $report->getCategories();
        foreach ($categories as $categoryArray) {
            //TODO consider confidence
            $slug = Str::slug($categoryArray['name']);
            $category = Category::firstOrCreate(
                ['name' => $categoryArray['name'], 'user_id' => $savedItem->user->getKey()],
                [
                    'slug' => $slug,
                    'name_original' => $categoryArray['name_original'],
                    'language_original' => $report->getLanguage(),
                ]
            );
            $savedItem->categories()->attach($category->id);
        }
    }

    private function attachTags(SavedItem $savedItem, AnalysisReport $report): void
    {
        $tags = $report->getTags();
        foreach ($tags as $tagArray) {
            //TODO consider confidence
            $slug = Str::slug($tagArray['name']);
            $tag = Tag::firstOrCreate(
                ['name' => $tagArray['name'], 'user_id' => $savedItem->user->getKey()],
                [
                    'slug' => $slug,
                    'name_original' => $tagArray['name_original'],
                    'language_original' => $report->getLanguage(),
                ]
            );
            $savedItem->tags()->attach($tag->id);
        }
    }
}
