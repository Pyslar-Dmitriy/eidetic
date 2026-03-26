<?php

namespace App\Modules\Search;

use App\Modules\Search\DTO\SearchDocumentDTO;
use App\Modules\Search\DTO\SearchQueryDTO;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use OpenSearch\Client;

class OpenSearch implements SearchEngineInterface
{
    private $index;

    public function __construct(private Client $client)
    {
        $this->index = Config::string('opensearch.index');
    }

    public function createIndex(): void
    {
        $this->client->indices()->create([
            'index' => $this->index,
            'body' => [
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                    'knn' => true,
                ],
                'mappings' => [
                    'properties' => [
                        // identity
                        'id' => ['type' => 'keyword'],
                        'user_id' => ['type' => 'keyword'],
                        'source_type' => ['type' => 'keyword'],
                        'source_id' => ['type' => 'keyword'],
                        'url' => ['type' => 'keyword'],
                        'content_hash' => ['type' => 'keyword'],
                        'language_original' => ['type' => 'keyword'],

                        // English text fields (BM25 with english stemmer)
                        'title' => ['type' => 'text', 'analyzer' => 'english'],
                        'summary' => ['type' => 'text', 'analyzer' => 'english'],
                        'keyphrases' => ['type' => 'text', 'analyzer' => 'english'],
                        'tag_names' => ['type' => 'text', 'analyzer' => 'english'],
                        'category_names' => ['type' => 'text', 'analyzer' => 'english'],

                        // original-language text fields (standard analyzer — language unknown at mapping time)
                        'title_original' => ['type' => 'text', 'analyzer' => 'standard'],
                        'summary_original' => ['type' => 'text', 'analyzer' => 'standard'],
                        'tag_names_original' => ['type' => 'text', 'analyzer' => 'standard'],
                        'category_names_original' => ['type' => 'text', 'analyzer' => 'standard'],
                        'content' => ['type' => 'text', 'analyzer' => 'standard'],

                        // exact-match / filter fields
                        'tags' => ['type' => 'keyword'],
                        'categories' => ['type' => 'keyword'],

                        'user_description' => ['type' => 'text', 'analyzer' => 'standard'],
                        'user_description_en' => ['type' => 'text', 'analyzer' => 'english'],
                        'user_keywords' => ['type' => 'keyword'],
                        'user_keywords_en' => ['type' => 'keyword'],

                        // analysis quality
                        'needs_review' => ['type' => 'boolean'],

                        // timestamps
                        'created_at' => ['type' => 'date'],
                        'updated_at' => ['type' => 'date'],

                        // vector search — text-embedding-3-large (3072 dims)
                        'embedding' => [
                            'type' => 'knn_vector',
                            'dimension' => 3072,
                            'method' => [
                                'name' => 'hnsw',
                                'space_type' => 'cosinesimil',
                                'engine' => 'lucene',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        // Create (or overwrite) the hybrid search pipeline at the cluster level.
        // Weight order [0.3, 0.7] matches sub-query order in search(): [BM25, kNN].
        $this->client->transport->performRequest(
            'PUT',
            '/_search/pipeline/hybrid-search-pipeline',
            [],
            [
                'description' => 'Hybrid BM25 + kNN scoring pipeline',
                'phase_results_processors' => [
                    [
                        'normalization-processor' => [
                            'normalization' => ['technique' => 'l2'],
                            'combination' => [
                                'technique' => 'arithmetic_mean',
                                'parameters' => ['weights' => [0.3, 0.7]],
                            ],
                        ],
                    ],
                ],
            ]
        );
    }

    public function createDocument(SavedItem $item): void
    {
        $this->client->create([
            'index' => $this->index,
            'id' => $item->getKey(),
            'body' => (new SearchDocumentDTO($item))->toArray(),
            'routing' => $item->user_id,
            'refresh' => false,
        ]);
    }

    public function updateDocument(SavedItem $item): void
    {
        $this->client->index([
            'index' => $this->index,
            'id' => $item->getKey(),
            'body' => (new SearchDocumentDTO($item))->toArray(),
            'routing' => $item->user_id,
            'refresh' => false,
        ]);
    }

    public function deleteDocument(int $id): void
    {
        $this->client->delete([
            'index' => $this->index,
            'id' => $id,
        ]);
    }

    public function search(SearchQueryDTO $query): array
    {
        $filters = [
            ['term' => ['user_id' => (string) $query->getUserId()]],
        ];

        if ($query->getExcludeNeedsReview()) {
            $filters[] = ['term' => ['needs_review' => false]];
        }

        $bm25Query = [
            'bool' => [
                'should' => [
                    [
                        'multi_match' => [
                            'query' => $query->getQuery(),
                            'type' => 'best_fields',
                            'fields' => [
                                'keyphrases^5',
                                'title^4',
                                'summary^2',
                                'tag_names^1.5',
                                'category_names^1.5',
                            ],
                        ],
                    ],
                    [
                        'multi_match' => [
                            'query' => $query->getQuery(),
                            'type' => 'phrase_prefix',
                            'fields' => [
                                'keyphrases^3',
                                'title^2',
                                'tag_names',
                                'category_names',
                            ],
                        ],
                    ],
                ],
                'minimum_should_match' => 1,
                'filter' => $filters,
            ],
        ];

        // Fetch enough results to cover score-filtered pagination.
        // min_score on the search body does not apply to pipeline-normalized scores,
        // so we over-fetch, filter by score in PHP, then paginate here.
        $fetchSize = min(max($query->getPerPage() * 20, 100), 500);

        $body = [
            '_source' => false,
            'from' => 0,
            'size' => $fetchSize,
        ];

        if ($query->getEmbedding() !== null) {
            $body['search_pipeline'] = 'hybrid-search-pipeline';
            $body['query'] = [
                'hybrid' => [
                    'queries' => [
                        // index 0 → weight 0.3 (BM25)
                        $bm25Query,
                        // index 1 → weight 0.7 (kNN)
                        [
                            'knn' => [
                                'embedding' => [
                                    'vector' => $query->getEmbedding(),
                                    'k' => max(20, $query->getPerPage() + 10),
                                    'filter' => [
                                        'bool' => ['must' => $filters],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        } else {
            $body['query'] = $bm25Query;
        }

        $hits = $this->client->search([
            'index' => $this->index,
            'routing' => (string) $query->getUserId(),
            'body' => $body,
        ]);

        Log::debug('Search hits', [
            'total_hits' => count($hits['hits']['hits']),
            'hits' => array_map(
                fn ($h) => ['id' => $h['_id'], 'score' => $h['_score']],
                $hits['hits']['hits'],
            ),
        ]);

        // PHP-side score filtering: min_score from config is applied here because
        // the hybrid search pipeline normalises scores independently and the
        // top-level min_score request parameter is not applied to those results.
        $minScore = Config::float('opensearch.min_score');
        $filtered = array_values(
            array_filter(
                $hits['hits']['hits'],
                fn ($h) => $h['_score'] >= $minScore,
            )
        );

        $offset = ($query->getPage() - 1) * $query->getPerPage();
        $page = array_slice($filtered, $offset, $query->getPerPage());

        return [
            'ids' => array_map(fn ($h) => (int) $h['_id'], $page),
            'total' => count($filtered),
        ];
    }

    public function getDocumentById($documentId)
    {
        // TODO: Implement getDocumentById() method.
    }
}
