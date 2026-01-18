<?php

namespace App\Modules\Extractor\Services;

use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Save\Enums\SourceType;
use App\Modules\Save\Models\SavedItem;

abstract class LLMService
{
    public  function analyze(SavedItem $item): AnalysisReport
    {
        return match ($item->source_type) {
            SourceType::TEXT => $this->analyzeText($item),
            SourceType::IMAGE => $this->analyzeImage($item),
            default => throw new \Exception('No corresponding analyzer found'),
        };
    }

    protected abstract function analyzeText(SavedItem $item);
    protected abstract function analyzeImage(SavedItem $item);
}
