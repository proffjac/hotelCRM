<?php

namespace App\Domains\Room\Services;

use App\Domains\Room\Events\RoomCreated;
use App\Domains\Room\Events\RoomMaintenanceCompleted;
use App\Domains\Room\Events\RoomMaintenanceScheduled;
use App\Domains\Room\Events\RoomUpdated;
use App\Domains\Room\Models\Room;
use App\Domains\Room\Models\RoomMaintenance;
use App\Domains\Room\Repositories\RoomRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RoomService
{
    public function __construct(
        protected RoomRepository $repository
    ) {}

    /**
     * Create a new room.
     */
    public function createRoom(array $data): Room
    {
        return DB::transaction(function () use ($data) {
            // Generate room number if not provided
            if (!isset($data['room_number'])) {
                $data['room_number'] = $this->generateRoomNumber($data['floor'] ?? 1);
            }

            // Set default status
            $data['status'] = $data['status'] ?? Room::STATUS_AVAILABLE;
            $data['is_active'] = $data['is_active'] ?? true;

            $room = $this->repository->create($data);

            RoomCreated::dispatch($room, $data);

            Log::info('Room created successfully', [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'category_id' => $room->category_id,
            ]);

            return $room->load(['category', 'images']);
        });
    }

    /**
     * Update a room.
     */
    public function updateRoom(string $roomId, array $data): Room
    {
        $room = $this->repository->findOrFail($roomId);
        $previousData = $room->toArray();

        // Check if status change is requested
        $statusChanged = isset($data['status']) && $data['status'] !== $room->status;

        $room = $this->repository->update($room, $data);

        RoomUpdated::dispatch($room, $previousData, $data);

        Log::info('Room updated successfully', [
            'room_id' => $room->id,
            'room_number' => $room->room_number,
            'changes' => array_keys($data),
        ]);

        return $room->load(['category', 'images']);
    }

    /**
     * Delete a room.
     */
    public function deleteRoom(string $roomId): bool
    {
        $room = $this->repository->findOrFail($roomId);

        // Check if room has active bookings
        if ($room->bookings()->whereIn('status', ['confirmed', 'checked_in'])->exists()) {
            throw new \Exception('Cannot delete room with active bookings');
        }

        $result = $this->repository->delete($room);

        Log::info('Room deleted', [
            'room_id' => $roomId,
        ]);

        return $result;
    }

    /**
     * Get rooms by category.
     */
    public function getRoomsByCategory(string $categoryId): \Illuminate\Database\Eloquent\Collection
    {
        return $this->repository->byCategory($categoryId)->get();
    }

    /**
     * Get available rooms for date range.
     */
    public function getAvailableRooms(
        \DateTimeInterface $checkIn,
        \DateTimeInterface $checkOut,
        ?string $categoryId = null
    ): \Illuminate\Database\Eloquent\Collection {
        return $this->repository->getAvailableForDateRange($checkIn, $checkOut, $categoryId);
    }

    /**
     * Get room statistics.
     */
    public function getRoomStats(): array
    {
        return $this->repository->getStatistics();
    }

    /**
     * Schedule maintenance for a room.
     */
    public function scheduleMaintenance(string $roomId, array $data): RoomMaintenance
    {
        $room = $this->repository->findOrFail($roomId);

        // Check if room already has active maintenance
        if ($room->currentMaintenance()->exists()) {
            throw new \Exception('Room already has scheduled maintenance');
        }

        $maintenance = DB::transaction(function () use ($room, $data) {
            $maintenance = $room->maintenanceRecords()->create([
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'scheduled_date' => $data['scheduled_date'],
                'status' => RoomMaintenance::STATUS_SCHEDULED,
            ]);

            // Update room status to maintenance if specified
            if ($data['set_room_status'] ?? false) {
                $room->update(['status' => Room::STATUS_MAINTENANCE]);
            }

            return $maintenance;
        });

        RoomMaintenanceScheduled::dispatch($room, $maintenance, $data);

        Log::info('Room maintenance scheduled', [
            'room_id' => $room->id,
            'maintenance_id' => $maintenance->id,
            'scheduled_date' => $data['scheduled_date'],
        ]);

        return $maintenance;
    }

    /**
     * Complete a maintenance record.
     */
    public function completeMaintenance(string $maintenanceId): RoomMaintenance
    {
        $maintenance = RoomMaintenance::findOrFail($maintenanceId);

        if ($maintenance->status === RoomMaintenance::STATUS_COMPLETED) {
            throw new \Exception('Maintenance is already completed');
        }

        $room = $maintenance->room;

        $maintenance = DB::transaction(function () use ($maintenance, $room) {
            $maintenance->status = RoomMaintenance::STATUS_COMPLETED;
            $maintenance->completed_date = now();
            $maintenance->save();

            // Reset room status to available if it was in maintenance
            if ($room->status === Room::STATUS_MAINTENANCE) {
                // Check if room should be cleaned first
                $hasActiveBookings = $room->bookings()
                    ->whereIn('status', ['confirmed', 'checked_in'])
                    ->whereDate('check_in', '<=', now())
                    ->exists();

                if ($hasActiveBookings) {
                    $room->update(['status' => Room::STATUS_OCCUPIED]);
                } else {
                    $room->update(['status' => Room::STATUS_AVAILABLE]);
                }
            }

            return $maintenance;
        });

        RoomMaintenanceCompleted::dispatch($room, $maintenance);

        Log::info('Room maintenance completed', [
            'room_id' => $room->id,
            'maintenance_id' => $maintenance->id,
        ]);

        return $maintenance->fresh();
    }

    /**
     * Update room status.
     */
    public function updateRoomStatus(string $roomId, string $status): Room
    {
        $room = $this->repository->findOrFail($roomId);
        $previousStatus = $room->status;

        $room->update(['status' => $status]);

        RoomUpdated::dispatch($room, ['status' => $previousStatus], ['status' => $status]);

        Log::info('Room status updated', [
            'room_id' => $room->id,
            'previous_status' => $previousStatus,
            'new_status' => $status,
        ]);

        return $room->fresh(['category', 'images']);
    }

    /**
     * Get room with details.
     */
    public function getRoomDetails(string $roomId): Room
    {
        $room = $this->repository->findOrFail($roomId);
        $room->load(['category', 'images', 'maintenanceRecords' => function ($query) {
            $query->orderBy('scheduled_date', 'desc')->limit(10);
        }, 'bookings' => function ($query) {
            $query->whereIn('status', ['confirmed', 'checked_in'])
                  ->with('guest')
                  ->orderBy('check_in');
        }]);

        return $room;
    }

    /**
     * Search rooms.
     */
    public function searchRooms(string $query): \Illuminate\Database\Eloquent\Collection
    {
        return $this->repository->search($query)->get();
    }

    /**
     * Get rooms by floor.
     */
    public function getRoomsByFloor(int $floor): \Illuminate\Database\Eloquent\Collection
    {
        return $this->repository->byFloor($floor)->get();
    }

    /**
     * Get rooms needing maintenance.
     */
    public function getRoomsNeedingMaintenance(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->repository->needingMaintenance()->get();
    }

    /**
     * Activate a room.
     */
    public function activateRoom(string $roomId): Room
    {
        return $this->updateRoom($roomId, ['is_active' => true]);
    }

    /**
     * Deactivate a room.
     */
    public function deactivateRoom(string $roomId): Room
    {
        return $this->updateRoom($roomId, ['is_active' => false]);
    }

    /**
     * Generate unique room number.
     */
    protected function generateRoomNumber(int $floor): string
    {
        $lastRoom = Room::where('floor', $floor)
            ->orderBy('room_number', 'desc')
            ->first();

        if ($lastRoom) {
            $lastNumber = (int) substr($lastRoom->room_number, -3);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 101;
        }

        return $floor . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
    }
}