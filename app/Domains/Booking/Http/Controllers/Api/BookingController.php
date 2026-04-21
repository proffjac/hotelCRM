<?php

namespace App\Domains\Booking\Http\Controllers\Api;

use App\Domains\Booking\Exceptions\BookingAlreadyCheckedInException;
use App\Domains\Booking\Exceptions\InvalidBookingStatusTransitionException;
use App\Domains\Booking\Exceptions\RoomNotAvailableException;
use App\Domains\Booking\Http\Requests\CreateBookingRequest;
use App\Domains\Booking\Http\Requests\UpdateBookingRequest;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Repositories\BookingRepository;
use App\Domains\Booking\Resources\BookingCollection;
use App\Domains\Booking\Resources\BookingResource;
use App\Domains\Booking\Services\BookingService;
use App\Domains\Room\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BookingController
{
    public function __construct(
        protected BookingService $bookingService,
        protected BookingRepository $bookingRepository
    ) {}

    /**
     * Display a listing of bookings.
     */
    public function index(Request $request): BookingCollection
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only([
            'status', 'guest_id', 'room_id', 
            'check_in_from', 'check_in_to',
            'check_out_from', 'check_out_to',
            'booking_type', 'source'
        ]);

        $bookings = $this->bookingRepository->paginate($perPage, $filters);

        return new BookingCollection($bookings);
    }

    /**
     * Store a newly created booking.
     */
    public function store(CreateBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->createBooking(
                $request->input('guest_id'),
                $request->input('room_id'),
                $request->validated()
            );

            $booking->load(['guest', 'room', 'services']);

            return response()->json([
                'success' => true,
                'message' => 'Booking created successfully',
                'data' => new BookingResource($booking),
            ], 201);

        } catch (RoomNotAvailableException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'room_not_available',
                'details' => $e->getErrorData(),
            ], 409);

        } catch (\Exception $e) {
            Log::error('Failed to create booking via API', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create booking',
                'error' => 'creation_failed',
            ], 500);
        }
    }

    /**
     * Display the specified booking.
     */
    public function show(string $id): JsonResponse
    {
        $booking = $this->bookingRepository->find($id);

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found',
                'error' => 'not_found',
            ], 404);
        }

        $booking->load(['guest', 'room', 'room.category', 'services', 'invoices', 'statusHistory']);

        return response()->json([
            'success' => true,
            'data' => new BookingResource($booking),
        ]);
    }

    /**
     * Update the specified booking.
     */
    public function update(UpdateBookingRequest $request, string $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->updateBooking($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Booking updated successfully',
                'data' => new BookingResource($booking),
            ]);

        } catch (RoomNotAvailableException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'room_not_available',
                'details' => $e->getErrorData(),
            ], 409);

        } catch (InvalidBookingStatusTransitionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'invalid_status_transition',
                'details' => $e->getErrorData(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Failed to update booking via API', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update booking',
                'error' => 'update_failed',
            ], 500);
        }
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $booking = $this->bookingRepository->find($id);

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking not found',
                    'error' => 'not_found',
                ], 404);
            }

            // Only allow deletion of cancelled or checked-out bookings
            if (!in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_CHECKED_OUT])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only cancelled or checked-out bookings can be deleted',
                    'error' => 'invalid_status',
                ], 422);
            }

            $this->bookingRepository->delete($booking);

            return response()->json([
                'success' => true,
                'message' => 'Booking deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete booking via API', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete booking',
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

        $rooms = $this->bookingService->getAvailableRooms($checkIn, $checkOut, $categoryId);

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
                }, $rooms),
            ],
        ]);
    }

    /**
     * Get booking calendar.
     */
    public function calendar(Request $request): JsonResponse
    {
        $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $year = $request->input('year');
        $month = $request->input('month');

        $calendar = $this->bookingService->getBookingCalendar($year, $month);

        return response()->json([
            'success' => true,
            'data' => [
                'year' => $year,
                'month' => $month,
                'bookings' => $calendar,
            ],
        ]);
    }

    /**
     * Confirm a booking.
     */
    public function confirm(string $id): JsonResponse
    {
        try {
            $booking = $this->bookingService->confirmBooking($id);

            return response()->json([
                'success' => true,
                'message' => 'Booking confirmed successfully',
                'data' => new BookingResource($booking),
            ]);

        } catch (InvalidBookingStatusTransitionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'invalid_status_transition',
                'details' => $e->getErrorData(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Failed to confirm booking via API', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm booking',
                'error' => 'confirmation_failed',
            ], 500);
        }
    }

    /**
     * Check in a guest.
     */
    public function checkIn(Request $request, string $id): JsonResponse
    {
        try {
            $staffId = $request->input('staff_id');
            $booking = $this->bookingService->checkIn($id, $staffId);

            return response()->json([
                'success' => true,
                'message' => 'Guest checked in successfully',
                'data' => new BookingResource($booking),
            ]);

        } catch (BookingAlreadyCheckedInException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'already_checked_in',
                'details' => $e->getErrorData(),
            ], 409);

        } catch (InvalidBookingStatusTransitionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'invalid_status_transition',
                'details' => $e->getErrorData(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Failed to check in guest via API', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to check in guest',
                'error' => 'check_in_failed',
            ], 500);
        }
    }

    /**
     * Check out a guest.
     */
    public function checkOut(Request $request, string $id): JsonResponse
    {
        try {
            $staffId = $request->input('staff_id');
            $booking = $this->bookingService->checkOut($id, $staffId);

            return response()->json([
                'success' => true,
                'message' => 'Guest checked out successfully',
                'data' => new BookingResource($booking),
            ]);

        } catch (InvalidBookingStatusTransitionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'invalid_status_transition',
                'details' => $e->getErrorData(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Failed to check out guest via API', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to check out guest',
                'error' => 'check_out_failed',
            ], 500);
        }
    }

    /**
     * Cancel a booking.
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $reason = $request->input('reason');
            $cancelledBy = $request->input('cancelled_by');

            $booking = $this->bookingService->cancelBooking($id, $reason, $cancelledBy);

            return response()->json([
                'success' => true,
                'message' => 'Booking cancelled successfully',
                'data' => new BookingResource($booking),
            ]);

        } catch (InvalidBookingStatusTransitionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'error' => 'invalid_status_transition',
                'details' => $e->getErrorData(),
            ], 422);

        } catch (\Exception $e) {
            Log::error('Failed to cancel booking via API', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel booking',
                'error' => 'cancellation_failed',
            ], 500);
        }
    }
}