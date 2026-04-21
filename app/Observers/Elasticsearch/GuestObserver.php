<?php

namespace App\Observers\Elasticsearch;

use App\Domains\Guest\Models\Guest;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Support\Facades\Log;

/**
 * Observer для автоматической индексации гостей в Elasticsearch
 */
class GuestObserver
{
    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

    /**
     * @var string
     */
    protected string $index = 'guests';

    /**
     * @param ElasticsearchService $elasticsearch
     */
    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Handle the Guest "created" event.
     */
    public function created(Guest $guest): void
    {
        $this->indexGuest($guest);
    }

    /**
     * Handle the Guest "updated" event.
     */
    public function updated(Guest $guest): void
    {
        $this->indexGuest($guest);
    }

    /**
     * Handle the Guest "deleted" event.
     */
    public function deleted(Guest $guest): void
    {
        $this->removeFromIndex($guest);
    }

    /**
     * Handle the Guest "restored" event.
     */
    public function restored(Guest $guest): void
    {
        $this->indexGuest($guest);
    }

    /**
     * Handle the Guest "force deleted" event.
     */
    public function forceDeleted(Guest $guest): void
    {
        $this->removeFromIndex($guest);
    }

    /**
     * Индексировать гостя в Elasticsearch.
     *
     * @param Guest $guest
     * @return void
     */
    protected function indexGuest(Guest $guest): void
    {
        try {
            // Проверяем, существует ли индекс
            if (!$this->elasticsearch->indexExists($this->index)) {
                Log::warning("Elasticsearch index '{$this->index}' does not exist. Skipping indexing.");
                return;
            }

            $document = $this->transformToDocument($guest);

            $result = $this->elasticsearch->index(
                $this->index,
                $guest->id,
                $document,
                true
            );

            if ($result['success']) {
                Log::debug("Guest {$guest->id} indexed successfully");
            } else {
                Log::error("Failed to index guest {$guest->id}: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error indexing guest {$guest->id}: {$e->getMessage()}");
        }
    }

    /**
     * Удалить гостя из индекса Elasticsearch.
     *
     * @param Guest $guest
     * @return void
     */
    protected function removeFromIndex(Guest $guest): void
    {
        try {
            $result = $this->elasticsearch->delete($this->index, $guest->id, true);

            if ($result['success']) {
                Log::debug("Guest {$guest->id} removed from index");
            } else {
                Log::error("Failed to remove guest {$guest->id} from index: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error removing guest {$guest->id} from index: {$e->getMessage()}");
        }
    }

    /**
     * Преобразовать модель Guest в документ для Elasticsearch.
     *
     * @param Guest $guest
     * @return array
     */
    protected function transformToDocument(Guest $guest): array
    {
        $document = [
            'id' => $guest->id,
            'user_id' => $guest->user_id,
            'first_name' => $guest->first_name,
            'last_name' => $guest->last_name,
            'full_name' => trim("{$guest->first_name} {$guest->last_name}"),
            'email' => $guest->email,
            'phone' => $guest->phone,
            'date_of_birth' => $guest->date_of_birth?->format('Y-m-d'),
            'gender' => $guest->gender,
            'passport_number' => $guest->passport_number,
            'passport_issued_by' => $guest->passport_issued_by,
            'passport_issue_date' => $guest->passport_issue_date?->format('Y-m-d'),
            'passport_expiry_date' => $guest->passport_expiry_date?->format('Y-m-d'),
            'address' => $guest->address,
            'city' => $guest->city,
            'country' => $guest->country,
            'loyalty_level' => $guest->loyalty_level,
            'loyalty_points' => $guest->loyalty_points ?? 0,
            'total_stays' => $guest->total_stays ?? 0,
            'total_spent' => $guest->total_spent ?? 0,
            'notes' => $guest->notes,
            'created_at' => $guest->created_at?->toIso8601String(),
            'updated_at' => $guest->updated_at?->toIso8601String(),
        ];

        return $document;
    }
}