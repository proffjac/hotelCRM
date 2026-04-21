<?php

namespace App\Domains\Booking\Repositories;

use App\Domains\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class BookingRepository
{
    /**
     * Find booking by ID.
     */
    public function find(string $id): ?Booking
    {
        return Booking::with(['guest', 'room', 'services', 'invoices'])->find($id);
    }

    /**
     * Find booking by ID or fail.
     */
    public function findOrFail(string $id): Booking
    {
        return Booking::with(['guest', 'room', 'services', 'invoices'])->findOrFail($id);
    }

    /**
     * Find booking by booking number.
     */
    public function findByNumber(string $bookingNumber): ?Booking
    {
        return Booking::with(['guest', 'room', 'services'])
            ->where('booking_number', $bookingNumber)
            ->first();
    }

    /**
     * Get all bookings with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Booking::with(['guest', 'room']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all bookings.
     */
    public function all(array $filters = []): Collection
    {
        $query = Booking::with(['guest', 'room']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Create a new booking.
     */
    public function create(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $booking = Booking::create($data);
            
            if (isset($data['services'])) {
                $booking->services()->attach($data['services']);
            }

            return $booking->fresh(['guest', 'room', 'services']);
        });
    }

    /**
     * Update a booking.
     */
    public function update(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            $booking->update($data);

            if (isset($data['services'])) {
                $booking->services()->sync($data['services']);
            }

            return $booking->fresh(['guest', 'room', 'services']);
        });
    }

    /**
     * Delete a booking.
     */
    public function delete(Booking $booking): bool
    {
        return DB::transaction(function () use ($booking) {
            $booking->services()->detach();
            return $booking->delete();
        });
    }

    /**
     * Get active bookings.
     */
    public function active(): Builder
    {
        return Booking::whereIn('status', [
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN,
        ])->with(['guest', 'room']);
    }

    /**
     * Get today's check-ins.
     */
    public function todayCheckIns(): Builder
    {
        return Booking::whereDate('check_in', now()->toDateString())
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])
            ->with(['guest', 'room']);
    }

    /**
     * Get today's check-outs.
     */
    public function todayCheckOuts(): Builder
    {
        return Booking::whereDate('check_out', now()->toDateString())
            ->where('status', Booking::STATUS_CHECKED_IN)
            ->with(['guest', 'room']);
    }

    /**
     * Get bookings by status.
     */
    public function byStatus(string $status): Builder
    {
        return Booking::where('status', $status)->with(['guest', 'room']);
    }

    /**
     * Get bookings by date range.
     */
    public function byDateRange(\DateTimeInterface $start, \DateTimeInterface $end): Builder
    {
        return Booking::whereBetween('check_in', [$start, $end])
            ->orWhereBetween('check_out', [$start, $end])
            ->with(['guest', 'room']);
    }

    /**
     * Get bookings by guest.
     */
    public function byGuest(string $guestId): Builder
    {
        return Booking::where('guest_id', $guestId)->with(['guest', 'room', 'services']);
    }

    /**
     * Get bookings by room.
     */
    public function byRoom(string $roomId): Builder
    {
        return Booking::where('room_id', $roomId)->with(['guest']);
    }

    /**
     * Search bookings.
     */
    public function search(string $query): Builder
    {
        return Booking::where(function ($q) use ($query) {
            $q->where('booking_number', 'like', "%{$query}%")
              ->orWhereHas('guest', function ($guestQuery) use ($query) {
                  $guestQuery->where('first_name', 'like', "%{$query}%")
                             ->orWhere('last_name', 'like', "%{$query}%")
                             ->orWhere('email', 'like', "%{$query}%")
                             ->orWhere('phone', 'like', "%{$query}%");
              });
        })->with(['guest', 'room']);
    }

    /**
     * Get bookings overlapping with date range.
     */
    public function getOverlappingBookings(
        string $roomId,
        \DateTimeInterface $checkIn,
        \DateTimeInterface $checkOut,
        ?string $excludeBookingId = null
    ): Collection {
        $query = Booking::where('room_id', $roomId)
            ->whereIn('status', [
                Booking::STATUS_PENDING,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CHECKED_IN,
            ])
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->whereBetween('check_in', [$checkIn, $checkOut])
                  ->orWhereBetween('check_out', [$checkIn, $checkOut])
                  ->orWhere(function ($q2) use ($checkIn, $checkOut) {
                      $q2->where('check_in', '<=', $checkIn)
                         ->where('check_out', '>=', $checkOut);
                  });
            });

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->get();
    }

    /**
     * Check if room is available.
     */
    public function isRoomAvailable(
        string $roomId,
        \DateTimeInterface $checkIn,
        \DateTimeInterface $checkOut,
        ?string $excludeBookingId = null
    ): bool {
        $overlapping = $this->getOverlappingBookings($roomId, $checkIn, $checkOut, $excludeBookingId);
        return $overlapping->isEmpty();
    }

    /**
     * Get booking statistics.
     */
    public function getStatistics(?\DateTimeInterface $from = null, ?\DateTimeInterface $to = null): array
    {
        $query = Booking::query();

        if ($from) {
            $query->where('created_at', '>=', $from);
        }

        if ($to) {
            $query->where('created_at', '<=', $to);
        }

        return [
            'total' => (clone $query)->count(),
            'pending' => (clone $query)->where('status', Booking::STATUS_PENDING)->count(),
            'confirmed' => (clone $query)->where('status', Booking::STATUS_CONFIRMED)->count(),
            'checked_in' => (clone $query)->where('status', Booking::STATUS_CHECKED_IN)->count(),
            'checked_out' => (clone $query)->where('status', Booking::STATUS_CHECKED_OUT)->count(),
            'cancelled' => (clone $query)->where('status', Booking::STATUS_CANCELLED)->count(),
            'total_revenue' => (clone $query)->sum('total_amount'),
            'pending_revenue' => (clone $query)->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])->sum('total_amount'),
        ];
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['guest_id'])) {
            $query->where('guest_id', $filters['guest_id']);
        }

        if (isset($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }

        if (isset($filters['check_in_from'])) {
            $query->where('check_in', '>=', $filters['check_in_from']);
        }

        if (isset($filters['check_in_to'])) {
            $query->where('check_in', '<=', $filters['check_in_to']);
        }

        if (isset($filters['check_out_from'])) {
            $query->where('check_out', '>=', $filters['check_out_from']);
        }

        if (isset($filters['check_out_to'])) {
            $query->where('check_out', '<=', $filters['check_out_to']);
        }

        if (isset($filters['booking_type'])) {
            $query->where('booking_type', $filters['booking_type']);
        }

        if (isset($filters['source'])) {
            $query->where('source', $filters['source']);
        }
    }

    /**
     * Get bookings for calendar.
     */
    public function getCalendar(int $year, int $month): Collection
    {
        $start = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return Booking::with(['guest', 'room'])
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('check_in', [$start, $end])
                      ->orWhereBetween('check_out', [$start, $end])
                      ->orWhere(function ($q) use ($start, $end) {
                          $q->where('check_in', '<=', $start)
                            ->where('check_out', '>=', $end);
                      });
            })
            ->orderBy('check_in')
            ->get();
    }
}