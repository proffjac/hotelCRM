<?php

namespace App\Policies;

use App\Models\Finance\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class InvoicePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('invoice:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('invoice:read') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('invoice:create') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        // Cannot update paid invoices
        if ($invoice->status === 'paid') {
            return false;
        }

        return $user->can('invoice:update') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        // Cannot delete paid invoices
        if ($invoice->status === 'paid') {
            return false;
        }

        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can mark as paid.
     */
    public function markAsPaid(User $user, Invoice $invoice): bool
    {
        if ($invoice->status === 'paid') {
            return false;
        }

        return $user->can('invoice:pay') || $user->hasRole('admin');
    }

    /**
     * Determine whether the user can refund.
     */
    public function refund(User $user, Invoice $invoice): bool
    {
        if ($invoice->status !== 'paid') {
            return false;
        }

        return $user->can('invoice:refund') || $user->hasRole('admin');
    }
}