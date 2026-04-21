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

class GuestCheckedIn implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The booking instance.
     */
    public Booking $booking;

    /**
     * Check-in timestamp.
     */
    public string $checkedInAt;

    /**
     * Staff member who performed check-in.
     */
    public ?int $staffId;

    /**
     * Create a new event instance.
     */
    public function __construct(
        Booking $booking,
        ?int $staffId = null
    ) {
        $this->booking = $booking;
        $this->checkedInAt = now()->toIso8601String();
        $this->staffId = $staffId;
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
        return 'guest.checked.in';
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
                'phone' => $this->booking->guest->phone,
            ],
            'checked_in_at' => $this->checkedInAt,
            'staff_id' => $this->staffId,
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