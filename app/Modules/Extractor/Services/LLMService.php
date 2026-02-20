<?php

namespace App\Modules\Extractor\Services;

use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Vault\Enums\SourceType;
use App\Modules\Vault\Models\SavedItem;

abstract class LLMService
{
    public function analyze(SavedItem $item): AnalysisReport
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
