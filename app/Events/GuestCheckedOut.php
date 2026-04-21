<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GuestCheckedOut implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The booking instance.
     */
    public Booking $booking;

    /**
     * Check-out timestamp.
     */
    public string $checkedOutAt;

    /**
     * Staff member who performed check-out.
     */
    public ?int $staffId;

    /**
     * Additional metadata (charges, notes, etc.).
     */
    public array $metadata;

    /**
     * Create a new event instance.
     */
    public function __construct(
        Booking $booking,
        ?int $staffId = null,
        array $metadata = []
    ) {
        $this->booking = $booking;
        $this->checkedOutAt = now()->toIso8601String();
        $this->staffId = $staffId;
        $this->metadata = $metadata;
    }

    /**
     * Get the channels that the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('booking.' . $this->booking->id),
            new PrivateChannel('room.' . $this->booking->room_id),
            new PresenceChannel('room.' . $this->booking->room_id),
            new Channel('bookings'),
            new Channel('rooms'),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'guest.checked.out';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'booking_id' => $this->booking->id,
            'confirmation_code' => $this->booking->confirmation_code,
            'room' => [
                'id' => $this->booking->room->id,
                'room_number' => $this->booking->room->room_number,
                'floor' => $this->booking->room->floor,
            ],
            'guest' => [
                'id' => $this->booking->guest->id,
                'name' => $this->booking->guest->full_name,
                'email' => $this->booking->guest->email,
            ],
            'checked_out_at' => $this->checkedOutAt,
            'staff_id' => $this->staffId,
            'metadata' => $this->metadata,
            'timestamp' => now()->toIso8601String(),
        ];
    }

    /**
     * Determine if this event should broadcast.
     */
    public function broadcastWhen(): bool
    {
        return config('broadcasting.enabled', true);
    }
}