<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService
    ) {}

    /**
     * Display a listing of bookings.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $status = $request->input('status');
            $guestId = $request->input('guest_id');
            $roomId = $request->input('room_id');
            $checkInDate = $request->input('check_in_date');
            $checkOutDate = $request->input('check_out_date');
            $sort = $request->input('sort', 'created_at');
            $direction = $request->input('direction', 'desc');

            $query = Booking::with(['guest', 'room', 'invoices']);

            if ($status) {
                $query->where('status', $status);
            }

            if ($guestId) {
                $query->where('guest_id', $guestId);
            }

            if ($roomId) {
                $query->where('room_id', $roomId);
            }

            if ($checkInDate) {
                $query->whereDate('check_in_date', '>=', $checkInDate);
            }

            if ($checkOutDate) {
                $query->whereDate('check_out_date', '<=', $checkOutDate);
            }

            $bookings = $query->orderBy($sort, $direction)->paginate($perPage);

            return SuccessResponse::paginate($bookings, 'Список бронирований');
        } catch (\Exception $e) {
            return ErrorResponse::send('BOOKING_LIST_ERROR', 'Ошибка получения списка бронирований', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created booking.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'guest_id' => ['required', 'integer', 'exists:guests,id'],
                'room_id' => ['required', 'integer', 'exists:rooms,id'],
                'check_in_date' => ['required', 'date', 'after_or_equal:today'],
                'check_out_date' => ['required', 'date', 'after:check_in_date'],
                'adults' => ['sometimes', 'integer', 'min:1'],
                'children' => ['sometimes', 'integer', 'min:0'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ]);

            $booking = $this->bookingService->create($validated);

            return SuccessResponse::send($booking->load(['guest', 'room']), 'Бронирование успешно создано', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\App\Domains\Booking\Exceptions\RoomNotAvailableException $e) {
            return ErrorResponse::send('ROOM_NOT_AVAILABLE', $e->getMessage(), 409);
        } catch (\Exception $e) {
            return ErrorResponse::send('BOOKING_CREATE_ERROR', 'Ошибка создания бронирования', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified booking.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $booking = Booking::with(['guest', 'room', 'services', 'invoices', 'statusHistory'])->findOrFail($id);

            return SuccessResponse::send($booking, 'Детали бронирования');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('BOOKING_SHOW_ERROR', 'Ошибка получения бронирования', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified booking.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $booking = Booking::findOrFail($id);

            $validated = $request->validate([
                'room_id' => ['sometimes', 'integer', 'exists:rooms,id'],
                'check_in_date' => ['sometimes', 'date'],
                'check_out_date' => ['sometimes', 'date', 'after:check_in_date'],
                'adults' => ['sometimes', 'integer', 'min:1'],
                'children' => ['sometimes', 'integer', 'min:0'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ]);

            $booking = $this->bookingService->update($booking, $validated);

            return SuccessResponse::send($booking->load(['guest', 'room']), 'Бронирование успешно обновлено');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('BOOKING_UPDATE_ERROR', 'Ошибка обновления бронирования', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $booking = Booking::findOrFail($id);

            if (!in_array($booking->status, ['pending', 'cancelled'])) {
                return ErrorResponse::send('BOOKING_CANNOT_DELETE', 'Невозможно удалить бронирование в текущем статусе', null, 400);
            }

            $booking->delete();

            return SuccessResponse::send(null, 'Бронирование успешно удалено');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('BOOKING_DELETE_ERROR', 'Ошибка удаления бронирования', $e->getMessage(), 500);
        }
    }

    /**
     * Check in guest.
     */
    public function checkIn(Request $request, int $id): JsonResponse
    {
        try {
            $booking = Booking::findOrFail($id);

            $validated = $request->validate([
                'actual_check_in' => ['sometimes', 'date'],
            ]);

            $actualCheckIn = $validated['actual_check_in'] ?? now();

            $booking = $this->bookingService->checkIn($booking, $actualCheckIn);

            return SuccessResponse::send($booking->load(['guest', 'room']), 'Гость успешно зарегистрирован');
        } catch (\App\Domains\Booking\Exceptions\BookingAlreadyCheckedInException $e) {
            return ErrorResponse::send('ALREADY_CHECKED_IN', $e->getMessage(), 400);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('CHECK_IN_ERROR', 'Ошибка регистрации', $e->getMessage(), 500);
        }
    }

    /**
     * Check out guest.
     */
    public function checkOut(Request $request, int $id): JsonResponse
    {
        try {
            $booking = Booking::findOrFail($id);

            $validated = $request->validate([
                'actual_check_out' => ['sometimes', 'date'],
            ]);

            $actualCheckOut = $validated['actual_check_out'] ?? now();

            $booking = $this->bookingService->checkOut($booking, $actualCheckOut);

            return SuccessResponse::send($booking->load(['guest', 'room']), 'Гость успешно выписан');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('CHECK_OUT_ERROR', 'Ошибка выписки', $e->getMessage(), 500);
        }
    }

    /**
     * Cancel booking.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        try {
            $booking = Booking::findOrFail($id);

            $validated = $request->validate([
                'reason' => ['nullable', 'string', 'max:500'],
            ]);

            $booking = $this->bookingService->cancel($booking, $validated['reason'] ?? null);

            return SuccessResponse::send($booking->load(['guest', 'room']), 'Бронирование отменено');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\App\Domains\Booking\Exceptions\InvalidBookingStatusTransitionException $e) {
            return ErrorResponse::send('INVALID_STATUS_TRANSITION', $e->getMessage(), 400);
        } catch (\Exception $e) {
            return ErrorResponse::send('CANCEL_ERROR', 'Ошибка отмены бронирования', $e->getMessage(), 500);
        }
    }

    /**
     * Get booking status history.
     */
    public function statusHistory(int $id): JsonResponse
    {
        try {
            $booking = Booking::findOrFail($id);

            $history = $booking->statusHistory()->orderBy('created_at', 'desc')->get();

            return SuccessResponse::send($history, 'История статусов бронирования');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Бронирование не найдено', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('STATUS_HISTORY_ERROR', 'Ошибка получения истории', $e->getMessage(), 500);
        }
    }
}