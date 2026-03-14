<?php

namespace App\Modules\Search;

use App\Modules\Search\DTO\SearchDocumentDTO;
use App\Modules\Search\DTO\SearchQueryDTO;
use App\Modules\Search\Interfaces\SearchEngineInterface;
use App\Modules\Vault\Models\SavedItem;
use Illuminate\Support\Facades\Config;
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
                            'normalization' => ['technique' => 'min_max'],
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

    public function updateDocument()
    {
        // TODO: Implement updateDocument() method.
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
                'filter' => [
                    ['term' => ['user_id' => (string) $query->getUserId()]],
                ],
            ],
        ];

        $body = [
            '_source' => false,
            'from' => ($query->getPage() - 1) * $query->getPerPage(),
            'size' => $query->getPerPage(),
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
                                    'k' => $query->getPerPage() * 5,
                                    'filter' => [
                                        'term' => ['user_id' => (string) $query->getUserId()],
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

        return [
            'ids' => array_map(fn ($h) => (int) $h['_id'], $hits['hits']['hits']),
            'total' => $hits['hits']['total']['value'],
        ];
    }

    public function getDocumentById($documentId)
    {
        // TODO: Implement getDocumentById() method.
    }
}
