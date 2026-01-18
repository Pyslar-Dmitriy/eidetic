<?php

namespace App\Modules\Extractor\DTO;

final readonly class AnalysisReport
{
    public function __construct(
        public string $summary,
        public string $language,
        public array $categories,
        public array $tags,
        public bool $needsReview,
    ) {}

    public static function fromArray(array $analysisReport): AnalysisReport
    {
        return new self(
            $analysisReport['summary'],
            $analysisReport['language'],
            $analysisReport['categories'],
            $analysisReport['tags'],
            $analysisReport['needs_review'],
        );
    }

    public function toArray(): array
    {
        return [
            'summary' => $this->summary,
            'language' => $this->language,
            'categories' => $this->categories,
            'tags' => $this->tags,
            'needs_review' => $this->needsReview,
        ];
    }
}
