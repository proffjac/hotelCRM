<?php

namespace App\Services\Elasticsearch;

use Elastic\Elasticsearch\Client;
use Illuminate\Support\Facades\Log;

/**
 * Менеджер индексов Elasticsearch
 *
 * Управляет созданием, удалением и настройкой индексов на основе конфигурации.
 */
class ElasticsearchIndexManager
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
     * @var array
     */
    protected array $indicesConfig;

    /**
     * @param Client $client
     * @param string $prefix
     * @param array $indicesConfig
     */
    public function __construct(Client $client, string $prefix, array $indicesConfig)
    {
        $this->client = $client;
        $this->prefix = $prefix;
        $this->indicesConfig = $indicesConfig;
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
     * Получить все доступные имена индексов.
     *
     * @return array
     */
    public function getAvailableIndices(): array
    {
        return array_keys($this->indicesConfig);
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
     * Создать индекс на основе конфигурации.
     *
     * @param string $index
     * @return array
     */
    public function createIndex(string $index): array
    {
        try {
            if (!isset($this->indicesConfig[$index])) {
                return [
                    'success' => false,
                    'message' => "Index configuration for '{$index}' not found",
                ];
            }

            $config = $this->indicesConfig[$index];
            $settings = $config['settings'] ?? [];
            $mappings = $config['mappings'] ?? [];

            $params = [
                'index' => $this->getIndexName($index),
                'body' => [
                    'settings' => $settings,
                    'mappings' => $mappings,
                ],
            ];

            $response = $this->client->indices()->create($params);

            Log::info("Index {$this->getIndexName($index)} created successfully");

            return [
                'success' => true,
                'message' => "Index {$this->getIndexName($index)} created successfully",
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error creating index {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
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

            Log::info("Index {$this->getIndexName($index)} deleted successfully");

            return [
                'success' => true,
                'message' => "Index {$this->getIndexName($index)} deleted successfully",
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error deleting index {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Пересоздать индекс (удалить и создать заново).
     *
     * @param string $index
     * @return array
     */
    public function recreateIndex(string $index): array
    {
        $deleteResult = $this->deleteIndex($index);

        if (!$deleteResult['success'] && strpos($deleteResult['message'] ?? '', 'does not exist') === false) {
            return $deleteResult;
        }

        return $this->createIndex($index);
    }

    /**
     * Создать все индексы.
     *
     * @return array
     */
    public function createAllIndices(): array
    {
        $results = [];

        foreach ($this->indicesConfig as $index => $config) {
            $result = $this->createIndex($index);
            $results[$index] = $result;

            if (!$result['success']) {
                Log::warning("Failed to create index {$index}: {$result['message']}");
            }
        }

        return $results;
    }

    /**
     * Удалить все индексы.
     *
     * @return array
     */
    public function deleteAllIndices(): array
    {
        $results = [];

        foreach ($this->indicesConfig as $index => $config) {
            if ($this->indexExists($index)) {
                $result = $this->deleteIndex($index);
                $results[$index] = $result;
            } else {
                $results[$index] = [
                    'success' => true,
                    'message' => "Index {$this->getIndexName($index)} does not exist, skipping",
                ];
            }
        }

        return $results;
    }

    /**
     * Пересоздать все индексы.
     *
     * @return array
     */
    public function recreateAllIndices(): array
    {
        $results = [];

        // Сначала удаляем все
        $deleteResults = $this->deleteAllIndices();

        // Затем создаём заново
        $createResults = $this->createAllIndices();

        return [
            'deleted' => $deleteResults,
            'created' => $createResults,
        ];
    }

    /**
     * Получить информацию о всех индексах.
     *
     * @return array
     */
    public function getAllIndicesInfo(): array
    {
        $results = [];

        foreach ($this->indicesConfig as $index => $config) {
            if ($this->indexExists($index)) {
                $results[$index] = $this->getIndexInfo($index);
            } else {
                $results[$index] = [
                    'exists' => false,
                    'message' => "Index does not exist",
                ];
            }
        }

        return $results;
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
                'exists' => true,
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error getting index info for {$index}: {$e->getMessage()}");
            return [
                'exists' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Обновить маппинг индекса.
     *
     * @param string $index
     * @param array $properties
     * @return array
     */
    public function updateMapping(string $index, array $properties): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'body' => [
                    'properties' => $properties,
                ],
            ];

            $response = $this->client->indices()->putMapping($params);

            return [
                'success' => true,
                'message' => "Mapping updated successfully",
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error updating mapping for {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить маппинг индекса.
     *
     * @param string $index
     * @return array
     */
    public function getMapping(string $index): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->indices()->getMapping($params);

            return [
                'success' => true,
                'mapping' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error getting mapping for {$index}: {$e->getMessage()}");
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
    public function updateSettings(string $index, array $settings): array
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
                'message' => "Settings updated successfully",
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error updating settings for {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить настройки индекса.
     *
     * @param string $index
     * @return array
     */
    public function getSettings(string $index): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->indices()->getSettings($params);

            return [
                'success' => true,
                'settings' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error getting settings for {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Проверить здоровье индекса.
     *
     * @param string $index
     * @return array
     */
    public function healthCheck(string $index): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->indices()->health($params);

            return [
                'success' => true,
                'health' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error checking health for {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить статистику индекса.
     *
     * @param string $index
     * @return array
     */
    public function getStats(string $index): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->indices()->stats($params);

            return [
                'success' => true,
                'stats' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error getting stats for {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Force merge индекса.
     *
     * @param string $index
     * @param int $maxNumSegments
     * @return array
     */
    public function forcemerge(string $index, int $maxNumSegments = 1): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
                'body' => [
                    'max_num_segments' => $maxNumSegments,
                ],
            ];

            $response = $this->client->indices()->forcemerge($params);

            return [
                'success' => true,
                'message' => "Forcemerge completed",
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error during forcemerge for {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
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
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->indices()->refresh($params);

            return [
                'success' => true,
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error refreshing {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Flush индекс.
     *
     * @param string $index
     * @return array
     */
    public function flush(string $index): array
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->indices()->flush($params);

            return [
                'success' => true,
                'response' => $response->asArray(),
            ];
        } catch (\Exception $e) {
            Log::error("Error flushing {$index}: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Получить конфигурацию индекса.
     *
     * @param string $index
     * @return array|null
     */
    public function getIndexConfig(string $index): ?array
    {
        return $this->indicesConfig[$index] ?? null;
    }

    /**
     * Проверить, является ли индекс валидным.
     *
     * @param string $index
     * @return bool
     */
    public function isValidIndex(string $index): bool
    {
        return isset($this->indicesConfig[$index]);
    }

    /**
     * Получить количество документов в индексе.
     *
     * @param string $index
     * @return int
     */
    public function getDocumentCount(string $index): int
    {
        try {
            $params = [
                'index' => $this->getIndexName($index),
            ];

            $response = $this->client->count($params);

            return $response['count'] ?? 0;
        } catch (\Exception $e) {
            Log::error("Error getting document count for {$index}: {$e->getMessage()}");
            return 0;
        }
    }
}