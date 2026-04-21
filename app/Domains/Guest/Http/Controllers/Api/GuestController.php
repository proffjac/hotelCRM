<?php

namespace App\Domains\Guest\Http\Controllers\Api;

use App\Domains\Guest\Http\Requests\CreateGuestRequest;
use App\Domains\Guest\Http\Requests\UpdateGuestRequest;
use App\Domains\Guest\Models\Guest;
use App\Domains\Guest\Repositories\GuestRepository;
use App\Domains\Guest\Resources\GuestCollection;
use App\Domains\Guest\Resources\GuestResource;
use App\Domains\Guest\Services\GuestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GuestController
{
    public function __construct(
        protected GuestService $guestService,
        protected GuestRepository $guestRepository
    ) {}

    /**
     * Display a listing of guests.
     */
    public function index(Request $request): GuestCollection
    {
        $perPage = $request->input('per_page', 15);
        $filters = $request->only([
            'loyalty_level', 'vip_status', 'is_blacklisted',
            'nationality', 'gender', 'search', 'created_from', 'created_to'
        ]);

        $guests = $this->guestRepository->paginate($perPage, $filters);

        return new GuestCollection($guests);
    }

    /**
     * Store a newly created guest.
     */
    public function store(CreateGuestRequest $request): JsonResponse
    {
        try {
            $guest = $this->guestService->createGuest($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Guest created successfully',
                'data' => new GuestResource($guest),
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create guest via API', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create guest',
                'error' => 'creation_failed',
            ], 500);
        }
    }

    /**
     * Display the specified guest.
     */
    public function show(string $id): JsonResponse
    {
        $guest = $this->guestRepository->find($id);

        if (!$guest) {
            return response()->json([
                'success' => false,
                'message' => 'Guest not found',
                'error' => 'not_found',
            ], 404);
        }

        $guest->load(['preferences', 'allergies']);

        return response()->json([
            'success' => true,
            'data' => new GuestResource($guest),
        ]);
    }

    /**
     * Update the specified guest.
     */
    public function update(UpdateGuestRequest $request, string $id): JsonResponse
    {
        try {
            $guest = $this->guestService->updateGuest($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Guest updated successfully',
                'data' => new GuestResource($guest),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update guest via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update guest',
                'error' => 'update_failed',
            ], 500);
        }
    }

    /**
     * Remove the specified guest.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $guest = $this->guestRepository->find($id);

            if (!$guest) {
                return response()->json([
                    'success' => false,
                    'message' => 'Guest not found',
                    'error' => 'not_found',
                ], 404);
            }

            $this->guestService->deleteGuest($id);

            return response()->json([
                'success' => true,
                'message' => 'Guest deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete guest via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete guest',
                'error' => 'deletion_failed',
            ], 500);
        }
    }

    /**
     * Search guests.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        try {
            $query = $request->input('q');
            $perPage = $request->input('per_page', 15);

            $results = $this->guestService->searchGuests($query, $perPage);

            if ($results instanceof \Illuminate\Pagination\LengthAwarePaginator) {
                return response()->json([
                    'success' => true,
                    'data' => new GuestCollection($results),
                    'meta' => [
                        'current_page' => $results->currentPage(),
                        'last_page' => $results->lastPage(),
                        'per_page' => $results->perPage(),
                        'total' => $results->total(),
                    ],
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => GuestResource::collection($results),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to search guests via API', [
                'query' => $request->input('q'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to search guests',
                'error' => 'search_failed',
            ], 500);
        }
    }

    /**
     * Get guest booking history.
     */
    public function history(string $id): JsonResponse
    {
        try {
            $history = $this->guestService->getGuestHistory($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'guest_id' => $id,
                    'bookings' => $history,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get guest history via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Guest not found',
                'error' => 'not_found',
            ], 404);
        }
    }

    /**
     * Get guest statistics.
     */
    public function stats(string $id): JsonResponse
    {
        try {
            $stats = $this->guestService->getGuestStats($id);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Guest not found',
                'error' => 'not_found',
            ], 404);
        }
    }

    /**
     * Merge two guest profiles.
     */
    public function merge(Request $request): JsonResponse
    {
        $request->validate([
            'source_id' => ['required', 'uuid', 'exists:guests,id'],
            'target_id' => ['required', 'uuid', 'exists:guests,id'],
        ]);

        try {
            $targetGuest = $this->guestService->mergeGuests(
                $request->input('source_id'),
                $request->input('target_id')
            );

            return response()->json([
                'success' => true,
                'message' => 'Guests merged successfully',
                'data' => new GuestResource($targetGuest),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to merge guests via API', [
                'source_id' => $request->input('source_id'),
                'target_id' => $request->input('target_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to merge guests',
                'error' => 'merge_failed',
            ], 500);
        }
    }

    /**
     * Add a preference for a guest.
     */
    public function addPreference(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'preference_type' => ['required', 'string', 'in:room,food,service,amenity,communication,general'],
            'preference_key' => ['nullable', 'string', 'max:255'],
            'preference_value' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $preference = $this->guestService->addPreference(
                $id,
                $request->input('preference_type'),
                $request->input('preference_value'),
                $request->input('preference_key')
            );

            return response()->json([
                'success' => true,
                'message' => 'Preference added successfully',
                'data' => [
                    'id' => $preference->id,
                    'guest_id' => $preference->guest_id,
                    'preference_type' => $preference->preference_type,
                    'preference_key' => $preference->preference_key,
                    'preference_value' => $preference->preference_value,
                    'is_active' => $preference->is_active,
                    'created_at' => $preference->created_at?->toIso8601String(),
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to add preference via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to add preference',
                'error' => 'add_preference_failed',
            ], 500);
        }
    }

    /**
     * Add an allergy for a guest.
     */
    public function addAllergy(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'allergy_name' => ['required', 'string', 'max:255'],
            'severity' => ['required', 'string', 'in:low,medium,high'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $allergy = $this->guestService->addAllergy(
                $id,
                $request->input('allergy_name'),
                $request->input('severity')
            );

            if ($request->has('description')) {
                $allergy->description = $request->input('description');
                $allergy->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Allergy added successfully',
                'data' => [
                    'id' => $allergy->id,
                    'guest_id' => $allergy->guest_id,
                    'allergy_name' => $allergy->allergy_name,
                    'severity' => $allergy->severity,
                    'description' => $allergy->description,
                    'is_active' => $allergy->is_active,
                    'created_at' => $allergy->created_at?->toIso8601String(),
                ],
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to add allergy via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to add allergy',
                'error' => 'add_allergy_failed',
            ], 500);
        }
    }

    /**
     * Add loyalty points to a guest.
     */
    public function addLoyaltyPoints(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'points' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        try {
            $guest = $this->guestService->addLoyaltyPoints($id, $request->input('points'));

            return response()->json([
                'success' => true,
                'message' => 'Loyalty points added successfully',
                'data' => [
                    'guest_id' => $guest->id,
                    'loyalty_points' => $guest->loyalty_points,
                    'loyalty_level' => $guest->loyalty_level,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to add loyalty points via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to add loyalty points',
                'error' => 'add_points_failed',
            ], 500);
        }
    }

    /**
     * Blacklist a guest.
     */
    public function blacklist(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $guest = $this->guestService->blacklistGuest($id, $request->input('reason'));

            return response()->json([
                'success' => true,
                'message' => 'Guest blacklisted successfully',
                'data' => new GuestResource($guest),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to blacklist guest via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to blacklist guest',
                'error' => 'blacklist_failed',
            ], 500);
        }
    }

    /**
     * Remove guest from blacklist.
     */
    public function removeFromBlacklist(string $id): JsonResponse
    {
        try {
            $guest = $this->guestService->removeFromBlacklist($id);

            return response()->json([
                'success' => true,
                'message' => 'Guest removed from blacklist successfully',
                'data' => new GuestResource($guest),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to remove from blacklist via API', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to remove from blacklist',
                'error' => 'remove_blacklist_failed',
            ], 500);
        }
    }

    /**
     * Get VIP guests.
     */
    public function vip(): JsonResponse
    {
        try {
            $guests = $this->guestService->getVipGuests();

            return response()->json([
                'success' => true,
                'data' => GuestResource::collection($guests),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get VIP guests',
                'error' => 'vip_fetch_failed',
            ], 500);
        }
    }

    /**
     * Get guests by loyalty level.
     */
    public function byLoyaltyLevel(string $level): JsonResponse
    {
        $validLevels = [
            Guest::LOYALTY_BRONZE,
            Guest::LOYALTY_SILVER,
            Guest::LOYALTY_GOLD,
            Guest::LOYALTY_PLATINUM,
        ];

        if (!in_array($level, $validLevels)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid loyalty level',
                'error' => 'invalid_level',
            ], 400);
        }

        try {
            $guests = $this->guestService->getGuestsByLoyaltyLevel($level);

            return response()->json([
                'success' => true,
                'data' => GuestResource::collection($guests),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get guests by loyalty level',
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get guests with allergies.
     */
    public function withAllergies(Request $request): JsonResponse
    {
        $severity = $request->input('severity');

        try {
            $guests = $this->guestService->getGuestsWithAllergies($severity);

            return response()->json([
                'success' => true,
                'data' => GuestResource::collection($guests),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get guests with allergies',
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get guests with specific preferences.
     */
    public function withPreferences(Request $request): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', 'in:room,food,service,amenity,communication,general'],
        ]);

        try {
            $guests = $this->guestService->getGuestsWithPreferences($request->input('type'));

            return response()->json([
                'success' => true,
                'data' => GuestResource::collection($guests),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get guests with preferences',
                'error' => 'fetch_failed',
            ], 500);
        }
    }

    /**
     * Get guest statistics overview.
     */
    public function overview(): JsonResponse
    {
        try {
            $stats = $this->guestRepository->getStatistics();

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get overview',
                'error' => 'overview_failed',
            ], 500);
        }
    }
}