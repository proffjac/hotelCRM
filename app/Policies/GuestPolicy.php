<?php

namespace App\Policies;

use App\Models\Guest;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class GuestPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('guest:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Guest $guest): bool
    {
        return $user->can('guest:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('guest:create') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Guest $guest): bool
    {
        return $user->can('guest:update') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Guest $guest): bool
    {
        // Admin can delete any guest
        if ($user->hasRole('admin')) {
            return true;
        }

        // Can only delete guests without active bookings
        if ($guest->activeBookings()->count() === 0) {
            return $user->can('guest:delete');
        }

        return false;
    }

    /**
     * Determine whether the user can merge guests.
     */
    public function merge(User $user): bool
    {
        return $user->can('guest:merge') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can export guest data.
     */
    public function export(User $user): bool
    {
        return $user->can('guest:export') || $user->hasRole('admin');
    }
}