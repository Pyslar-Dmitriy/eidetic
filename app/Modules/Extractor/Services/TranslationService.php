<?php

namespace App\Modules\Extractor\Services;

interface TranslationService
{
    /**
     * Translate a single text to English. Returns the text unchanged if already English.
     */
    public function translateToEnglish(string $text): string;

    /**
     * Translate multiple texts to English in a single API call.
     * Returns translated strings in the same order as the input.
     */
    public function translateManyToEnglish(array $texts): array;
}