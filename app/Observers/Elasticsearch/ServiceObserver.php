<?php

namespace App\Observers\Elasticsearch;

use App\Domains\Booking\Models\Service;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Support\Facades\Log;

/**
 * Observer для автоматической индексации услуг в Elasticsearch
 */
class ServiceObserver
{
    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

    /**
     * @var string
     */
    protected string $index = 'services';

    /**
     * @param ElasticsearchService $elasticsearch
     */
    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Handle the Service "created" event.
     */
    public function created(Service $service): void
    {
        $this->indexService($service);
    }

    /**
     * Handle the Service "updated" event.
     */
    public function updated(Service $service): void
    {
        $this->indexService($service);
    }

    /**
     * Handle the Service "deleted" event.
     */
    public function deleted(Service $service): void
    {
        $this->removeFromIndex($service);
    }

    /**
     * Индексировать услугу в Elasticsearch.
     *
     * @param Service $service
     * @return void
     */
    protected function indexService(Service $service): void
    {
        try {
            // Проверяем, существует ли индекс
            if (!$this->elasticsearch->indexExists($this->index)) {
                Log::warning("Elasticsearch index '{$this->index}' does not exist. Skipping indexing.");
                return;
            }

            $document = $this->transformToDocument($service);

            $result = $this->elasticsearch->index(
                $this->index,
                $service->id,
                $document,
                true
            );

            if ($result['success']) {
                Log::debug("Service {$service->id} indexed successfully");
            } else {
                Log::error("Failed to index service {$service->id}: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error indexing service {$service->id}: {$e->getMessage()}");
        }
    }

    /**
     * Удалить услугу из индекса Elasticsearch.
     *
     * @param Service $service
     * @return void
     */
    protected function removeFromIndex(Service $service): void
    {
        try {
            $result = $this->elasticsearch->delete($this->index, $service->id, true);

            if ($result['success']) {
                Log::debug("Service {$service->id} removed from index");
            } else {
                Log::error("Failed to remove service {$service->id} from index: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error removing service {$service->id} from index: {$e->getMessage()}");
        }
    }

    /**
     * Преобразовать модель Service в документ для Elasticsearch.
     *
     * @param Service $service
     * @return array
     */
    protected function transformToDocument(Service $service): array
    {
        $document = [
            'id' => $service->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'description' => $service->description,
            'price' => $service->price,
            'duration' => $service->duration,
            'category_id' => $service->category_id,
            'is_active' => $service->is_active ?? true,
            'created_at' => $service->created_at?->toIso8601String(),
            'updated_at' => $service->updated_at?->toIso8601String(),
        ];

        // Добавляем информацию о категории, если есть связь
        if ($service->relationLoaded('category') && $service->category) {
            $document['category_name'] = $service->category->name;
            $document['category_description'] = $service->category->description;
        }

        return $document;
    }
}