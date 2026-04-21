<?php

namespace App\Domains\Booking\Http\Controllers\Web;

use App\Domains\Booking\Http\Requests\CreateBookingRequest;
use App\Domains\Booking\Http\Requests\UpdateBookingRequest;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Repositories\BookingRepository;
use App\Domains\Booking\Services\BookingService;
use App\Domains\Guest\Models\Guest;
use App\Domains\Room\Models\Room;
use App\Domains\Room\Models\RoomCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class BookingController
{
    public function __construct(
        protected BookingService $bookingService,
        protected BookingRepository $bookingRepository
    ) {}

    /**
     * Display a listing of bookings.
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'check_in_from', 'check_in_to', 'guest_id', 'room_id']);

        $bookings = $this->bookingRepository->paginate(15, $filters);

        return view('bookings.index', [
            'bookings' => $bookings,
            'filters' => $filters,
            'statuses' => [
                Booking::STATUS_PENDING,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CHECKED_IN,
                Booking::STATUS_CHECKED_OUT,
                Booking::STATUS_CANCELLED,
            ],
        ]);
    }

    /**
     * Show the form for creating a new booking.
     */
    public function create(Request $request): View
    {
        $guests = Guest::active()->get(['id', 'first_name', 'last_name', 'email']);
        $categories = RoomCategory::all(['id', 'name', 'base_price']);
        
        $checkIn = $request->input('check_in', now()->format('Y-m-d'));
        $checkOut = $request->input('check_out', now()->addDay()->format('Y-m-d'));
        $categoryId = $request->input('category_id');

        $availableRooms = [];
        if ($checkIn && $checkOut) {
            $availableRooms = $this->bookingService->getAvailableRooms(
                \Carbon\Carbon::parse($checkIn),
                \Carbon\Carbon::parse($checkOut),
                $categoryId
            );
        }

        return view('bookings.create', [
            'guests' => $guests,
            'categories' => $categories,
            'availableRooms' => $availableRooms,
            'selectedCheckIn' => $checkIn,
            'selectedCheckOut' => $checkOut,
            'selectedCategoryId' => $categoryId,
        ]);
    }

    /**
     * Store a newly created booking.
     */
    public function store(CreateBookingRequest $request): RedirectResponse
    {
        try {
            $booking = $this->bookingService->createBooking(
                $request->input('guest_id'),
                $request->input('room_id'),
                $request->validated()
            );

            return redirect()
                ->route('bookings.show', $booking->id)
                ->with('success', 'Бронирование успешно создано');

        } catch (\Exception $e) {
            Log::error('Failed to create booking', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при создании бронирования: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified booking.
     */
    public function show(string $id): View
    {
        $booking = $this->bookingRepository->findOrFail($id);

        $booking->load(['guest', 'room', 'room.category', 'services', 'invoices', 'statusHistory']);

        return view('bookings.show', [
            'booking' => $booking,
        ]);
    }

    /**
     * Show the form for editing the specified booking.
     */
    public function edit(string $id): View
    {
        $booking = $this->bookingRepository->findOrFail($id);
        
        $guests = Guest::active()->get(['id', 'first_name', 'last_name', 'email']);
        $rooms = Room::active()->with('category')->get(['id', 'room_number', 'category_id']);

        return view('bookings.edit', [
            'booking' => $booking,
            'guests' => $guests,
            'rooms' => $rooms,
        ]);
    }

    /**
     * Update the specified booking.
     */
    public function update(UpdateBookingRequest $request, string $id): RedirectResponse
    {
        try {
            $booking = $this->bookingService->updateBooking($id, $request->validated());

            return redirect()
                ->route('bookings.show', $booking->id)
                ->with('success', 'Бронирование успешно обновлено');

        } catch (\Exception $e) {
            Log::error('Failed to update booking', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при обновлении бронирования: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified booking.
     */
    public function destroy(string $id): RedirectResponse
    {
        try {
            $booking = $this->bookingRepository->findOrFail($id);
            
            // Only allow deletion of cancelled or checked-out bookings
            if (!in_array($booking->status, [Booking::STATUS_CANCELLED, Booking::STATUS_CHECKED_OUT])) {
                return redirect()
                    ->back()
                    ->with('error', 'Можно удалить только отмененные или завершенные бронирования');
            }

            $this->bookingRepository->delete($booking);

            return redirect()
                ->route('bookings.index')
                ->with('success', 'Бронирование успешно удалено');

        } catch (\Exception $e) {
            Log::error('Failed to delete booking', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при удалении бронирования: ' . $e->getMessage());
        }
    }

    /**
     * Confirm a booking.
     */
    public function confirm(string $id): RedirectResponse
    {
        try {
            $booking = $this->bookingService->confirmBooking($id);

            return redirect()
                ->back()
                ->with('success', 'Бронирование подтверждено');

        } catch (\Exception $e) {
            Log::error('Failed to confirm booking', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при подтверждении: ' . $e->getMessage());
        }
    }

    /**
     * Check in a guest.
     */
    public function checkIn(Request $request, string $id): RedirectResponse
    {
        try {
            $staffId = $request->input('staff_id');
            $booking = $this->bookingService->checkIn($id, $staffId);

            return redirect()
                ->back()
                ->with('success', 'Гость зарегистрирован');

        } catch (\Exception $e) {
            Log::error('Failed to check in guest', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при регистрации: ' . $e->getMessage());
        }
    }

    /**
     * Check out a guest.
     */
    public function checkOut(Request $request, string $id): RedirectResponse
    {
        try {
            $staffId = $request->input('staff_id');
            $booking = $this->bookingService->checkOut($id, $staffId);

            return redirect()
                ->back()
                ->with('success', 'Гость выписан');

        } catch (\Exception $e) {
            Log::error('Failed to check out guest', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при выписке: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a booking.
     */
    public function cancel(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $reason = $request->input('reason');
            $cancelledBy = $request->input('cancelled_by');

            $booking = $this->bookingService->cancelBooking($id, $reason, $cancelledBy);

            return redirect()
                ->route('bookings.show', $id)
                ->with('success', 'Бронирование отменено');

        } catch (\Exception $e) {
            Log::error('Failed to cancel booking', [
                'booking_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при отмене: ' . $e->getMessage());
        }
    }

    /**
     * Get today's check-ins (for dashboard widget).
     */
    public function todayCheckIns(): JsonResponse
    {
        $checkIns = $this->bookingRepository->todayCheckIns()->get();

        return response()->json([
            'count' => $checkIns->count(),
            'bookings' => $checkIns->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_number' => $booking->booking_number,
                    'guest_name' => $booking->guest?->full_name,
                    'room_number' => $booking->room?->room_number,
                    'check_in' => $booking->check_in?->toTimeString(),
                ];
            }),
        ]);
    }

    /**
     * Get today's check-outs (for dashboard widget).
     */
    public function todayCheckOuts(): JsonResponse
    {
        $checkOuts = $this->bookingRepository->todayCheckOuts()->get();

        return response()->json([
            'count' => $checkOuts->count(),
            'bookings' => $checkOuts->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_number' => $booking->booking_number,
                    'guest_name' => $booking->guest?->full_name,
                    'room_number' => $booking->room?->room_number,
                    'check_out' => $booking->check_out?->toTimeString(),
                ];
            }),
        ]);
    }
}