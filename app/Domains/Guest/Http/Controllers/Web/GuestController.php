<?php

namespace App\Domains\Guest\Http\Controllers\Web;

use App\Domains\Guest\Http\Requests\CreateGuestRequest;
use App\Domains\Guest\Http\Requests\UpdateGuestRequest;
use App\Domains\Guest\Models\Guest;
use App\Domains\Guest\Repositories\GuestRepository;
use App\Domains\Guest\Services\GuestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class GuestController
{
    public function __construct(
        protected GuestService $guestService,
        protected GuestRepository $guestRepository
    ) {}

    /**
     * Display a listing of guests.
     */
    public function index(Request $request): View
    {
        $filters = $request->only([
            'loyalty_level', 'vip_status', 'is_blacklisted', 
            'nationality', 'gender', 'search'
        ]);

        $guests = $this->guestRepository->paginate(15, $filters);

        $loyaltyLevels = [
            Guest::LOYALTY_BRONZE => 'Bronze',
            Guest::LOYALTY_SILVER => 'Silver',
            Guest::LOYALTY_GOLD => 'Gold',
            Guest::LOYALTY_PLATINUM => 'Platinum',
        ];

        return view('guests.index', [
            'guests' => $guests,
            'filters' => $filters,
            'loyaltyLevels' => $loyaltyLevels,
        ]);
    }

    /**
     * Show the form for creating a new guest.
     */
    public function create(Request $request): View
    {
        $loyaltyLevels = [
            Guest::LOYALTY_BRONZE,
            Guest::LOYALTY_SILVER,
            Guest::LOYALTY_GOLD,
            Guest::LOYALTY_PLATINUM,
        ];

        $genders = [
            Guest::GENDER_MALE,
            Guest::GENDER_FEMALE,
            Guest::GENDER_OTHER,
        ];

        return view('guests.create', [
            'loyaltyLevels' => $loyaltyLevels,
            'genders' => $genders,
        ]);
    }

    /**
     * Store a newly created guest.
     */
    public function store(CreateGuestRequest $request): RedirectResponse
    {
        try {
            $guest = $this->guestService->createGuest($request->validated());

            return redirect()
                ->route('guests.show', $guest->id)
                ->with('success', 'Гость успешно создан');

        } catch (\Exception $e) {
            Log::error('Failed to create guest', [
                'error' => $e->getMessage(),
                'request' => $request->validated(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при создании гостя: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified guest.
     */
    public function show(string $id): View
    {
        $guest = $this->guestService->getGuestDetails($id);

        return view('guests.show', [
            'guest' => $guest,
        ]);
    }

    /**
     * Show the form for editing the specified guest.
     */
    public function edit(string $id): View
    {
        $guest = $this->guestRepository->findOrFail($id);

        $loyaltyLevels = [
            Guest::LOYALTY_BRONZE,
            Guest::LOYALTY_SILVER,
            Guest::LOYALTY_GOLD,
            Guest::LOYALTY_PLATINUM,
        ];

        $genders = [
            Guest::GENDER_MALE,
            Guest::GENDER_FEMALE,
            Guest::GENDER_OTHER,
        ];

        return view('guests.edit', [
            'guest' => $guest,
            'loyaltyLevels' => $loyaltyLevels,
            'genders' => $genders,
        ]);
    }

    /**
     * Update the specified guest.
     */
    public function update(UpdateGuestRequest $request, string $id): RedirectResponse
    {
        try {
            $guest = $this->guestService->updateGuest($id, $request->validated());

            return redirect()
                ->route('guests.show', $guest->id)
                ->with('success', 'Данные гостя успешно обновлены');

        } catch (\Exception $e) {
            Log::error('Failed to update guest', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Ошибка при обновлении гостя: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified guest.
     */
    public function destroy(string $id): RedirectResponse
    {
        try {
            $this->guestService->deleteGuest($id);

            return redirect()
                ->route('guests.index')
                ->with('success', 'Гость успешно удален');

        } catch (\Exception $e) {
            Log::error('Failed to delete guest', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при удалении гостя: ' . $e->getMessage());
        }
    }

    /**
     * Merge two guest profiles.
     */
    public function merge(Request $request): RedirectResponse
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

            return redirect()
                ->route('guests.show', $targetGuest->id)
                ->with('success', 'Профили гостей успешно объединены');

        } catch (\Exception $e) {
            Log::error('Failed to merge guests', [
                'source_id' => $request->input('source_id'),
                'target_id' => $request->input('target_id'),
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при объединении профилей: ' . $e->getMessage());
        }
    }

    /**
     * Add a preference for a guest.
     */
    public function addPreference(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'preference_type' => ['required', 'string', 'in:room,food,service,amenity,communication,general'],
            'preference_key' => ['nullable', 'string', 'max:255'],
            'preference_value' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->guestService->addPreference(
                $id,
                $request->input('preference_type'),
                $request->input('preference_value'),
                $request->input('preference_key')
            );

            return redirect()
                ->back()
                ->with('success', 'Предпочтение добавлено');

        } catch (\Exception $e) {
            Log::error('Failed to add preference', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при добавлении предпочтения: ' . $e->getMessage());
        }
    }

    /**
     * Add an allergy for a guest.
     */
    public function addAllergy(Request $request, string $id): RedirectResponse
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

            return redirect()
                ->back()
                ->with('success', 'Аллергия добавлена');

        } catch (\Exception $e) {
            Log::error('Failed to add allergy', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при добавлении аллергии: ' . $e->getMessage());
        }
    }

    /**
     * Add loyalty points to a guest.
     */
    public function addLoyaltyPoints(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'points' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        try {
            $guest = $this->guestService->addLoyaltyPoints(
                $id,
                $request->input('points')
            );

            return redirect()
                ->back()
                ->with('success', sprintf(
                    'Бонусные баллы начислены. Всего: %d баллов (уровень: %s)',
                    $guest->loyalty_points,
                    $guest->loyalty_level
                ));

        } catch (\Exception $e) {
            Log::error('Failed to add loyalty points', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при начислении баллов: ' . $e->getMessage());
        }
    }

    /**
     * Get guest statistics.
     */
    public function stats(string $id): JsonResponse
    {
        try {
            $stats = $this->guestService->getGuestStats($id);

            return response()->json($stats);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 404);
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
                'guest_id' => $id,
                'bookings' => $history,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Blacklist a guest.
     */
    public function blacklist(Request $request, string $id): RedirectResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $this->guestService->blacklistGuest($id, $request->input('reason'));

            return redirect()
                ->back()
                ->with('success', 'Гость добавлен в черный список');

        } catch (\Exception $e) {
            Log::error('Failed to blacklist guest', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при добавлении в черный список: ' . $e->getMessage());
        }
    }

    /**
     * Remove guest from blacklist.
     */
    public function removeFromBlacklist(string $id): RedirectResponse
    {
        try {
            $this->guestService->removeFromBlacklist($id);

            return redirect()
                ->back()
                ->with('success', 'Гость удален из черного списка');

        } catch (\Exception $e) {
            Log::error('Failed to remove from blacklist', [
                'guest_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ошибка при удалении из черного списка: ' . $e->getMessage());
        }
    }
}