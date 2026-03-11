<?php

namespace App\Modules\Extractor\Services;

use App\Modules\Extractor\Agents\ContentAnalysisAgent;
use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Responses\StructuredAgentResponse;

class OpenAIService extends LLMService
{
    protected function analyzeText(SavedItem $item): AnalysisReport
    {
        $knownCategories = $item->user->categories->pluck('name')->toArray();
        $knownTags = $item->user->tags->pluck('name')->toArray();

        /** @var StructuredAgentResponse $response */
        $response = (new ContentAnalysisAgent($knownCategories, $knownTags))
            ->prompt($item->source->content);

        Log::debug('Response array: '.json_encode($response));

        return AnalysisReport::fromArray($response->toArray());
    }

    protected function analyzeImage(SavedItem $item)
    {
        // TODO: Implement analyzeImage() method.
    }
}
