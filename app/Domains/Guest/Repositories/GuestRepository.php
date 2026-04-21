<?php

namespace App\Domains\Guest\Repositories;

use App\Domains\Guest\Models\Guest;
use App\Domains\Guest\Models\GuestAllergy;
use App\Domains\Guest\Models\GuestPreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class GuestRepository
{
    /**
     * Find guest by ID.
     */
    public function find(string $id): ?Guest
    {
        return Guest::with(['preferences', 'allergies'])->find($id);
    }

    /**
     * Find guest by ID or fail.
     */
    public function findOrFail(string $id): Guest
    {
        return Guest::with(['preferences', 'allergies'])->findOrFail($id);
    }

    /**
     * Find guest by email.
     */
    public function findByEmail(string $email): ?Guest
    {
        return Guest::with(['preferences', 'allergies'])
            ->where('email', $email)
            ->first();
    }

    /**
     * Find guest by passport number.
     */
    public function findByPassport(string $passportNumber): ?Guest
    {
        return Guest::with(['preferences', 'allergies'])
            ->where('passport_number', $passportNumber)
            ->first();
    }

    /**
     * Get all guests with pagination.
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Guest::with(['preferences', 'allergies']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get all guests.
     */
    public function all(array $filters = []): Collection
    {
        $query = Guest::with(['preferences', 'allergies']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('last_name', 'asc')->get();
    }

    /**
     * Create a new guest.
     */
    public function create(array $data): Guest
    {
        return DB::transaction(function () use ($data) {
            $guest = Guest::create($data);

            return $guest->fresh(['preferences', 'allergies']);
        });
    }

    /**
     * Update a guest.
     */
    public function update(Guest $guest, array $data): Guest
    {
        return DB::transaction(function () use ($guest, $data) {
            $guest->update($data);

            return $guest->fresh(['preferences', 'allergies']);
        });
    }

    /**
     * Delete a guest (soft delete).
     */
    public function delete(Guest $guest): bool
    {
        return DB::transaction(function () use ($guest) {
            // Delete related records first
            $guest->preferences()->delete();
            $guest->allergies()->delete();

            return $guest->delete();
        });
    }

    /**
     * Get VIP guests.
     */
    public function vip(): Builder
    {
        return Guest::vip()->with(['preferences', 'allergies']);
    }

    /**
     * Get guests by loyalty level.
     */
    public function byLoyaltyLevel(string $level): Builder
    {
        return Guest::byLoyaltyLevel($level)->with(['preferences', 'allergies']);
    }

    /**
     * Get guests with allergies.
     */
    public function withAllergies(?string $severity = null): Builder
    {
        $query = Guest::whereHas('allergies', function ($q) {
            $q->active();
        })->with(['preferences', 'allergies' => function ($q) {
            $q->active();
        }]);

        if ($severity) {
            $query->whereHas('allergies', function ($q) use ($severity) {
                $q->active()->bySeverity($severity);
            });
        }

        return $query;
    }

    /**
     * Get guests with preferences.
     */
    public function withPreferences(string $type): Builder
    {
        return Guest::whereHas('preferences', function ($q) use ($type) {
            $q->active()->ofType($type);
        })->with(['preferences' => function ($q) use ($type) {
            $q->active()->ofType($type);
        }, 'allergies']);
    }

    /**
     * Search guests.
     */
    public function search(string $query): Builder
    {
        return Guest::search($query)->with(['preferences', 'allergies']);
    }

    /**
     * Get active guests (not blacklisted).
     */
    public function active(): Builder
    {
        return Guest::active()->with(['preferences', 'allergies']);
    }

    /**
     * Get blacklisted guests.
     */
    public function blacklisted(): Builder
    {
        return Guest::where('is_blacklisted', true)
            ->with(['preferences', 'allergies']);
    }

    /**
     * Add preference for guest.
     */
    public function addPreference(string $guestId, string $type, string $key, mixed $value): GuestPreference
    {
        return GuestPreference::create([
            'guest_id' => $guestId,
            'preference_type' => $type,
            'preference_key' => $key,
            'preference_value' => $value,
            'is_active' => true,
        ]);
    }

    /**
     * Add allergy for guest.
     */
    public function addAllergy(string $guestId, string $name, string $severity = GuestAllergy::SEVERITY_MEDIUM): GuestAllergy
    {
        return GuestAllergy::create([
            'guest_id' => $guestId,
            'allergy_name' => $name,
            'severity' => $severity,
            'is_active' => true,
        ]);
    }

    /**
     * Get guest preferences by type.
     */
    public function getPreferencesByType(string $guestId, string $type): Collection
    {
        return GuestPreference::where('guest_id', $guestId)
            ->ofType($type)
            ->active()
            ->get();
    }

    /**
     * Get guest allergies by severity.
     */
    public function getAllergiesBySeverity(string $guestId, string $severity): Collection
    {
        return GuestAllergy::where('guest_id', $guestId)
            ->bySeverity($severity)
            ->active()
            ->get();
    }

    /**
     * Get guest statistics.
     */
    public function getStatistics(): array
    {
        $totalGuests = Guest::count();
        $activeGuests = Guest::active()->count();

        return [
            'total' => $totalGuests,
            'active' => $activeGuests,
            'blacklisted' => $totalGuests - $activeGuests,
            'vip' => Guest::vip()->count(),
            'by_loyalty_level' => [
                'bronze' => Guest::byLoyaltyLevel(Guest::LOYALTY_BRONZE)->count(),
                'silver' => Guest::byLoyaltyLevel(Guest::LOYALTY_SILVER)->count(),
                'gold' => Guest::byLoyaltyLevel(Guest::LOYALTY_GOLD)->count(),
                'platinum' => Guest::byLoyaltyLevel(Guest::LOYALTY_PLATINUM)->count(),
            ],
            'with_allergies' => Guest::whereHas('allergies', function ($q) {
                $q->active();
            })->count(),
            'total_loyalty_points' => Guest::sum('loyalty_points'),
        ];
    }

    /**
     * Find duplicate guests by email or phone.
     */
    public function findDuplicates(string $email, ?string $phone = null): Collection
    {
        $query = Guest::where('email', $email);

        if ($phone) {
            $query->orWhere('phone', $phone);
        }

        return $query->get();
    }

    /**
     * Get guests for export.
     */
    public function forExport(array $filters = []): Collection
    {
        $query = Guest::with(['preferences', 'allergies']);

        $this->applyFilters($query, $filters);

        return $query->orderBy('last_name', 'asc')->get();
    }

    /**
     * Apply filters to query.
     */
    protected function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['loyalty_level'])) {
            $query->where('loyalty_level', $filters['loyalty_level']);
        }

        if (isset($filters['vip_status'])) {
            if ($filters['vip_status']) {
                $query->vip();
            }
        }

        if (isset($filters['is_blacklisted'])) {
            $query->where('is_blacklisted', $filters['is_blacklisted']);
        }

        if (isset($filters['nationality'])) {
            $query->where('nationality', $filters['nationality']);
        }

        if (isset($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->search($search);
        }

        if (isset($filters['created_from'])) {
            $query->where('created_at', '>=', $filters['created_from']);
        }

        if (isset($filters['created_to'])) {
            $query->where('created_at', '<=', $filters['created_to']);
        }

        if (isset($filters['min_loyalty_points'])) {
            $query->where('loyalty_points', '>=', $filters['min_loyalty_points']);
        }

        if (isset($filters['max_loyalty_points'])) {
            $query->where('loyalty_points', '<=', $filters['max_loyalty_points']);
        }
    }
}