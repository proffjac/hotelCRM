<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\Communication\Communication;
use App\Models\Finance\Invoice;
use App\Models\Guest;
use App\Models\Room;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\CommunicationPolicy;
use App\Policies\GuestPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\RoomPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Booking::class => BookingPolicy::class,
        Guest::class => GuestPolicy::class,
        Room::class => RoomPolicy::class,
        Invoice::class => InvoicePolicy::class,
        Communication::class => CommunicationPolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
        $this->registerGates();
        $this->registerValidationRules();
    }

    /**
     * Register Gates.
     */
    protected function registerGates(): void
    {
        // Admin gate - allows access to everything for admins
        Gate::before(function (User $user, string $ability) {
            if ($user->hasRole('admin')) {
                return true;
            }
            return null;
        });

        // API access gate
        Gate::define('api-access', function (User $user) {
            return $user->isActive() && $user->hasRole(['admin', 'staff']);
        });

        // Dashboard access gate
        Gate::define('dashboard-access', function (User $user) {
            return $user->isActive() && $user->hasRole(['admin', 'staff', 'manager']);
        });

        // Reports access gate
        Gate::define('reports-access', function (User $user) {
            return $user->isActive() && $user->hasRole(['admin', 'manager']);
        });

        // Finance access gate
        Gate::define('finance-access', function (User $user) {
            return $user->isActive() && $user->hasRole(['admin', 'finance']);
        });

        // Settings access gate
        Gate::define('settings-access', function (User $user) {
            return $user->hasRole('admin');
        });

        // Booking status transition gates
        Gate::define('booking-transition', function (User $user, Booking $booking, string $transition) {
            $allowedTransitions = [
                'pending' => ['confirm', 'cancel'],
                'confirmed' => ['check_in', 'cancel'],
                'checked_in' => ['check_out'],
                'checked_out' => [],
                'cancelled' => [],
            ];

            $allowed = $allowedTransitions[$booking->status] ?? [];

            return in_array($transition, $allowed);
        });

        // Room availability gate
        Gate::define('room-availability', function (User $user, Room $room, string $checkIn, string $checkOut) {
            // Admin can override
            if ($user->hasRole('admin')) {
                return true;
            }

            // Check if room has conflicting bookings
            $conflicting = Booking::where('room_id', $room->id)
                ->whereNotIn('status', ['cancelled', 'checked_out'])
                ->where(function ($query) use ($checkIn, $checkOut) {
                    $query->whereBetween('check_in_date', [$checkIn, $checkOut])
                        ->orWhereBetween('check_out_date', [$checkIn, $checkOut])
                        ->orWhere(function ($q) use ($checkIn, $checkOut) {
                            $q->where('check_in_date', '<=', $checkIn)
                                ->where('check_out_date', '>=', $checkOut);
                        });
                })
                ->exists();

            return !$conflicting;
        });

        // Guest merge gate
        Gate::define('guest-merge', function (User $user, Guest $primary, Guest $secondary) {
            // Cannot merge the same guest
            if ($primary->id === $secondary->id) {
                return false;
            }

            // Cannot merge if secondary has active bookings
            if ($secondary->activeBookings()->count() > 0) {
                return false;
            }

            return $user->can('guest:merge') || $user->hasRole('admin');
        });

        // Invoice payment gate
        Gate::define('invoice-pay', function (User $user, Invoice $invoice) {
            if ($invoice->status === 'paid') {
                return false;
            }

            return $user->can('invoice:pay') || $user->hasRole('admin');
        });

        // Staff schedule gate
        Gate::define('staff-schedule', function (User $user, User $staff) {
            // Can view own schedule
            if ($user->id === $staff->id) {
                return true;
            }

            return $user->hasRole(['admin', 'manager']);
        });
    }

    /**
     * Register custom validation rules.
     */
    protected function registerValidationRules(): void
    {
        // Phone number validation
        Validator::extend('phone_number', function ($attribute, $value, $parameters, $validator) {
            return preg_match('/^[\+]?[(]?[0-9]{1,4}[)]?[-\s\.]?[(]?[0-9]{1,4}[)]?[-\s\.]?[0-9]{1,9}$/', $value);
        }, 'Некорректный формат номера телефона');

        // Date range validation
        Validator::extend('date_range', function ($attribute, $value, $parameters, $validator) {
            $data = $validator->getData();
            $startDate = $data[$parameters[0]] ?? null;
            $endDate = $data[$parameters[1]] ?? null;

            if (!$startDate || !$endDate) {
                return true; // Let required validation handle this
            }

            return strtotime($startDate) <= strtotime($endDate);
        }, 'Дата окончания должна быть позже даты начала');

        // Room number validation
        Validator::extend('room_number', function ($attribute, $value, $parameters, $validator) {
            return preg_match('/^[A-Z]?[0-9]{1,3}[A-Z]?$/', strtoupper($value));
        }, 'Некорректный формат номера комнаты');

        // API key validation
        Validator::extend('api_key_abilities', function ($attribute, $value, $parameters, $validator) {
            $allowed = ['read', 'write', 'webhook', 'report'];
            foreach ($value as $ability) {
                if (!in_array($ability, $allowed)) {
                    return false;
                }
            }
            return true;
        }, 'Недопустимые способности для API ключа');
    }
}