<?php

namespace App\Modules\Search\DTO;

final readonly class SearchQueryDTO
{
    public function __construct(
        private string $query,
        private int $userId,
        private int $page,
        private int $perPage,
        private ?array $embedding = null,
        private bool $excludeNeedsReview = false,
    ) {}

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getEmbedding(): ?array
    {
        return $this->embedding;
    }

    public function getExcludeNeedsReview(): bool
    {
        return $this->excludeNeedsReview;
    }
}
