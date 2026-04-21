<?php

namespace App\Domains\Booking\Events;

use App\Domains\Booking\Models\Booking;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingStatusChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The booking instance.
     */
    public Booking $booking;

    /**
     * The previous status.
     */
    public string $previousStatus;

    /**
     * The new status.
     */
    public string $newStatus;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Booking $booking, string $previousStatus, string $newStatus, array $data = [])
    {
        $this->booking = $booking;
        $this->previousStatus = $previousStatus;
        $this->newStatus = $newStatus;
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
     * Check if status changed to a specific value.
     */
    public function changedTo(string $status): bool
    {
        return $this->newStatus === $status;
    }

    /**
     * Check if status changed from a specific value.
     */
    public function changedFrom(string $status): bool
    {
        return $this->previousStatus === $status;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'booking.status_changed';
    }
}