<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Room;
use App\Models\RoomMaintenance;
use App\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function __construct(
        protected RoomService $roomService
    ) {}

    /**
     * Display a listing of rooms.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $status = $request->input('status');
            $categoryId = $request->input('category_id');
            $floor = $request->input('floor');

            $query = Room::with(['category', 'images']);

            if ($status) {
                $query->where('status', $status);
            }

            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            if ($floor) {
                $query->where('floor', $floor);
            }

            $rooms = $query->orderBy('room_number')->paginate($perPage);

            return SuccessResponse::paginate($rooms, 'Список номеров');
        } catch (\Exception $e) {
            return ErrorResponse::send('ROOM_LIST_ERROR', 'Ошибка получения списка номеров', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created room.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'room_number' => ['required', 'string', 'unique:rooms,room_number'],
                'floor' => ['required', 'integer', 'min:1'],
                'category_id' => ['required', 'integer', 'exists:room_categories,id'],
                'base_price' => ['sometimes', 'numeric', 'min:0'],
                'capacity' => ['sometimes', 'integer', 'min:1'],
                'amenities' => ['nullable', 'array'],
                'amenities.*' => ['string'],
            ]);

            $room = $this->roomService->create($validated);

            return SuccessResponse::send($room->load(['category', 'images']), 'Номер успешно создан', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('ROOM_CREATE_ERROR', 'Ошибка создания номера', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified room.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $room = Room::with(['category', 'images', 'maintenance' => function ($q) {
                $q->whereNull('completed_at')->orderBy('scheduled_date');
            }])->findOrFail($id);

            return SuccessResponse::send($room, 'Данные номера');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Номер не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('ROOM_SHOW_ERROR', 'Ошибка получения номера', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified room.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $room = Room::findOrFail($id);

            $validated = $request->validate([
                'room_number' => ['sometimes', 'string', 'unique:rooms,room_number,' . $id],
                'floor' => ['sometimes', 'integer', 'min:1'],
                'category_id' => ['sometimes', 'integer', 'exists:room_categories,id'],
                'base_price' => ['sometimes', 'numeric', 'min:0'],
                'capacity' => ['sometimes', 'integer', 'min:1'],
                'status' => ['sometimes', 'string', 'in:available,occupied,maintenance,cleaning'],
                'amenities' => ['nullable', 'array'],
                'amenities.*' => ['string'],
            ]);

            $room = $this->roomService->update($room, $validated);

            return SuccessResponse::send($room->load(['category', 'images']), 'Номер успешно обновлён');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Номер не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('ROOM_UPDATE_ERROR', 'Ошибка обновления номера', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified room.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $room = Room::findOrFail($id);

            if ($room->activeBookings()->count() > 0) {
                return ErrorResponse::send('ROOM_HAS_ACTIVE_BOOKINGS', 'Невозможно удалить номер с активными бронированиями', null, 400);
            }

            $room->delete();

            return SuccessResponse::send(null, 'Номер успешно удалён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Номер не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('ROOM_DELETE_ERROR', 'Ошибка удаления номера', $e->getMessage(), 500);
        }
    }

    /**
     * Check room availability.
     */
    public function availability(Request $request, int $id): JsonResponse
    {
        try {
            $room = Room::findOrFail($id);

            $validated = $request->validate([
                'check_in' => ['required', 'date'],
                'check_out' => ['required', 'date', 'after:check_in'],
            ]);

            $conflictingBookings = $room->getConflictingBookings(
                $validated['check_in'],
                $validated['check_out']
            );

            return SuccessResponse::send([
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'available' => $conflictingBookings->isEmpty(),
                'conflicting_bookings' => $conflictingBookings,
            ], 'Доступность номера');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Номер не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('ROOM_AVAILABILITY_ERROR', 'Ошибка проверки доступности', $e->getMessage(), 500);
        }
    }

    /**
     * Schedule room maintenance.
     */
    public function scheduleMaintenance(Request $request, int $id): JsonResponse
    {
        try {
            $room = Room::findOrFail($id);

            $validated = $request->validate([
                'type' => ['required', 'string', 'in:preventive,repair,cleaning,inspection'],
                'description' => ['nullable', 'string', 'max:500'],
                'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
                'estimated_duration' => ['nullable', 'integer', 'min:1'],
            ]);

            $maintenance = RoomMaintenance::create([
                'room_id' => $room->id,
                'type' => $validated['type'],
                'description' => $validated['description'] ?? null,
                'scheduled_date' => $validated['scheduled_date'],
                'estimated_duration' => $validated['estimated_duration'] ?? null,
                'status' => 'scheduled',
            ]);

            return SuccessResponse::send($maintenance, 'Техобслуживание запланировано', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Номер не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('MAINTENANCE_SCHEDULE_ERROR', 'Ошибка планирования техобслуживания', $e->getMessage(), 500);
        }
    }
}