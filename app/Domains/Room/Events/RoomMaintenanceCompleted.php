<?php

namespace App\Domains\Room\Events;

use App\Domains\Room\Models\Room;
use App\Domains\Room\Models\RoomMaintenance;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomMaintenanceCompleted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * The room instance.
     */
    public Room $room;

    /**
     * The maintenance record.
     */
    public RoomMaintenance $maintenance;

    /**
     * Additional data for the event.
     */
    public array $data;

    /**
     * Create a new event instance.
     */
    public function __construct(Room $room, RoomMaintenance $maintenance, array $data = [])
    {
        $this->room = $room;
        $this->maintenance = $maintenance;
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
     * Get the maintenance ID.
     */
    public function getMaintenanceId(): string
    {
        return $this->maintenance->id;
    }

    /**
     * Get the maintenance type.
     */
    public function getMaintenanceType(): string
    {
        return $this->maintenance->type;
    }

    /**
     * Get the completed date.
     */
    public function getCompletedDate(): \Carbon\Carbon
    {
        return $this->maintenance->completed_date;
    }

    /**
     * Get the event name for logging.
     */
    public function getEventName(): string
    {
        return 'room.maintenance_completed';
    }
}