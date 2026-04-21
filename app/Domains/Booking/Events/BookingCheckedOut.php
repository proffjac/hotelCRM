<?php

namespace App\Domains\Booking\Events;

use App\Domains\Booking\Models\Booking;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingCheckedOut
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The booking instance.
     */
    public Booking $booking;

    /**
     * The check-out timestamp.
     */
    public string $checkedOutAt;

    /**
     * Staff ID who performed the check-out.
     */
    public ?string $staffId;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Booking $booking, string $checkedOutAt, ?string $staffId = null, array $data = [])
    {
        $this->booking = $booking;
        $this->checkedOutAt = $checkedOutAt;
        $this->staffId = $staffId;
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
        return 'booking.checked_out';
    }
}