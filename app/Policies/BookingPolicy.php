<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BookingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('booking:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Booking $booking): bool
    {
        return $user->can('booking:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('booking:create') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Booking $booking): bool
    {
        // Admin can update any booking
        if ($user->hasRole('admin')) {
            return true;
        }

        // Check-in clerk can update check-ins
        if ($user->can('booking:checkin') && $booking->status === 'confirmed') {
            return true;
        }

        // Regular users can only update their own bookings
        if ($booking->user_id === $user->id && $user->can('booking:update')) {
            return true;
        }

        return $user->can('booking:update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Booking $booking): bool
    {
        // Admin can delete any booking
        if ($user->hasRole('admin')) {
            return true;
        }

        // Can only delete pending or cancelled bookings
        if (in_array($booking->status, ['pending', 'cancelled'])) {
            return $user->can('booking:delete');
        }

        return false;
    }

    /**
     * Determine whether the user can check in.
     */
    public function checkIn(User $user, Booking $booking): bool
    {
        return $user->can('booking:checkin') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can check out.
     */
    public function checkOut(User $user, Booking $booking): bool
    {
        return $user->can('booking:checkout') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can cancel.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        // Guests can cancel their own pending bookings
        if ($booking->user_id === $user->id && in_array($booking->status, ['pending', 'confirmed'])) {
            return true;
        }

        return $user->can('booking:cancel');
    }
}