<?php

namespace App\Domains\Room\Events;

use App\Domains\Room\Models\Room;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The room instance.
     */
    public Room $room;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Room $room, array $data = [])
    {
        $this->room = $room;
        $this->data = $data;
    }

    /**
     * Get the room ID.
     */
    public function getRoomId(): string
    {
        return $this->room->id;
    }

    /**
     * Get the room number.
     */
    public function getRoomNumber(): string
    {
        return $this->room->room_number;
    }

    /**
     * Get the category ID.
     */
    public function getCategoryId(): ?string
    {
        return $this->room->category_id;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'room.created';
    }
}