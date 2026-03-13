<?php

namespace App\Modules\Search\DTO;

final readonly class SearchQueryDTO
{
    public function __construct(
        private string $query,
        private int $userId,
        private int $page,
        private int $perPage,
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
}
