<?php

namespace App\Services\Elasticsearch;

use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\Exception\ClientResponseException;
use Elastic\Elasticsearch\Exception\ServerResponseException;
use Illuminate\Support\Facades\Log;

/**
 * Основной сервис для работы с Elasticsearch
 *
 * Предоставляет методы для CRUD операций с индексами,
 * поиска (match, multi_match, fuzzy, range) и агрегаций.
 */
class ElasticsearchService
{
    /**
     * @var Client
     */
    protected Client $client;

    /**
     * @var string
     */
    protected string $prefix;

    /**
     * @param Client $client
     * @param string $prefix
     */
    public function __construct(Client $client, string $prefix = 'hotel_crm_')
    {
        $this->client = $client;
        $this->prefix = $prefix;
    }

    /**
     * Получить полное имя индекса с префиксом.
     *
     * @param string $index
     * @return string
     */
    public function getIndexName(string $index): string
    {
        return $this->prefix . $index;
    }

    /**
     * Проверить существование индекса.
     *
     * @param string $index
     * @return bool
     */
    public function indexExists(string $index): bool
    {
        try {
            $response = $this->client->indices()->exists(['index' => $this->getIndexName($index)]);
            return $response->asBool();
        } catch (\Exception $e) {
            Log::error("Error checking index existence: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Создать индекс с настройками и маппингом.
     *
     * @param string $index
     * @param array $settings
     * @param array $mappings
     * @return array
     */
    public function createIndex(string $index, array $settings = [], array $mappings = []): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'body' => [
                    'settings' => $settings,
                    'mappings' => $mappings,
                ],
            ];

            $response = $this->client->indices()->create($params);

            return [
                'success' => true,
                'message' => "Index {$this->getIndexName($index)} created successfully",
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error creating index: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'response' => null,
            ];
        }
    }

    /**
     * Удалить индекс.
     *
     * @param string $index
     * @return array
     */
    public function deleteIndex(string $index): array
    {
        try {
            if (!$this->indexExists($index)) {
                return [
                    'success' => false,
                    'message' => "Index {$this->getIndexName($index)} does not exist",
                ];
            }

            $response = $this->client->indices()->delete(['index' => $this->getIndexName($index)]);

            return [
                'success' => true,
                'message' => "Index {$this->getIndexName($index)} deleted successfully",
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error deleting index: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Обновить настройки индекса.
     *
     * @param string $index
     * @param array $settings
     * @return array
     */
    public function updateIndexSettings(string $index, array $settings): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'body' => [
                    'settings' => $settings,
                ],
            ];

            $response = $this->client->indices()->putSettings($params);

            return [
                'success' => true,
                'message' => "Index settings updated successfully",
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error updating index settings: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Индексировать документ.
     *
     * @param string $index
     * @param int|string $id
     * @param array $body
     * @param bool $refresh
     * @return array
     */
    public function index(string $index, int|string $id, array $body, bool $refresh = false): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'id' => $id,
                'body' => $body,
            ];

            if ($refresh) {
                $params['refresh'] = true;
            }

            $response = $this->client->index($params);

            return [
                'success' => true,
                'message' => 'Document indexed successfully',
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error indexing document: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить документ по ID.
     *
     * @param string $index
     * @param int|string $id
     * @param array $params
     * @return array|null
     */
    public function get(string $index, int|string $id, array $params = []): ?array
    {
        try {
            $queryParams = array_merge([
                'index' => $this->getIndexName($index),
                'id' => $id,
            ], $params);

            $response = $this->client->get($queryParams);

            return $response->asArray();
        } catch (ClientResponseException $e) {
            if ($e->getCode() === 404) {
                return null;
            }
            Log::error("Error getting document: {$e->getMessage()}");
            return null;
        } catch (\Exception $e) {
            Log::error("Error getting document: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Обновить документ.
     *
     * @param string $index
     * @param int|string $id
     * @param array $body
     * @param bool $refresh
     * @return array
     */
    public function update(string $index, int|string $id, array $body, bool $refresh = false): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'id' => $id,
                'body' => [
                    'doc' => $body,
                ],
            ];

            if ($refresh) {
                $params['refresh'] = true;
            }

            $response = $this->client->update($params);

            return [
                'success' => true,
                'message' => 'Document updated successfully',
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error updating document: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Удалить документ.
     *
     * @param string $index
     * @param int|string $id
     * @param bool $refresh
     * @return array
     */
    public function delete(string $index, int|string $id, bool $refresh = false): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'id' => $id,
            ];

            if ($refresh) {
                $params['refresh'] = true;
            }

            $response = $this->client->delete($params);

            return [
                'success' => true,
                'message' => 'Document deleted successfully',
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error deleting document: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Bulk операция для индексации нескольких документов.
     *
     * @param string $index
     * @param array $documents Массив документов ['id' => ..., 'body' => ...]
     * @param string $action 'index' или 'update'
     * @return array
     */
    public function bulk(string $index, array $documents, string $action = 'index'): array
    {
        try {
            $params = ['body' => []];

            foreach ($documents as $document) {
                $params['body'][] = [
                    $action => [
                        '_index' => $this->getIndexName($index),
                        '_id' => $document['id'],
                    ],
                ];

                if ($action === 'index') {
                    $params['body'][] = $document['body'];
                } else {
                    $params['body'][] = ['doc' => $document['body']];
                }
            }

            $response = $this->client->bulk($params);
            $responseArray = $response->asArray();

            $hasErrors = $responseArray['errors'] ?? false;
            $failedItems = [];

            if ($hasErrors) {
                foreach ($responseArray['items'] as $item) {
                    if (isset($item[$action]['error'])) {
                        $failedItems[] = [
                            'id' => $item[$action]['_id'],
                            'error' => $item[$action]['error'],
                        ];
                    }
                }
            }

            return [
                'success' => !$hasErrors,
                'took' => $responseArray['took'] ?? 0,
                'errors' => $hasErrors,
                'failed_items' => $failedItems,
                'total' => count($documents),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error in bulk operation: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors' => true,
                'failed_items' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Поиск по одному полю (match query).
     *
     * @param string $index
     * @param string $field
     * @param string $value
     * @param array $params Дополнительные параметры (size, from, sort, etc.)
     * @return array
     */
    public function match(string $index, string $field, string $value, array $params = []): array
    {
        try {
            $query = [
                'bool' => [
                    'must' => [
                        ['match' => [$field => $value]],
                    ],
                ],
            ];

            return $this->search($index, $query, $params);
        } catch (\Exception $e) {
            Log::error("Error in match search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Поиск по нескольким полям (multi_match query).
     *
     * @param string $index
     * @param string $query
     * @param array $fields
     * @param string $type Тип поиска: best_fields, most_fields, cross_fields, phrase, phrase_prefix
     * @param array $params
     * @return array
     */
    public function multiMatch(string $index, string $query, array $fields, string $type = 'best_fields', array $params = []): array
    {
        try {
            $boolQuery = [
                'bool' => [
                    'must' => [
                        [
                            'multi_match' => [
                                'query' => $query,
                                'fields' => $fields,
                                'type' => $type,
                                'fuzziness' => 'AUTO',
                            ],
                        ],
                    ],
                ],
            ];

            return $this->search($index, $boolQuery, $params);
        } catch (\Exception $e) {
            Log::error("Error in multi_match search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Нечёткий поиск (fuzzy query).
     *
     * @param string $index
     * @param string $field
     * @param string $value
     * @param array $params
     * @return array
     */
    public function fuzzy(string $index, string $field, string $value, array $params = []): array
    {
        try {
            $query = [
                'bool' => [
                    'must' => [
                        [
                            'fuzzy' => [
                                $field => [
                                    'value' => $value,
                                    'fuzziness' => 'AUTO',
                                ],
                            ],
                        ],
                    ],
                ],
            ];

            return $this->search($index, $query, $params);
        } catch (\Exception $e) {
            Log::error("Error in fuzzy search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Поиск по диапазону (range query).
     *
     * @param string $index
     * @param string $field
     * @param array $range Массив с ключами gte, gt, lte, lt
     * @param array $params
     * @return array
     */
    public function range(string $index, string $field, array $range, array $params = []): array
    {
        try {
            $query = [
                'bool' => [
                    'must' => [
                        [
                            'range' => [
                                $field => $range,
                            ],
                        ],
                    ],
                ],
            ];

            return $this->search($index, $query, $params);
        } catch (\Exception $e) {
            Log::error("Error in range search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Точный поиск по ключевому слову (term query).
     *
     * @param string $index
     * @param string $field
     * @param mixed $value
     * @param array $params
     * @return array
     */
    public function term(string $index, string $field, mixed $value, array $params = []): array
    {
        try {
            $query = [
                'bool' => [
                    'must' => [
                        ['term' => [$field => $value]],
                    ],
                ],
            ];

            return $this->search($index, $query, $params);
        } catch (\Exception $e) {
            Log::error("Error in term search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Поиск по нескольким значениям (terms query).
     *
     * @param string $index
     * @param string $field
     * @param array $values
     * @param array $params
     * @return array
     */
    public function terms(string $index, string $field, array $values, array $params = []): array
    {
        try {
            $query = [
                'bool' => [
                    'must' => [
                        ['terms' => [$field => $values]],
                    ],
                ],
            ];

            return $this->search($index, $query, $params);
        } catch (\Exception $e) {
            Log::error("Error in terms search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Булев поиск (must, should, must_not).
     *
     * @param string $index
     * @param array $must
     * @param array $should
     * @param array $mustNot
     * @param array $filter
     * @param array $params
     * @return array
     */
    public function boolSearch(
        string $index,
        array $must = [],
        array $should = [],
        array $mustNot = [],
        array $filter = [],
        array $params = []
    ): array {
        try {
            $bool = ['bool' => []];

            if (!empty($must)) {
                $bool['bool']['must'] = $must;
            }

            if (!empty($should)) {
                $bool['bool']['should'] = $should;
                if (!isset($bool['bool']['minimum_should_match'])) {
                    $bool['bool']['minimum_should_match'] = 1;
                }
            }

            if (!empty($mustNot)) {
                $bool['bool']['must_not'] = $mustNot;
            }

            if (!empty($filter)) {
                $bool['bool']['filter'] = $filter;
            }

            if (count($bool['bool']) === 0) {
                $bool = ['match_all' => new \stdClass()];
            }

            return $this->search($index, $bool, $params);
        } catch (\Exception $e) {
            Log::error("Error in bool search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Основной метод поиска.
     *
     * @param string|array $index
     * @param array $query
     * @param array $params
     * @return array
     */
    public function search(string|array $index, array $query, array $params = []): array
    {
        try {
            // Преобразуем имя индекса с префиксом
            if (is_string($index)) {
                $index = $this->getIndexName($index);
            } else {
                $index = array_map(fn($i) => $this->getIndexName($i), $index);
            }

            $body = [
                'query' => $query,
            ];

            // Пагинация
            if (isset($params['size'])) {
                $body['size'] = (int) $params['size'];
            } else {
                $body['size'] = 10;
            }

            if (isset($params['from'])) {
                $body['from'] = (int) $params['from'];
            }

            // Сортировка
            if (isset($params['sort'])) {
                $body['sort'] = $params['sort'];
            }

            // Агрегации
            if (isset($params['aggs'])) {
                $body['aggs'] = $params['aggs'];
            }

            // Источник (какие поля возвращать)
            if (isset($params['_source'])) {
                $body['_source'] = $params['_source'];
            }

            // Подсветка
            if (isset($params['highlight'])) {
                $body['highlight'] = $params['highlight'];
            }

            $searchParams = [
                'index' => $index,
                'body' => $body,
            ];

            // Track total hits
            if (!isset($params['track_total_hits'])) {
                $searchParams['track_total_hits'] = true;
            }

            $response = $this->client->search($searchParams);
            $responseArray = $response->asArray();

            $hits = $responseArray['hits']['hits'] ?? [];
            $total = $responseArray['hits']['total']['value'] ?? 0;

            return [
                'success' => true,
                'hits' => array_map(fn($hit) => [
                    'id' => $hit['_id'],
                    'score' => $hit['_score'],
                    'source' => $hit['_source'],
                ], $hits),
                'total' => $total,
                'took' => $responseArray['took'] ?? 0,
                'aggregations' => $responseArray['aggregations'] ?? null,
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error in search: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'hits' => [],
                'total' => 0,
            ];
        }
    }

    /**
     * Агрегации.
     *
     * @param string $index
     * @param array $aggs
     * @param array $params
     * @return array
     */
    public function aggregate(string $index, array $aggs, array $params = []): array
    {
        try {
            $params['aggs'] = $aggs;
            $params['size'] = $params['size'] ?? 0; // Нам не нужны сами документы

            return $this->search($index, ['match_all' => new \stdClass()], $params);
        } catch (\Exception $e) {
            Log::error("Error in aggregate: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'aggregations' => null,
            ];
        }
    }

    /**
     * Агрегация terms (группировка по полю).
     *
     * @param string $index
     * @param string $field
     * @param string $name
     * @param int $size
     * @return array
     */
    public function termsAggregation(string $index, string $field, string $name = 'group_by', int $size = 10): array
    {
        return $this->aggregate($index, [
            $name => [
                'terms' => [
                    'field' => $field,
                    'size' => $size,
                ],
            ],
        ]);
    }

    /**
     * Агрегация stats (статистика по числовому полю).
     *
     * @param string $index
     * @param string $field
     * @param string $name
     * @return array
     */
    public function statsAggregation(string $index, string $field, string $name = 'stats'): array
    {
        return $this->aggregate($index, [
            $name => [
                'stats' => [
                    'field' => $field,
                ],
            ],
        ]);
    }

    /**
     * Обновить документ по скрипту.
     *
     * @param string $index
     * @param int|string $id
     * @param string $script
     * @param array $params
     * @param bool $refresh
     * @return array
     */
    public function updateByScript(string $index, int|string $id, string $script, array $params = [], bool $refresh = false): array
    {
        try {
            $queryParams = [
                'index' => $this->getIndexName($index),
                'id' => $id,
                'body' => [
                    'script' => [
                        'source' => $script,
                        'params' => $params,
                    ],
                ],
            ];

            if ($refresh) {
                $queryParams['refresh'] = true;
            }

            $response = $this->client->update($queryParams);

            return [
                'success' => true,
                'message' => 'Document updated by script',
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error updating by script: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Count - подсчёт количества документов.
     *
     * @param string $index
     * @param array $query
     * @return int
     */
    public function count(string $index, array $query = []): int
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            if (!empty($query)) {
                $params['body'] = ['query' => $query];
            }

            $response = $this->client->count($params);

            return $response['count'] ?? 0;
        } catch (\Exception $e) {
            Log::error("Error in count: {$e->getMessage()}");
            return 0;
        }
    }

    /**
     * Refresh индекс.
     *
     * @param string $index
     * @return array
     */
    public function refresh(string $index): array
    {
        try {
            $response = $this->client->indices()->refresh(['index' => $this->getIndexName($index)]);

            return [
                'success' => true,
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error refreshing index: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить информацию о кластере.
     *
     * @return array
     */
    public function clusterHealth(): array
    {
        try {
            $response = $this->client->cluster()->health();

            return [
                'success' => true,
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error getting cluster health: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить информацию об индексе.
     *
     * @param string $index
     * @return array
     */
    public function getIndexInfo(string $index): array
    {
        try {
            $response = $this->client->indices()->get(['index' => $this->getIndexName($index)]);

            return [
                'success' => true,
                'response' => $response->asArray(),
            ];
        } catch (ClientResponseException|ServerResponseException $e) {
            Log::error("Error getting index info: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Проверить подключение к Elasticsearch.
     *
     * @return bool
     */
    public function ping(): bool
    {
        try {
            $response = $this->client->ping();
            return $response->asBool();
        } catch (\Exception $e) {
            Log::error("Elasticsearch ping failed: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Получить клиент Elasticsearch.
     *
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->client;
    }
}