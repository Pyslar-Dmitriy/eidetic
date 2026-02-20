<?php

namespace App\Modules\Extractor\Services;

use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Vault\Models\SavedItem;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIService extends LLMService
{
    protected function analyzeText(SavedItem $item): AnalysisReport
    {
        $knownCategories = $item->user->categories->pluck('name')->toArray();
        $knownTags = $item->user->tags->pluck('name')->toArray();
        $instructions = $this->buildInstructions($knownCategories, $knownTags);
        $schema = $this->schema();

        $contentParts[] = ['type' => 'input_text', 'text' => $item->source->content];

        try {

            $responseArray = $this->sendRequest($instructions, $contentParts, $schema);
        } catch (\Throwable $exception) {
            dd($exception->getMessage());
        }

        Log::debug('Response array: ' . json_encode($responseArray));
        return AnalysisReport::fromArray($responseArray);
    }

    /**
     * @throws RequestException
     * @throws ConnectionException
     * @throws Exception
     */
    private function sendRequest(string $instructions, array $contentParts, array $responseSchema)
    {
        $model = Config::string('services.openai.model');
        $base  = Config::string('services.openai.base');
        $key   = Config::string('services.openai.key');

        if (!$model || !$base || !$key) {
            throw new Exception('Missing configuration.');
        }

        Log::info('Sending request to OpenAI');
        $resp = Http::withToken($key)
            ->acceptJson()
            ->post("$base/responses", [
                'model' => $model,
                'instructions' => $instructions,
                'input' => [[
                    'role' => 'user',
                    'content' => $contentParts,
                ]],
                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'strict' => true,
                        'schema' => $responseSchema['schema'],
                        'name' => $responseSchema['name'],
                    ],
                ],
            ]);

        $resp->throw();

        $data = $resp->json();
        $jsonText = $this->extractJsonTextFromResponses($data);

        return json_decode($jsonText, true, flags: JSON_THROW_ON_ERROR);
    }

    private function extractJsonTextFromResponses(array $response): string
    {
        foreach (($response['output'] ?? []) as $item) {
            if (($item['type'] ?? null) !== 'message') continue;

            foreach (($item['content'] ?? []) as $c) {
                if (($c['type'] ?? null) === 'output_text' && isset($c['text'])) {
                    return $c['text'];
                }
            }
        }

        throw new \RuntimeException('OpenAI: output_text not found in response.');
    }

    protected function analyzeImage(SavedItem $item)
    {
        // TODO: Implement analyzeImage() method.
    }

    private function buildInstructions(array $knownCategories = [], array $knownTags = []): string
    {
        $rules = [
            "Determine the language of the content and set it in the language field in ISO 639-1 format.",
            "Return a short excerpt (1-3 sentences) with the main meaning in the original language of the content and set it in the summary_original field.",
            "Same excerpt but in english set in the summary field.",
            "Select 1-5 categories that best describe what this content relates to.",
            "Also define up to 10 tags that are meaningful and suitable for searching this content.",
            "If the content is illegible/lacks information, set needs_review=true and lower confidence.",
            "Generate a title in the language of the content that is concise and descriptive and set it in the title_original field.",
            "Same title but in english set in the title field.",
            "Provide 5–15 keyphrases from the content (names, terms, places, products). Use original language.",
            "Do not guess unknown specifics (names, dates, locations). If not clearly present, omit them or set needs_review=true."
        ];

        if (!empty($knownCategories)) {
            $rules[] = sprintf("Use categories from the list as much as possible: %s.", implode(', ', $knownCategories));
            $rules[] = "If categories list has no relevant categories, come up with your own categories.";
        }

        if (!empty($knownTags)) {
            $rules[] = sprintf("Use tags from the list as much as possible: %s.", implode(', ', $knownTags));
            $rules[] = "If tags list has no relevant tags, come up with your own tags.";
        }

        $rules[] = "The response is strictly according to JSON Schema, without comments and without additional text.";

        return implode("\n", $rules);
    }

    private function schema(): array
    {
        return [
            'name' => 'content_analysis',
            'schema' => [
                'type' => 'object',
                'additionalProperties' => false,
                'properties' => [
                    'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255],
                    'title_original' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255],
                    'summary' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 800],
                    'summary_original' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 800],
                    'language' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 2, 'pattern' => '^[a-z]{2}$'],
                    'categories' => [
                        'type' => 'array', 'minItems' => 0, 'maxItems' => 5,
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'properties' => [
                                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                                'name_original' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                                'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                            ],
                            'required' => ['name', 'name_original', 'confidence'],
                        ],
                    ],
                    'tags' => [
                        'type' => 'array', 'minItems' => 0, 'maxItems' => 10,
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'properties' => [
                                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 48],
                                'name_original' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 48],
                                'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                            ],
                            'required' => ['name', 'name_original', 'confidence'],
                        ],
                    ],
                    'keyphrases' => [
                        'type' => 'array', 'minItems' => 0, 'maxItems' => 15,
                        'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 80],
                    ],
                    'needs_review' => ['type' => 'boolean'],
                ],
                'required' => ['title', 'title_original', 'summary', 'summary_original', 'language', 'categories', 'tags', 'keyphrases', 'needs_review'],
            ],
        ];
    }
}
