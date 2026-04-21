<?php

namespace App\Domains\Room\Http\Controllers;

use App\Domains\Room\Http\Requests\CreateRoomRequest;
use App\Domains\Room\Http\Requests\UpdateRoomRequest;
use App\Domains\Room\Models\Room;
use App\Domains\Room\Models\RoomCategory;
use App\Domains\Room\Repositories\RoomRepository;
use App\Domains\Room\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RoomController
{
    public function __construct(
        protected RoomService $roomService,
        protected RoomRepository $roomRepository
    ) {}

    /**
     * Display a listing of rooms.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'category_id', 'floor', 'capacity', 'is_active', 'search']);

        $rooms = $this->roomRepository->paginate(15, $filters);

        $categories = $this->roomRepository->getCategories();

        return view('rooms.index', [
            'rooms' => $rooms,
            'filters' => $filters,
            'categories' => $categories,
            'statuses' => [
                Room::STATUS_AVAILABLE,
                Room::STATUS_OCCUPIED,
                Room::STATUS_MAINTENANCE,
                Room::STATUS_CLEANING,
            ],
        ]);
    }

    /**
     * Show the form for creating a new room.
     */
    public function create(Request $request): View
    {
        $categories = $this->roomRepository->getCategories();
        $floor = $request->input('floor', 1);

        return view('rooms.create', [
            'categories' => $categories,
            'selectedFloor' => $floor,
            'statuses' => [
                Room::STATUS_AVAILABLE,
                Room::STATUS_OCCUPIED,
                Room::STATUS_MAINTENANCE,
                Room::STATUS_CLEANING,
            ],
        ]);
    }

    /**
     * Store a newly created room.
     */
    public function store(CreateRoomRequest $request): RedirectResponse
    {
        try {
            $room = $this->roomService->createRoom($request->validated());

            return redirect()
                ->route('rooms.show', $room->id)
                ->with('success', 'Номер успешно создан');

        } catch (\Exception $e) {
            Log::error('Failed to create room', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при создании номера: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified room.
     */
    public function show(string $id): View
    {
        $room = $this->roomService->getRoomDetails($id);

        return view('rooms.show', [
            'room' => $room,
        ]);
    }

    /**
     * Show the form for editing the specified room.
     */
    public function edit(string $id): View
    {
        $room = $this->roomRepository->findOrFail($id);
        $categories = $this->roomRepository->getCategories();

        return view('rooms.edit', [
            'room' => $room,
            'categories' => $categories,
            'statuses' => [
                Room::STATUS_AVAILABLE,
                Room::STATUS_OCCUPIED,
                Room::STATUS_MAINTENANCE,
                Room::STATUS_CLEANING,
            ],
        ]);
    }

    /**
     * Update the specified room.
     */
    public function update(UpdateRoomRequest $request, string $id): RedirectResponse
    {
        try {
            $room = $this->roomService->updateRoom($id, $request->validated());

            return redirect()
                ->route('rooms.show', $room->id)
                ->with('success', 'Номер успешно обновлен');

        } catch (\Exception $e) {
            Log::error('Failed to update room', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при обновлении номера: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified room.
     */
    public function destroy(string $id): RedirectResponse
    {
        try {
            $room = $this->roomRepository->findOrFail($id);
            
            // Check if room has active bookings
            if ($room->bookings()->whereIn('status', ['confirmed', 'checked_in'])->exists()) {
                return redirect()
                    ->back()
                    ->with('error', 'Нельзя удалить номер с активными бронированиями');
            }

            $this->roomService->deleteRoom($id);

            return redirect()
                ->route('rooms.index')
                ->with('success', 'Номер успешно удален');

        } catch (\Exception $e) {
            Log::error('Failed to delete room', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при удалении номера: ' . $e->getMessage());
        }
    }

    /**
     * Update room status.
     */
    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'in:available,occupied,maintenance,cleaning'],
        ]);

        try {
            $room = $this->roomService->updateRoomStatus($id, $request->input('status'));

            return redirect()
                ->back()
                ->with('success', 'Статус номера обновлен');

        } catch (\Exception $e) {
            Log::error('Failed to update room status', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при обновлении статуса: ' . $e->getMessage());
        }
    }

    /**
     * Schedule maintenance for a room.
     */
    public function scheduleMaintenance(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'type' => ['required', 'in:preventive,corrective,inspection,cleaning,renovation'],
            'description' => ['nullable', 'string', 'max:1000'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'set_room_status' => ['sometimes', 'boolean'],
        ]);

        try {
            $this->roomService->scheduleMaintenance($id, $request->validated());

            return redirect()
                ->back()
                ->with('success', 'Техобслуживание запланировано');

        } catch (\Exception $e) {
            Log::error('Failed to schedule maintenance', [
                'room_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при планировании техобслуживания: ' . $e->getMessage());
        }
    }

    /**
     * Complete maintenance.
     */
    public function completeMaintenance(string $maintenanceId): RedirectResponse
    {
        try {
            $this->roomService->completeMaintenance($maintenanceId);

            return redirect()
                ->back()
                ->with('success', 'Техобслуживание завершено');

        } catch (\Exception $e) {
            Log::error('Failed to complete maintenance', [
                'maintenance_id' => $maintenanceId,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при завершении техобслуживания: ' . $e->getMessage());
        }
    }

    /**
     * Get room statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->roomService->getRoomStats();

        return response()->json($stats);
    }

    /**
     * Search rooms (for autocomplete).
     */
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('q', '');

        if (strlen($query) < 2) {
            return response()->json(['rooms' => []]);
        }

        $rooms = $this->roomService->searchRooms($query);

        return response()->json([
            'rooms' => $rooms->map(fn($room) => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'status' => $room->status,
                'category' => $room->category?->name,
            ]),
        ]);
    }

    /**
     * Get rooms by category.
     */
    public function byCategory(string $categoryId): JsonResponse
    {
        $rooms = $this->roomService->getRoomsByCategory($categoryId);

        return response()->json([
            'rooms' => $rooms->map(fn($room) => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'status' => $room->status,
            ]),
        ]);
    }

    /**
     * Get rooms by floor.
     */
    public function byFloor(int $floor): JsonResponse
    {
        $rooms = $this->roomService->getRoomsByFloor($floor);

        return response()->json([
            'rooms' => $rooms->map(fn($room) => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'status' => $room->status,
            ]),
        ]);
    }
}