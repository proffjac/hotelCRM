<?php

namespace App\Domains\Booking\Events;

use App\Domains\Booking\Models\Booking;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The booking instance.
     */
    public Booking $booking;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Booking $booking, array $data = [])
    {
        $this->booking = $booking;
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
     * Get the guest ID.
     */
    public function getGuestId(): ?string
    {
        return $this->booking->guest_id;
    }

    /**
     * Get the room ID.
     */
    public function getRoomId(): ?string
    {
        return $this->booking->room_id;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'booking.created';
    }
}