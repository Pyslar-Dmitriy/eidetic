<?php

namespace App\Modules\Extractor\Services;

use App\Modules\Extractor\DTO\AnalysisReport;
use App\Modules\Save\Models\SavedItem;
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
        $instructions = $this->buildInstructions();
        $schema = $this->schema();

        $contentParts[] = ['type' => 'input_text', 'text' => $item->source->content];

        $responseArray = $this->sendRequest($instructions, $contentParts, $schema);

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
            "Return a short excerpt (1-10 sentences) with the main meaning.",
            "Select 1-5 categories that best describe what this content relates to.",
            "Also define up to 10 tags that are meaningful and suitable for searching this content.",
            "If the content is illegible/lacks information, set needs_review=true and lower confidence.",
        ];

        if (!empty($knownCategories)) {
            $rules[] = "You can use categories from the list: " . implode(', ', $knownCategories) . ".";
        }

        if (!empty($knownTags)) {
            $rules[] = "If possible, take tags from the list.: " . implode(', ', $knownTags) . ".";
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
                    'summary' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 2000],
                    'language' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 20],
                    'categories' => [
                        'type' => 'array', 'minItems' => 0, 'maxItems' => 3,
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'properties' => [
                                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                                'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                            ],
                            'required' => ['name','confidence'],
                        ],
                    ],
                    'tags' => [
                        'type' => 'array', 'minItems' => 0, 'maxItems' => 10,
                        'items' => [
                            'type' => 'object',
                            'additionalProperties' => false,
                            'properties' => [
                                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 48],
                                'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                            ],
                            'required' => ['name','confidence'],
                        ],
                    ],
                    'needs_review' => ['type' => 'boolean'],
                ],
                'required' => ['summary','language','categories','tags','needs_review'],
            ],
        ];
    }
}
