<?php

namespace App\Modules\Search\Services;

final readonly class TranslationResult
{
    public function __construct(
        public readonly string $detectedLanguage,
        public readonly string $translatedQuery,
    ) {}
}
