<?php

namespace App\Observers\Elasticsearch;

use App\Domains\Room\Models\Room;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Support\Facades\Log;

/**
 * Observer для автоматической индексации комнат в Elasticsearch
 */
class RoomObserver
{
    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

    /**
     * @var string
     */
    protected string $index = 'rooms';

    /**
     * @param ElasticsearchService $elasticsearch
     */
    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Handle the Room "created" event.
     */
    public function created(Room $room): void
    {
        $this->indexRoom($room);
    }

    /**
     * Handle the Room "updated" event.
     */
    public function updated(Room $room): void
    {
        $this->indexRoom($room);
    }

    /**
     * Handle the Room "deleted" event.
     */
    public function deleted(Room $room): void
    {
        $this->removeFromIndex($room);
    }

    /**
     * Handle the Room "restored" event.
     */
    public function restored(Room $room): void
    {
        $this->indexRoom($room);
    }

    /**
     * Handle the Room "force deleted" event.
     */
    public function forceDeleted(Room $room): void
    {
        $this->removeFromIndex($room);
    }

    /**
     * Индексировать комнату в Elasticsearch.
     *
     * @param Room $room
     * @return void
     */
    protected function indexRoom(Room $room): void
    {
        try {
            // Проверяем, существует ли индекс
            if (!$this->elasticsearch->indexExists($this->index)) {
                Log::warning("Elasticsearch index '{$this->index}' does not exist. Skipping indexing.");
                return;
            }

            $document = $this->transformToDocument($room);

            $result = $this->elasticsearch->index(
                $this->index,
                $room->id,
                $document,
                true // refresh immediately
            );

            if ($result['success']) {
                Log::debug("Room {$room->id} indexed successfully");
            } else {
                Log::error("Failed to index room {$room->id}: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error indexing room {$room->id}: {$e->getMessage()}");
        }
    }

    /**
     * Удалить комнату из индекса Elasticsearch.
     *
     * @param Room $room
     * @return void
     */
    protected function removeFromIndex(Room $room): void
    {
        try {
            $result = $this->elasticsearch->delete($this->index, $room->id, true);

            if ($result['success']) {
                Log::debug("Room {$room->id} removed from index");
            } else {
                Log::error("Failed to remove room {$room->id} from index: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error removing room {$room->id} from index: {$e->getMessage()}");
        }
    }

    /**
     * Преобразовать модель Room в документ для Elasticsearch.
     *
     * @param Room $room
     * @return array
     */
    protected function transformToDocument(Room $room): array
    {
        $document = [
            'id' => $room->id,
            'room_number' => $room->room_number,
            'floor' => $room->floor,
            'category_id' => $room->category_id,
            'status' => $room->status,
            'capacity' => $room->capacity,
            'size' => $room->size,
            'description' => $room->description,
            'amenities' => $room->amenities ?? [],
            'created_at' => $room->created_at?->toIso8601String(),
            'updated_at' => $room->updated_at?->toIso8601String(),
        ];

        // Добавляем информацию о категории, если есть связь
        if ($room->relationLoaded('category') && $room->category) {
            $document['category_name'] = $room->category->name;
            $document['category_description'] = $room->category->description;
        }

        // Добавляем цену, если есть
        if (isset($room->price)) {
            $document['price'] = $room->price;
        }

        return $document;
    }
}