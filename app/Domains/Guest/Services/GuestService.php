<?php

namespace App\Domains\Guest\Services;

use App\Domains\Booking\Models\Booking;
use App\Domains\Guest\Events\GuestCreated;
use App\Domains\Guest\Events\GuestLoyaltyPointsAdded;
use App\Domains\Guest\Events\GuestMerged;
use App\Domains\Guest\Events\GuestUpdated;
use App\Domains\Guest\Models\Guest;
use App\Domains\Guest\Models\GuestAllergy;
use App\Domains\Guest\Models\GuestPreference;
use App\Domains\Guest\Repositories\GuestRepository;
use App\Services\Elasticsearch\ElasticsearchService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GuestService
{
    public function __construct(
        protected GuestRepository $repository,
        protected ?ElasticsearchService $elasticsearch = null
    ) {}

    /**
     * Create a new guest.
     */
    public function createGuest(array $data): Guest
    {
        return DB::transaction(function () use ($data) {
            // Set default loyalty level if not provided
            if (!isset($data['loyalty_level'])) {
                $data['loyalty_level'] = Guest::LOYALTY_BRONZE;
            }

            $guest = $this->repository->create($data);

            GuestCreated::dispatch($guest, $data);

            Log::info('Guest created successfully', [
                'guest_id' => $guest->id,
                'email' => $guest->email,
                'loyalty_level' => $guest->loyalty_level,
            ]);

            return $guest->load(['preferences', 'allergies']);
        });
    }

    /**
     * Update a guest.
     */
    public function updateGuest(string $guestId, array $data): Guest
    {
        $guest = $this->repository->findOrFail($guestId);
        $previousData = $guest->toArray();

        $guest = $this->repository->update($guest, $data);

        GuestUpdated::dispatch($guest, $previousData, $data);

        Log::info('Guest updated successfully', [
            'guest_id' => $guest->id,
            'changes' => array_keys($data),
        ]);

        return $guest->load(['preferences', 'allergies']);
    }

    /**
     * Delete a guest.
     */
    public function deleteGuest(string $guestId): bool
    {
        $guest = $this->repository->findOrFail($guestId);

        // Check if guest has active bookings
        if ($guest->bookings()->whereIn('status', [
            Booking::STATUS_PENDING,
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_CHECKED_IN
        ])->exists()) {
            throw new \Exception('Cannot delete guest with active bookings');
        }

        $result = $this->repository->delete($guest);

        Log::info('Guest deleted', [
            'guest_id' => $guestId,
        ]);

        return $result;
    }

    /**
     * Search guests using Elasticsearch or database fallback.
     */
    public function searchGuests(string $query, int $perPage = 15): LengthAwarePaginator|Collection
    {
        // Try Elasticsearch first if available
        if ($this->elasticsearch && $this->elasticsearch->isAvailable()) {
            try {
                $results = $this->elasticsearch->search('guests', $query, $perPage);
                
                if (!empty($results)) {
                    $guestIds = array_column($results, 'id');
                    return Guest::whereIn('id', $guestIds)
                        ->with(['preferences', 'allergies'])
                        ->get();
                }
            } catch (\Exception $e) {
                Log::warning('Elasticsearch search failed, falling back to database', [
                    'error' => $e->getMessage(),
                    'query' => $query,
                ]);
            }
        }

        // Fallback to database search
        return $this->repository->search($query)->paginate($perPage);
    }

    /**
     * Merge two guest profiles (source into target).
     */
    public function mergeGuests(string $sourceId, string $targetId): Guest
    {
        if ($sourceId === $targetId) {
            throw new \Exception('Cannot merge a guest with itself');
        }

        $source = $this->repository->findOrFail($sourceId);
        $target = $this->repository->findOrFail($targetId);

        return DB::transaction(function () use ($source, $target) {
            // Transfer all bookings from source to target
            $source->bookings()->update(['guest_id' => $target->id]);

            // Transfer all preferences
            $source->preferences()->update(['guest_id' => $target->id]);

            // Transfer all allergies
            $source->allergies()->update(['guest_id' => $target->id]);

            // Transfer all communications
            $source->communications()->update(['guest_id' => $target->id]);

            // Merge loyalty points (add source points to target)
            $target->loyalty_points += $source->loyalty_points;
            
            // Update total stays and spent
            $target->total_stays += $source->total_stays;
            $target->total_spent += $source->total_spent;
            
            // Keep VIP status if either guest is VIP
            $target->vip_status = $target->vip_status || $source->vip_status;
            
            // Update loyalty level based on combined points
            $target->updateLoyaltyLevel();
            $target->save();

            // Store merge information
            $mergeData = [
                'source_id' => $source->id,
                'source_name' => $source->full_name,
                'target_id' => $target->id,
                'target_name' => $target->full_name,
                'merged_at' => now()->toIso8601String(),
                'points_transferred' => $source->loyalty_points,
            ];

            // Delete source guest
            $source->preferences()->delete();
            $source->allergies()->delete();
            $source->forceDelete();

            GuestMerged::dispatch($target, $mergeData);

            Log::info('Guests merged successfully', $mergeData);

            return $target->fresh(['preferences', 'allergies']);
        });
    }

    /**
     * Add a preference for a guest.
     */
    public function addPreference(string $guestId, string $type, mixed $value, ?string $key = null): GuestPreference
    {
        $guest = $this->repository->findOrFail($guestId);

        $preference = $this->repository->addPreference(
            $guestId,
            $type,
            $key ?? $type,
            $value
        );

        Log::info('Guest preference added', [
            'guest_id' => $guestId,
            'type' => $type,
            'key' => $key ?? $type,
        ]);

        return $preference;
    }

    /**
     * Add an allergy for a guest.
     */
    public function addAllergy(string $guestId, string $name, string $severity = GuestAllergy::SEVERITY_MEDIUM): GuestAllergy
    {
        $guest = $this->repository->findOrFail($guestId);

        $allergy = $this->repository->addAllergy(
            $guestId,
            $name,
            $severity
        );

        Log::info('Guest allergy added', [
            'guest_id' => $guestId,
            'allergy_name' => $name,
            'severity' => $severity,
        ]);

        return $allergy;
    }

    /**
     * Add loyalty points to a guest.
     */
    public function addLoyaltyPoints(string $guestId, int $points): Guest
    {
        $guest = $this->repository->findOrFail($guestId);
        $previousPoints = $guest->loyalty_points;
        $previousLevel = $guest->loyalty_level;

        $guest->addLoyaltyPoints($points);
        $guest->save();

        GuestLoyaltyPointsAdded::dispatch(
            $guest,
            $points,
            $previousPoints,
            $previousLevel,
            $guest->loyalty_level
        );

        Log::info('Loyalty points added to guest', [
            'guest_id' => $guestId,
            'points_added' => $points,
            'new_total' => $guest->loyalty_points,
            'new_level' => $guest->loyalty_level,
        ]);

        return $guest;
    }

    /**
     * Get guest statistics.
     */
    public function getGuestStats(string $guestId): array
    {
        $guest = $this->repository->findOrFail($guestId);
        
        $stats = [
            'guest_id' => $guest->id,
            'loyalty_points' => $guest->loyalty_points,
            'loyalty_level' => $guest->loyalty_level,
            'total_stays' => $guest->total_stays,
            'total_spent' => (float) $guest->total_spent,
            'is_vip' => $guest->isVip(),
            'is_blacklisted' => $guest->isBlacklisted(),
            'preferences_count' => $guest->preferences()->count(),
            'allergies_count' => $guest->allergies()->count(),
            'active_bookings_count' => $guest->bookings()
                ->whereIn('status', [
                    Booking::STATUS_PENDING,
                    Booking::STATUS_CONFIRMED,
                    Booking::STATUS_CHECKED_IN
                ])->count(),
            'completed_bookings_count' => $guest->bookings()
                ->where('status', Booking::STATUS_CHECKED_OUT)
                ->count(),
            'cancelled_bookings_count' => $guest->bookings()
                ->where('status', Booking::STATUS_CANCELLED)
                ->count(),
            'average_booking_value' => $guest->total_stays > 0 
                ? round($guest->total_spent / $guest->total_stays, 2) 
                : 0,
            'preferred_language' => $guest->preferred_language,
            'last_booking_date' => $guest->bookings()
                ->orderBy('check_in', 'desc')
                ->first()?->check_in?->toIso8601String(),
        ];

        return $stats;
    }

    /**
     * Get guest booking history.
     */
    public function getGuestHistory(string $guestId): array
    {
        $guest = $this->repository->findOrFail($guestId);

        $bookings = $guest->bookings()
            ->with(['room'])
            ->orderBy('check_in', 'desc')
            ->get();

        return $bookings->map(function ($booking) {
            return [
                'id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'room' => $booking->room ? [
                    'id' => $booking->room->id,
                    'room_number' => $booking->room->room_number,
                ] : null,
                'check_in' => $booking->check_in?->toIso8601String(),
                'check_out' => $booking->check_out?->toIso8601String(),
                'nights' => $booking->nights,
                'status' => $booking->status,
                'adults' => $booking->adults,
                'children' => $booking->children,
                'total_amount' => (float) $booking->total_amount,
                'source' => $booking->source,
                'created_at' => $booking->created_at?->toIso8601String(),
                'checked_in_at' => $booking->checked_in_at?->toIso8601String(),
                'checked_out_at' => $booking->checked_out_at?->toIso8601String(),
            ];
        })->toArray();
    }

    /**
     * Get guest details with all related data.
     */
    public function getGuestDetails(string $guestId): Guest
    {
        $guest = $this->repository->findOrFail($guestId);
        $guest->load([
            'preferences' => function ($query) {
                $query->active();
            },
            'allergies' => function ($query) {
                $query->active();
            },
            'bookings' => function ($query) {
                $query->whereIn('status', [
                    Booking::STATUS_PENDING,
                    Booking::STATUS_CONFIRMED,
                    Booking::STATUS_CHECKED_IN
                ])->with('room')->orderBy('check_in');
            },
        ]);

        return $guest;
    }

    /**
     * Get all VIP guests.
     */
    public function getVipGuests(): Collection
    {
        return $this->repository->vip()->get();
    }

    /**
     * Get guests by loyalty level.
     */
    public function getGuestsByLoyaltyLevel(string $level): Collection
    {
        return $this->repository->byLoyaltyLevel($level)->get();
    }

    /**
     * Blacklist a guest.
     */
    public function blacklistGuest(string $guestId, string $reason): Guest
    {
        return $this->updateGuest($guestId, [
            'is_blacklisted' => true,
            'blacklist_reason' => $reason,
        ]);
    }

    /**
     * Remove guest from blacklist.
     */
    public function removeFromBlacklist(string $guestId): Guest
    {
        return $this->updateGuest($guestId, [
            'is_blacklisted' => false,
            'blacklist_reason' => null,
        ]);
    }

    /**
     * Get guests with allergies.
     */
    public function getGuestsWithAllergies(?string $severity = null): Collection
    {
        return $this->repository->withAllergies($severity)->get();
    }

    /**
     * Get guests with specific preferences.
     */
    public function getGuestsWithPreferences(string $type): Collection
    {
        return $this->repository->withPreferences($type)->get();
    }
}