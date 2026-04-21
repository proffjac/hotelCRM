<?php

namespace App\Domains\Room\Events;

use App\Domains\Room\Models\Room;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomUpdated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The room instance.
     */
    public Room $room;

    /**
     * Previous room data before update.
     */
    public array $previousData;

    /**
     * Updated data.
     */
    public array $updatedData;

    /**
     * Create a new event instance.
     */
    public function __construct(Room $room, array $previousData, array $updatedData)
    {
        $this->room = $room;
        $this->previousData = $previousData;
        $this->updatedData = $updatedData;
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
     * Get the changed fields.
     */
    public function getChangedFields(): array
    {
        return array_keys($this->updatedData);
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'room.updated';
    }
}