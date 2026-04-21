<?php

namespace App\Domains\Room\Repositories;

use App\Domains\Booking\Models\Booking;
use App\Domains\Room\Models\Room;
use App\Domains\Room\Models\RoomCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class RoomRepository
{
    /**
     * Find room by ID.
     */
    public function find(string $id): ?Room
    {
        return Room::with(['category', 'images', 'maintenanceRecords'])->find($id);
    }

    /**
     * Find room by ID or fail.
     */
    public function findOrFail(string $id): Room
    {
        return Room::with(['category', 'images', 'maintenanceRecords'])->findOrFail($id);
    }

    /**
     * Find room by room number.
     */
    public function findByNumber(string $roomNumber): ?Room
    {
        return Room::with(['category', 'images'])
            ->where('room_number', $roomNumber)
            ->first();
    }

    /**
     * Get all rooms with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Room::with(['category', 'images']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('room_number')->paginate($perPage);
    }

    /**
     * Get all rooms.
     */
    public function all(array $filters = []): Collection
    {
        $query = Room::with(['category', 'images']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('room_number')->get();
    }

    /**
     * Create a new room.
     */
    public function create(array $data): Room
    {
        return DB::transaction(function () use ($data) {
            $room = Room::create($data);

            // Handle images if provided
            if (isset($data['images']) && is_array($data['images'])) {
                foreach ($data['images'] as $imageData) {
                    $room->images()->create($imageData);
                }
            }

            return $room->fresh(['category', 'images']);
        });
    }

    /**
     * Update a room.
     */
    public function update(Room $room, array $data): Room
    {
        return DB::transaction(function () use ($room, $data) {
            $room->update($data);

            // Handle images if provided
            if (isset($data['images'])) {
                // Sync images if provided as array
                if (is_array($data['images'])) {
                    // Delete existing images not in the new list
                    $newImageIds = collect($data['images'])->filter(fn($img) => isset($img['id']))->pluck('id');
                    $room->images()->whereNotIn('id', $newImageIds)->delete();

                    // Update or create images
                    foreach ($data['images'] as $imageData) {
                        if (isset($imageData['id'])) {
                            $room->images()->find($imageData['id'])?->update($imageData);
                        } else {
                            $room->images()->create($imageData);
                        }
                    }
                }
            }

            return $room->fresh(['category', 'images']);
        });
    }

    /**
     * Delete a room.
     */
    public function delete(Room $room): bool
    {
        return DB::transaction(function () use ($room) {
            // Delete associated images
            $room->images()->delete();

            // Delete associated maintenance records
            $room->maintenanceRecords()->delete();

            return $room->delete();
        });
    }

    /**
     * Get available rooms.
     */
    public function available(): Builder
    {
        return Room::available()->with(['category', 'images']);
    }

    /**
     * Get occupied rooms.
     */
    public function occupied(): Builder
    {
        return Room::occupied()->with(['category', 'images']);
    }

    /**
     * Get rooms under maintenance.
     */
    public function maintenance(): Builder
    {
        return Room::maintenance()->with(['category', 'images']);
    }

    /**
     * Get rooms being cleaned.
     */
    public function cleaning(): Builder
    {
        return Room::cleaning()->with(['category', 'images']);
    }

    /**
     * Get rooms by category.
     */
    public function byCategory(string $categoryId): Builder
    {
        return Room::where('category_id', $categoryId)->with(['category', 'images']);
    }

    /**
     * Get rooms by floor.
     */
    public function byFloor(int $floor): Builder
    {
        return Room::onFloor($floor)->with(['category', 'images']);
    }

    /**
     * Get rooms with active bookings.
     */
    public function withActiveBookings(): Builder
    {
        return Room::whereHas('bookings', function ($query) {
            $query->whereIn('status', [
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CHECKED_IN,
            ]);
        })->with(['category', 'images', 'bookings' => function ($query) {
            $query->whereIn('status', [
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CHECKED_IN,
            ])->with('guest');
        }]);
    }

    /**
     * Get rooms needing maintenance.
     */
    public function needingMaintenance(): Builder
    {
        return Room::where(function ($query) {
            $query->where('status', Room::STATUS_MAINTENANCE)
                  ->orWhereHas('currentMaintenance');
        })->with(['category', 'currentMaintenance']);
    }

    /**
     * Search rooms.
     */
    public function search(string $query): Builder
    {
        return Room::where(function ($q) use ($query) {
            $q->where('room_number', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%")
              ->orWhereHas('category', function ($categoryQuery) use ($query) {
                  $categoryQuery->where('name', 'like', "%{$query}%");
              });
        })->with(['category', 'images']);
    }

    /**
     * Get available rooms for date range.
     */
    public function getAvailableForDateRange(
        \DateTimeInterface $checkIn,
        \DateTimeInterface $checkOut,
        ?string $categoryId = null
    ): Collection {
        $query = Room::available()
            ->with(['category', 'images']);

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $rooms = $query->get();

        // Filter out rooms with overlapping bookings
        return $rooms->filter(function ($room) use ($checkIn, $checkOut) {
            $overlappingBookings = Booking::where('room_id', $room->id)
                ->whereIn('status', [
                    Booking::STATUS_PENDING,
                    Booking::STATUS_CONFIRMED,
                    Booking::STATUS_CHECKED_IN,
                ])
                ->where(function ($query) use ($checkIn, $checkOut) {
                    $query->whereBetween('check_in', [$checkIn, $checkOut])
                          ->orWhereBetween('check_out', [$checkIn, $checkOut])
                          ->orWhere(function ($q) use ($checkIn, $checkOut) {
                              $q->where('check_in', '<=', $checkIn)
                                ->where('check_out', '>=', $checkOut);
                          });
                })
                ->exists();

            return !$overlappingBookings;
        });
    }

    /**
     * Get room statistics.
     */
    public function getStatistics(): array
    {
        $totalRooms = Room::count();
        $activeRooms = Room::active()->count();

        return [
            'total' => $totalRooms,
            'active' => $activeRooms,
            'inactive' => $totalRooms - $activeRooms,
            'available' => Room::available()->count(),
            'occupied' => Room::occupied()->count(),
            'maintenance' => Room::maintenance()->count(),
            'cleaning' => Room::cleaning()->count(),
            'by_category' => Room::select('category_id')
                ->active()
                ->groupBy('category_id')
                ->selectRaw('category_id, count(*) as count')
                ->get()
                ->mapWithKeys(fn($item) => [$item->category_id => $item->count]),
            'by_floor' => Room::select('floor')
                ->active()
                ->groupBy('floor')
                ->selectRaw('floor, count(*) as count')
                ->orderBy('floor')
                ->get()
                ->mapWithKeys(fn($item) => [$item->floor => $item->count]),
        ];
    }

    /**
     * Get room categories.
     */
    public function getCategories(): Collection
    {
        return RoomCategory::active()->ordered()->get();
    }

    /**
     * Get category by ID.
     */
    public function findCategory(string $id): ?RoomCategory
    {
        return RoomCategory::find($id);
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['floor'])) {
            $query->where('floor', $filters['floor']);
        }

        if (isset($filters['capacity'])) {
            $query->capacityAtLeast($filters['capacity']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['is_smoking_allowed'])) {
            $query->where('is_smoking_allowed', $filters['is_smoking_allowed']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
    }
}