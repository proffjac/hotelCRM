<?php

namespace App\Observers\Elasticsearch;

use App\Domains\Booking\Models\Booking;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Support\Facades\Log;

/**
 * Observer для автоматической индексации бронирований в Elasticsearch
 */
class BookingObserver
{
    /**
     * @var ElasticsearchService
     */
    protected ElasticsearchService $elasticsearch;

    /**
     * @var string
     */
    protected string $index = 'bookings';

    /**
     * @param ElasticsearchService $elasticsearch
     */
    public function __construct(ElasticsearchService $elasticsearch)
    {
        $this->elasticsearch = $elasticsearch;
    }

    /**
     * Handle the Booking "created" event.
     */
    public function created(Booking $booking): void
    {
        $this->indexBooking($booking);
    }

    /**
     * Handle the Booking "updated" event.
     */
    public function updated(Booking $booking): void
    {
        $this->indexBooking($booking);
    }

    /**
     * Handle the Booking "deleted" event.
     */
    public function deleted(Booking $booking): void
    {
        $this->removeFromIndex($booking);
    }

    /**
     * Handle the Booking "restored" event.
     */
    public function restored(Booking $booking): void
    {
        $this->indexBooking($booking);
    }

    /**
     * Handle the Booking "force deleted" event.
     */
    public function forceDeleted(Booking $booking): void
    {
        $this->removeFromIndex($booking);
    }

    /**
     * Индексировать бронирование в Elasticsearch.
     *
     * @param Booking $booking
     * @return void
     */
    protected function indexBooking(Booking $booking): void
    {
        try {
            // Проверяем, существует ли индекс
            if (!$this->elasticsearch->indexExists($this->index)) {
                Log::warning("Elasticsearch index '{$this->index}' does not exist. Skipping indexing.");
                return;
            }

            $document = $this->transformToDocument($booking);

            $result = $this->elasticsearch->index(
                $this->index,
                $booking->id,
                $document,
                true
            );

            if ($result['success']) {
                Log::debug("Booking {$booking->id} indexed successfully");
            } else {
                Log::error("Failed to index booking {$booking->id}: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error indexing booking {$booking->id}: {$e->getMessage()}");
        }
    }

    /**
     * Удалить бронирование из индекса Elasticsearch.
     *
     * @param Booking $booking
     * @return void
     */
    protected function removeFromIndex(Booking $booking): void
    {
        try {
            $result = $this->elasticsearch->delete($this->index, $booking->id, true);

            if ($result['success']) {
                Log::debug("Booking {$booking->id} removed from index");
            } else {
                Log::error("Failed to remove booking {$booking->id} from index: {$result['message']}");
            }
        } catch (\Exception $e) {
            Log::error("Error removing booking {$booking->id} from index: {$e->getMessage()}");
        }
    }

    /**
     * Преобразовать модель Booking в документ для Elasticsearch.
     *
     * @param Booking $booking
     * @return array
     */
    protected function transformToDocument(Booking $booking): array
    {
        $document = [
            'id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'guest_id' => $booking->guest_id,
            'room_id' => $booking->room_id,
            'check_in' => $booking->check_in?->toIso8601String(),
            'check_out' => $booking->check_out?->toIso8601String(),
            'adults' => $booking->adults,
            'children' => $booking->children ?? 0,
            'infants' => $booking->infants ?? 0,
            'booking_type' => $booking->booking_type,
            'source' => $booking->source,
            'status' => $booking->status,
            'special_requests' => $booking->special_requests,
            'internal_notes' => $booking->internal_notes,
            'created_at' => $booking->created_at?->toIso8601String(),
            'updated_at' => $booking->updated_at?->toIso8601String(),
        ];

        // Добавляем информацию о госте, если есть связь
        if ($booking->relationLoaded('guest') && $booking->guest) {
            $document['guest_name'] = trim("{$booking->guest->first_name} {$booking->guest->last_name}");
            $document['guest_email'] = $booking->guest->email;
            $document['guest_phone'] = $booking->guest->phone;
        }

        // Добавляем информацию о комнате, если есть связь
        if ($booking->relationLoaded('room') && $booking->room) {
            $document['room_number'] = $booking->room->room_number;
            $document['room_floor'] = $booking->room->floor;
            $document['room_capacity'] = $booking->room->capacity;
        }

        // Добавляем общую стоимость, если есть
        if (isset($booking->total_price)) {
            $document['total_price'] = $booking->total_price;
        }

        return $document;
    }
}