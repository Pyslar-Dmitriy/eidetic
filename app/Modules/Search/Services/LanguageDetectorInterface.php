<?php

namespace App\Modules\Search\Services;

interface LanguageDetectorInterface
{
    /**
     * Returns an ISO 639-1 language code if detection is confident, or null if uncertain.
     */
    public function detect(string $text): ?string;
}
