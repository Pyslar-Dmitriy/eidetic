<?php

namespace App\Modules\Extractor\DTO;

use App\Modules\Vault\Models\SavedItem;

final readonly class AnalysisReport
{
    private SavedItem $savedItem;

    public function __construct(
        private string $title,
        private string $title_original,
        private string $summary,
        private string $summary_original,
        private string $language,
        private array $categories,
        private array $tags,
        private array $keyphrases,
        private bool $needsReview,
        private array $analysisPayload,
    ) {
    }

    public static function fromArray(array $analysisReport): AnalysisReport
    {
        return new self(
            $analysisReport['title'],
            $analysisReport['title_original'],
            $analysisReport['summary'],
            $analysisReport['summary_original'],
            $analysisReport['language'],
            $analysisReport['categories'],
            $analysisReport['tags'],
            $analysisReport['keyphrases'] ?? [],
            $analysisReport['needs_review'],
            $analysisReport,
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'title_original' => $this->title_original,
            'summary' => $this->summary,
            'summary_original' => $this->summary_original,
            'language' => $this->language,
            'categories' => $this->categories,
            'tags' => $this->tags,
            'keyphrases' => $this->keyphrases,
            'needs_review' => $this->needsReview,
            'analysis_payload' => $this->analysisPayload,
        ];
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getTitleOriginal(): string
    {
        return $this->title_original;
    }

    public function getSummary(): string
    {
        return $this->summary;
    }

    public function getSummaryOriginal(): string
    {
        return $this->summary_original;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function getKeyphrases(): array
    {
        return $this->keyphrases;
    }

    public function getNeedsReview(): bool
    {
        return $this->needsReview;
    }

    public function getAnalysisPayload(): array
    {
        return $this->analysisPayload;
    }
}
