<?php

namespace App\Domains\Room\Http\Controllers\Api;

use App\Domains\Room\Http\Requests\CreateRoomRequest;
use App\Domains\Room\Http\Requests\UpdateRoomRequest;
use App\Domains\Room\Models\Room;
use App\Domains\Room\Repositories\RoomRepository;
use App\Domains\Room\Resources\RoomCollection;
use App\Domains\Room\Resources\RoomResource;
use App\Domains\Room\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RoomApiController
{
    public function __construct(
        protected RoomService $roomService,
        protected RoomRepository $roomRepository
    ) {}

    /**
     * Display a listing of rooms.
     */
    public function index(Request $request): RoomCollection
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only([
            'status', 'category_id', 'floor', 
            'capacity', 'is_active', 'search'
        ]);

        $rooms = $this->roomRepository->paginate($perPage, $filters);

        return new RoomCollection($rooms);
    }

    /**
     * Store a newly created room.
     */
    public function store(CreateRoomRequest $request): JsonResponse
    {
        try {
            $room = $this->roomService->createRoom($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Room created successfully',
                'data' => new RoomResource($room),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create room via API', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create room',
                'error' => 'creation_failed',
            ], 500);
        }
    }

    /**
     * Display the specified room.
     */
    public function show(string $id): JsonResponse
    {
        $room = $this->roomRepository->find($id);

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Room not found',
                'error' => 'not_found',
            ], 404);
        }

        $room->load(['category', 'images', 'maintenanceRecords']);

        return response()->json([
            'success' => true,
            'data' => new RoomResource($room),
        ]);
    }

    /**
     * Update the specified room.
     */
    public function update(UpdateRoomRequest $request, string $id): JsonResponse
    {
        try {
            $room = $this->roomService->updateRoom($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Room updated successfully',
                'data' => new RoomResource($room),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update room via API', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update room',
                'error' => 'update_failed',
            ], 500);
        }
    }

    /**
     * Remove the specified room.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $room = $this->roomRepository->find($id);

            if (!$room) {
                return response()->json([
                    'success' => false,
                    'message' => 'Room not found',
                    'error' => 'not_found',
                ], 404);
            }

            // Check if room has active bookings
            if ($room->bookings()->whereIn('status', ['confirmed', 'checked_in'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete room with active bookings',
                    'error' => 'has_active_bookings',
                ], 422);
            }

            $this->roomService->deleteRoom($id);

            return response()->json([
                'success' => true,
                'message' => 'Room deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete room via API', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete room',
                'error' => 'deletion_failed',
            ], 500);
        }
    }

    /**
     * Search available rooms.
     */
    public function availability(Request $request): JsonResponse
    {
        $request->validate([
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'category_id' => ['nullable', 'uuid', 'exists:room_categories,id'],
        ]);

        $checkIn = \Carbon\Carbon::parse($request->input('check_in'));
        $checkOut = \Carbon\Carbon::parse($request->input('check_out'));
        $categoryId = $request->input('category_id');

        $rooms = $this->roomService->getAvailableRooms($checkIn, $checkOut, $categoryId);

        return response()->json([
            'success' => true,
            'data' => [
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'nights' => $checkIn->diffInDays($checkOut),
                'available_rooms' => array_map(function ($room) {
                    return [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'floor' => $room->floor,
                        'capacity' => $room->capacity,
                        'size' => $room->size,
                        'amenities' => $room->amenities,
                        'category' => $room->category ? [
                            'id' => $room->category->id,
                            'name' => $room->category->name,
                            'base_price' => (float) $room->category->base_price,
                        ] : null,
                    ];
                }, $rooms->all()),
            ],
        ]);
    }

    /**
     * Get room statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->roomService->getRoomStats();

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Schedule maintenance for a room.
     */
    public function scheduleMaintenance(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'in:preventive,corrective,inspection,cleaning,renovation'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'set_room_status' => ['sometimes', 'boolean'],
        ]);

        try {
            $maintenance = $this->roomService->scheduleMaintenance($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Maintenance scheduled successfully',
                'data' => [
                    'id' => $maintenance->id,
                    'room_id' => $maintenance->room_id,
                    'type' => $maintenance->type,
                    'status' => $maintenance->status,
                    'scheduled_date' => $maintenance->scheduled_date?->toDateString(),
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to schedule maintenance via API', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to schedule maintenance',
                'error' => 'scheduling_failed',
            ], 500);
        }
    }

    /**
     * Complete maintenance.
     */
    public function completeMaintenance(string $maintenanceId): JsonResponse
    {
        try {
            $maintenance = $this->roomService->completeMaintenance($maintenanceId);

            return response()->json([
                'success' => true,
                'message' => 'Maintenance completed successfully',
                'data' => [
                    'id' => $maintenance->id,
                    'room_id' => $maintenance->room_id,
                    'type' => $maintenance->type,
                    'status' => $maintenance->status,
                    'completed_date' => $maintenance->completed_date?->toDateString(),
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to complete maintenance via API', [
                'maintenance_id' => $maintenanceId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to complete maintenance',
                'error' => 'completion_failed',
            ], 500);
        }
    }

    /**
     * Update room status.
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:available,occupied,maintenance,cleaning'],
        ]);

        try {
            $room = $this->roomService->updateRoomStatus($id, $request->input('status'));

            return response()->json([
                'success' => true,
                'message' => 'Room status updated successfully',
                'data' => new RoomResource($room),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update room status via API', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update room status',
                'error' => 'status_update_failed',
            ], 500);
        }
    }

    /**
     * Get rooms by category.
     */
    public function byCategory(string $categoryId): JsonResponse
    {
        $rooms = $this->roomService->getRoomsByCategory($categoryId);

        return response()->json([
            'success' => true,
            'data' => RoomResource::collection($rooms),
        ]);
    }

    /**
     * Get rooms by floor.
     */
    public function byFloor(int $floor): JsonResponse
    {
        $rooms = $this->roomService->getRoomsByFloor($floor);

        return response()->json([
            'success' => true,
            'data' => RoomResource::collection($rooms),
        ]);
    }
}