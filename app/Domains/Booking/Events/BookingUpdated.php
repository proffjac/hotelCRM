<?php

namespace App\Domains\Booking\Events;

use App\Domains\Booking\Models\Booking;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The booking instance.
     */
    public Booking $booking;

    /**
     * The previous booking data before update.
     */
    public array $previousData;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Booking $booking, array $previousData = [], array $data = [])
    {
        $this->booking = $booking;
        $this->previousData = $previousData;
        $this->data = $data;
    }

    /**
     * Get the booking ID.
     */
    public function getBookingId(): string
    {
        return $this->booking->id;
    }

    /**
     * Get changed fields.
     */
    public function getChangedFields(): array
    {
        return array_keys($this->data);
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'booking.updated';
    }
}