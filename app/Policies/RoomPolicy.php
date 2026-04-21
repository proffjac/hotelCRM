<?php

namespace App\Policies;

use App\Models\Room;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RoomPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('room:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Room $room): bool
    {
        return $user->can('room:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('room:create') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Room $room): bool
    {
        return $user->can('room:update') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Room $room): bool
    {
        // Admin can delete any room
        if ($user->hasRole('admin')) {
            return true;
        }

        // Can only delete rooms without active bookings
        if ($room->activeBookings()->count() === 0) {
            return $user->can('room:delete');
        }

        return false;
    }

    /**
     * Determine whether the user can schedule maintenance.
     */
    public function scheduleMaintenance(User $user, Room $room): bool
    {
        return $user->can('room:maintenance') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view reports.
     */
    public function viewReports(User $user): bool
    {
        return $user->can('room:report') || $user->hasRole('admin');
    }
}