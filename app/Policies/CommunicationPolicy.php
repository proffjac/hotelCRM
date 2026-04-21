<?php

namespace App\Policies;

use App\Models\Communication\Communication;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CommunicationPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('communication:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Communication $communication): bool
    {
        return $user->can('communication:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('communication:send') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Communication $communication): bool
    {
        // Cannot update sent communications
        if ($communication->sent_at !== null) {
            return false;
        }

        return $user->can('communication:update') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Communication $communication): bool
    {
        // Cannot delete sent communications
        if ($communication->sent_at !== null) {
            return false;
        }

        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can send.
     */
    public function send(User $user): bool
    {
        return $user->can('communication:send') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can manage templates.
     */
    public function manageTemplates(User $user): bool
    {
        return $user->can('communication:template') || $user->hasRole('admin');
    }
}