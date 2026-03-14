<?php

namespace App\Modules\Search\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

#[Provider(Lab::OpenAI)]
class QueryTranslationAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function instructions(): string
    {
        return implode("\n", [
            'Detect the language of the given search query and translate it to English.',
            'Set the detected language as an ISO 639-1 code (e.g. "fr", "ru", "de") in the language field.',
            'Set the English translation in the translated field.',
            'If the query is already in English, set language to "en" and translated to the original text unchanged.',
            'Preserve the search intent — do not paraphrase or expand the query.',
            'The response is strictly according to JSON Schema, without comments and without additional text.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'language'   => $schema->string()->min(2)->max(2)->pattern('^[a-z]{2}$')->required(),
            'translated' => $schema->string()->min(1)->max(512)->required(),
        ];
    }
}
