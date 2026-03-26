<?php

namespace App\Modules\Extractor\Services;

use DeepL\Translator;

class DeepLTranslationService implements TranslationService
{
    public function __construct(private readonly Translator $client) {}

    public function translateToEnglish(string $text): string
    {
        $result = $this->client->translateText($text, null, 'EN-US');

        return $result->text;
    }

    public function translateManyToEnglish(array $texts): array
    {
        if (empty($texts)) {
            return [];
        }

        $results = $this->client->translateText($texts, null, 'EN-US');

        return array_map(static fn ($r) => $r->text, $results);
    }
}