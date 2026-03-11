<?php

namespace App\Modules\Extractor\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;

#[Provider(Lab::OpenAI)]
class ContentAnalysisAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function __construct(
        private readonly array $knownCategories = [],
        private readonly array $knownTags = [],
    ) {}

    public function instructions(): string
    {
        $rules = [
            'Determine the language of the content and set it in the language field in ISO 639-1 format.',
            'Return a short excerpt (1-3 sentences) with the main meaning in the original language of the content and set it in the summary_original field.',
            'Same excerpt but in english set in the summary field.',
            'Select 1-5 categories that best describe what this content relates to.',
            'Also define up to 10 tags that are meaningful and suitable for searching this content.',
            'If the content is illegible/lacks information, set needs_review=true and lower confidence.',
            'Generate a title in the language of the content that is concise and descriptive and set it in the title_original field.',
            'Same title but in english set in the title field.',
            'Provide 5–15 keyphrases from the content (names, terms, places, products). Use original language.',
            'Do not guess unknown specifics (names, dates, locations). If not clearly present, omit them or set needs_review=true.',
        ];

        if (! empty($this->knownCategories)) {
            $rules[] = sprintf('Use categories from the list as much as possible: %s.', implode(', ', $this->knownCategories));
            $rules[] = 'If categories list has no relevant categories, come up with your own categories.';
        }

        if (! empty($this->knownTags)) {
            $rules[] = sprintf('Use tags from the list as much as possible: %s.', implode(', ', $this->knownTags));
            $rules[] = 'If tags list has no relevant tags, come up with your own tags.';
        }

        $rules[] = 'The response is strictly according to JSON Schema, without comments and without additional text.';

        return implode("\n", $rules);
    }

    public function schema(JsonSchema $schema): array
    {
        $categoryItem = $schema->object([
            'name' => $schema->string()->min(1)->max(64)->required(),
            'name_original' => $schema->string()->min(1)->max(64)->required(),
            'confidence' => $schema->number()->min(0)->max(1)->required(),
        ])->withoutAdditionalProperties();

        $tagItem = $schema->object([
            'name' => $schema->string()->min(1)->max(48)->required(),
            'name_original' => $schema->string()->min(1)->max(48)->required(),
            'confidence' => $schema->number()->min(0)->max(1)->required(),
        ])->withoutAdditionalProperties();

        return [
            'title' => $schema->string()->min(1)->max(255)->required(),
            'title_original' => $schema->string()->min(1)->max(255)->required(),
            'summary' => $schema->string()->min(1)->max(800)->required(),
            'summary_original' => $schema->string()->min(1)->max(800)->required(),
            'language' => $schema->string()->min(2)->max(2)->pattern('^[a-z]{2}$')->required(),
            'categories' => $schema->array()->items($categoryItem)->max(5)->required(),
            'tags' => $schema->array()->items($tagItem)->max(10)->required(),
            'keyphrases' => $schema->array()->items($schema->string()->max(80))->max(15)->required(),
            'needs_review' => $schema->boolean()->required(),
        ];
    }
}
