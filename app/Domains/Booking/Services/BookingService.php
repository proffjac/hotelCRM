<?php

namespace App\Domains\Booking\Services;

use App\Domains\Booking\Events\BookingCancelled;
use App\Domains\Booking\Events\BookingCheckedIn;
use App\Domains\Booking\Events\BookingCheckedOut;
use App\Domains\Booking\Events\BookingCreated;
use App\Domains\Booking\Events\BookingStatusChanged;
use App\Domains\Booking\Events\BookingUpdated;
use App\Domains\Booking\Exceptions\BookingAlreadyCheckedInException;
use App\Domains\Booking\Exceptions\InvalidBookingStatusTransitionException;
use App\Domains\Booking\Exceptions\RoomNotAvailableException;
use App\Domains\Booking\Jobs\ProcessBookingCheckout;
use App\Domains\Booking\Jobs\SendBookingConfirmationEmail;
use App\Domains\Booking\Jobs\SendBookingReminderEmail;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingStatusHistory;
use App\Domains\Booking\Repositories\BookingRepository;
use App\Domains\Guest\Models\Guest;
use App\Domains\Room\Models\Room;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingService
{
    public function __construct(
        protected BookingRepository $repository
    ) {}

    /**
     * Create a new booking.
     *
     * @throws RoomNotAvailableException
     */
    public function createBooking(string $guestId, string $roomId, array $data): Booking
    {
        $checkIn = \Carbon\Carbon::parse($data['check_in']);
        $checkOut = \Carbon\Carbon::parse($data['check_out']);

        // Check room availability
        if (!$this->repository->isRoomAvailable($roomId, $checkIn, $checkOut)) {
            throw new RoomNotAvailableException(
                $roomId,
                $checkIn->toIso8601String(),
                $checkOut->toIso8601String()
            );
        }

        // Validate guest
        $guest = Guest::findOrFail($guestId);
        if ($guest->isBlacklisted()) {
            throw new \Exception('Guest is blacklisted');
        }

        // Validate room
        $room = Room::findOrFail($roomId);
        if (!$room->is_active) {
            throw new \Exception('Room is not active');
        }

        return DB::transaction(function () use ($guestId, $roomId, $data, $checkIn, $checkOut, $guest, $room) {
            // Generate booking number
            $bookingNumber = $this->generateBookingNumber();

            // Calculate total amount
            $totalAmount = $this->calculateTotal($guestId, $data);

            // Create booking
            $booking = $this->repository->create([
                'booking_number' => $bookingNumber,
                'guest_id' => $guestId,
                'room_id' => $roomId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $data['adults'] ?? 1,
                'children' => $data['children'] ?? 0,
                'infants' => $data['infants'] ?? 0,
                'booking_type' => $data['booking_type'] ?? Booking::TYPE_DIRECT,
                'source' => $data['source'] ?? 'direct',
                'agency_name' => $data['agency_name'] ?? null,
                'corporate_id' => $data['corporate_id'] ?? null,
                'status' => Booking::STATUS_PENDING,
                'special_requests' => $data['special_requests'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'total_amount' => $totalAmount['total'],
                'discount_amount' => $totalAmount['discount'] ?? 0,
                'tax_amount' => $totalAmount['tax'] ?? 0,
                'paid_amount' => $totalAmount['paid'] ?? 0,
            ]);

            // Add services if provided
            if (isset($data['services']) && is_array($data['services'])) {
                foreach ($data['services'] as $serviceId => $serviceData) {
                    $booking->services()->attach($serviceId, [
                        'quantity' => $serviceData['quantity'] ?? 1,
                        'price' => $serviceData['price'] ?? 0,
                        'notes' => $serviceData['notes'] ?? null,
                    ]);
                }
            }

            // Record status history
            $this->recordStatusHistory($booking, Booking::STATUS_PENDING, 'Booking created');

            // Dispatch event
            BookingCreated::dispatch($booking, $data);

            // Send confirmation email
            SendBookingConfirmationEmail::dispatch($booking, $guest);

            Log::info('Booking created successfully', [
                'booking_id' => $booking->id,
                'booking_number' => $bookingNumber,
                'guest_id' => $guestId,
                'room_id' => $roomId,
            ]);

            return $booking->fresh(['guest', 'room', 'services']);
        });
    }

    /**
     * Update a booking.
     */
    public function updateBooking(string $bookingId, array $data): Booking
    {
        $booking = $this->repository->findOrFail($bookingId);

        // Store previous data for event
        $previousData = $booking->toArray();

        // Check if room change is requested
        if (isset($data['room_id']) && $data['room_id'] !== $booking->room_id) {
            $checkIn = \Carbon\Carbon::parse($data['check_in'] ?? $booking->check_in);
            $checkOut = \Carbon\Carbon::parse($data['check_out'] ?? $booking->check_out);

            if (!$this->repository->isRoomAvailable($data['room_id'], $checkIn, $checkOut, $bookingId)) {
                throw new RoomNotAvailableException(
                    $data['room_id'],
                    $checkIn->toIso8601String(),
                    $checkOut->toIso8601String()
                );
            }
        }

        // Recalculate if dates or room changed
        if (isset($data['check_in']) || isset($data['check_out']) || isset($data['room_id'])) {
            $totalAmount = $this->calculateTotal($booking->guest_id, array_merge($data, [
                'room_id' => $data['room_id'] ?? $booking->room_id,
            ]));
            $data['total_amount'] = $totalAmount['total'];
            $data['discount_amount'] = $totalAmount['discount'] ?? 0;
            $data['tax_amount'] = $totalAmount['tax'] ?? 0;
        }

        $booking = $this->repository->update($booking, $data);

        // Record status history if status changed
        if (isset($data['status']) && $data['status'] !== $previousData['status']) {
            $this->recordStatusHistory($booking, $data['status'], 'Booking updated');
            BookingStatusChanged::dispatch($booking, $previousData['status'], $data['status']);
        }

        BookingUpdated::dispatch($booking, $previousData, $data);

        Log::info('Booking updated successfully', [
            'booking_id' => $booking->id,
            'changes' => array_keys($data),
        ]);

        return $booking;
    }

    /**
     * Cancel a booking.
     */
    public function cancelBooking(string $bookingId, string $reason, ?string $cancelledBy = null): Booking
    {
        $booking = $this->repository->findOrFail($bookingId);

        $previousStatus = $booking->status;

        // Validate transition
        $allowedTransitions = ['pending', 'confirmed', 'no_show'];
        if (!in_array($booking->status, $allowedTransitions)) {
            throw new InvalidBookingStatusTransitionException(
                $bookingId,
                $booking->status,
                Booking::STATUS_CANCELLED
            );
        }

        $booking = DB::transaction(function () use ($booking, $reason, $cancelledBy) {
            $booking->status = Booking::STATUS_CANCELLED;
            $booking->cancelled_at = now();
            $booking->cancellation_reason = $reason;
            $booking->save();

            // Release room if it was occupied
            if ($booking->room) {
                $booking->room->status = Room::STATUS_AVAILABLE;
                $booking->room->save();
            }

            $this->recordStatusHistory($booking, Booking::STATUS_CANCELLED, $reason, $cancelledBy);

            return $booking;
        });

        BookingStatusChanged::dispatch($booking, $previousStatus, Booking::STATUS_CANCELLED);
        BookingCancelled::dispatch($booking, $reason, $cancelledBy);

        Log::info('Booking cancelled', [
            'booking_id' => $booking->id,
            'reason' => $reason,
            'cancelled_by' => $cancelledBy,
        ]);

        return $booking;
    }

    /**
     * Confirm a booking.
     */
    public function confirmBooking(string $bookingId): Booking
    {
        $booking = $this->repository->findOrFail($bookingId);

        $previousStatus = $booking->status;

        // Validate transition
        if ($booking->status !== Booking::STATUS_PENDING) {
            throw new InvalidBookingStatusTransitionException(
                $bookingId,
                $booking->status,
                Booking::STATUS_CONFIRMED
            );
        }

        $booking = DB::transaction(function () use ($booking) {
            $booking->status = Booking::STATUS_CONFIRMED;
            $booking->confirmed_at = now();
            $booking->save();

            $this->recordStatusHistory($booking, Booking::STATUS_CONFIRMED, 'Booking confirmed');

            return $booking;
        });

        BookingStatusChanged::dispatch($booking, $previousStatus, Booking::STATUS_CONFIRMED);

        Log::info('Booking confirmed', [
            'booking_id' => $booking->id,
            'booking_number' => $booking->booking_number,
        ]);

        // Send reminder email
        SendBookingReminderEmail::dispatch($booking);

        return $booking;
    }

    /**
     * Check in a guest.
     *
     * @throws BookingAlreadyCheckedInException
     * @throws InvalidBookingStatusTransitionException
     */
    public function checkIn(string $bookingId, ?string $staffId = null): Booking
    {
        $booking = $this->repository->findOrFail($bookingId);

        // Check if already checked in
        if ($booking->isCheckedIn()) {
            throw new BookingAlreadyCheckedInException(
                $bookingId,
                $booking->checked_in_at->toIso8601String()
            );
        }

        // Validate transition - must be confirmed to check in
        if ($booking->status !== Booking::STATUS_CONFIRMED) {
            throw new InvalidBookingStatusTransitionException(
                $bookingId,
                $booking->status,
                Booking::STATUS_CHECKED_IN
            );
        }

        $previousStatus = $booking->status;

        $booking = DB::transaction(function () use ($booking, $staffId) {
            $booking->status = Booking::STATUS_CHECKED_IN;
            $booking->checked_in_at = now();
            $booking->save();

            // Update room status to occupied
            if ($booking->room) {
                $booking->room->status = Room::STATUS_OCCUPIED;
                $booking->room->save();
            }

            $this->recordStatusHistory($booking, Booking::STATUS_CHECKED_IN, 'Guest checked in', $staffId);

            return $booking;
        });

        BookingStatusChanged::dispatch($booking, $previousStatus, Booking::STATUS_CHECKED_IN);
        BookingCheckedIn::dispatch($booking, now()->toIso8601String(), $staffId);

        Log::info('Guest checked in', [
            'booking_id' => $booking->id,
            'room_id' => $booking->room_id,
            'staff_id' => $staffId,
        ]);

        return $booking;
    }

    /**
     * Check out a guest.
     *
     * @throws InvalidBookingStatusTransitionException
     */
    public function checkOut(string $bookingId, ?string $staffId = null): Booking
    {
        $booking = $this->repository->findOrFail($bookingId);

        // Validate transition - must be checked in to check out
        if ($booking->status !== Booking::STATUS_CHECKED_IN) {
            throw new InvalidBookingStatusTransitionException(
                $bookingId,
                $booking->status,
                Booking::STATUS_CHECKED_OUT
            );
        }

        $previousStatus = $booking->status;

        // Process checkout through job for background processing
        ProcessBookingCheckout::dispatch($booking, $staffId);

        // Also update synchronously for immediate response
        $booking = DB::transaction(function () use ($booking, $staffId) {
            $booking->status = Booking::STATUS_CHECKED_OUT;
            $booking->checked_out_at = now();
            $booking->save();

            // Update room status to available
            if ($booking->room) {
                $booking->room->status = Room::STATUS_AVAILABLE;
                $booking->room->save();
            }

            $this->recordStatusHistory($booking, Booking::STATUS_CHECKED_OUT, 'Guest checked out', $staffId);

            return $booking;
        });

        BookingStatusChanged::dispatch($booking, $previousStatus, Booking::STATUS_CHECKED_OUT);

        Log::info('Guest checked out', [
            'booking_id' => $booking->id,
            'room_id' => $booking->room_id,
            'staff_id' => $staffId,
        ]);

        return $booking;
    }

    /**
     * Get available rooms.
     */
    public function getAvailableRooms(
        \DateTimeInterface $checkIn,
        \DateTimeInterface $checkOut,
        ?string $categoryId = null
    ): array {
        // Get all active rooms
        $query = Room::active();

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $rooms = $query->get();

        // Filter out rooms that are not available for the date range
        $availableRooms = [];

        foreach ($rooms as $room) {
            if ($this->repository->isRoomAvailable($room->id, $checkIn, $checkOut)) {
                $availableRooms[] = $room;
            }
        }

        return $availableRooms;
    }

    /**
     * Calculate total for a booking.
     */
    public function calculateTotal(string $guestId, array $services = []): array
    {
        $guest = Guest::find($guestId);
        
        $subtotal = 0;
        $discount = 0;
        $tax = 0;
        $paid = 0;

        // Calculate room cost
        if (isset($services['room_id'])) {
            $room = Room::find($services['room_id']);
            if ($room) {
                $checkIn = \Carbon\Carbon::parse($services['check_in']);
                $checkOut = \Carbon\Carbon::parse($services['check_out']);
                $nights = $checkIn->diffInDays($checkOut);

                $roomPrice = $room->category->base_price ?? 0;
                $subtotal += $roomPrice * $nights;
            }
        }

        // Add services cost
        if (isset($services['services']) && is_array($services['services'])) {
            foreach ($services['services'] as $serviceId => $serviceData) {
                $quantity = $serviceData['quantity'] ?? 1;
                $price = $serviceData['price'] ?? 0;
                $subtotal += $price * $quantity;
            }
        }

        // Apply loyalty discount
        if ($guest && $guest->loyalty_level) {
            $discountRates = [
                Guest::LOYALTY_BRONZE => 0.05,
                Guest::LOYALTY_SILVER => 0.10,
                Guest::LOYALTY_GOLD => 0.15,
                Guest::LOYALTY_PLATINUM => 0.20,
            ];
            $discountRate = $discountRates[$guest->loyalty_level] ?? 0;
            $discount = $subtotal * $discountRate;
        }

        // Calculate tax
        $taxableAmount = $subtotal - $discount;
        $tax = $taxableAmount * 0.18; // 18% tax

        // Calculate total
        $total = $taxableAmount + $tax;

        return [
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'tax' => round($tax, 2),
            'total' => round($total, 2),
            'paid' => $paid,
        ];
    }

    /**
     * Get booking calendar.
     */
    public function getBookingCalendar(int $year, int $month): array
    {
        $bookings = $this->repository->getCalendar($year, $month);

        $calendar = [];

        foreach ($bookings as $booking) {
            $calendar[] = [
                'id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'guest' => $booking->guest ? [
                    'id' => $booking->guest->id,
                    'name' => $booking->guest->full_name,
                ] : null,
                'room' => $booking->room ? [
                    'id' => $booking->room->id,
                    'room_number' => $booking->room->room_number,
                ] : null,
                'check_in' => $booking->check_in->toIso8601String(),
                'check_out' => $booking->check_out->toIso8601String(),
                'status' => $booking->status,
                'nights' => $booking->nights,
            ];
        }

        return $calendar;
    }

    /**
     * Generate unique booking number.
     */
    protected function generateBookingNumber(): string
    {
        $prefix = 'BK';
        $date = now()->format('Ymd');
        $random = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);

        return "{$prefix}{$date}{$random}";
    }

    /**
     * Record status history.
     */
    protected function recordStatusHistory(
        Booking $booking,
        string $status,
        ?string $notes = null,
        ?string $changedBy = null
    ): void {
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'status' => $status,
            'notes' => $notes,
            'changed_by' => $changedBy,
        ]);
    }
}