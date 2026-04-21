<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Guest;
use App\Services\GuestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GuestController extends Controller
{
    public function __construct(
        protected GuestService $guestService
    ) {}

    /**
     * Display a listing of guests.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $search = $request->input('search');
            $loyaltyTier = $request->input('loyalty_tier');

            $query = Guest::with(['preferences', 'allergies']);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            }

            if ($loyaltyTier) {
                $query->where('loyalty_tier', $loyaltyTier);
            }

            $guests = $query->orderBy('last_name')->paginate($perPage);

            return SuccessResponse::paginate($guests, 'Список гостей');
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_LIST_ERROR', 'Ошибка получения списка гостей', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created guest.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'first_name' => ['required', 'string', 'max:100'],
                'last_name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'unique:guests,email'],
                'phone' => ['nullable', 'string', 'max:20'],
                'date_of_birth' => ['nullable', 'date'],
                'nationality' => ['nullable', 'string', 'max:100'],
                'passport_number' => ['nullable', 'string', 'max:50'],
                'preferences' => ['nullable', 'array'],
                'preferences.*.key' => ['required', 'string'],
                'preferences.*.value' => ['required', 'string'],
                'allergies' => ['nullable', 'array'],
                'allergies.*.name' => ['required', 'string'],
                'allergies.*.severity' => ['nullable', 'string', 'in:low,medium,high'],
            ]);

            $guest = $this->guestService->create($validated);

            return SuccessResponse::send($guest->load(['preferences', 'allergies']), 'Гость успешно создан', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_CREATE_ERROR', 'Ошибка создания гостя', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified guest.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $guest = Guest::with(['preferences', 'allergies', 'bookings' => function ($q) {
                $q->orderBy('created_at', 'desc')->limit(10);
            }])->findOrFail($id);

            return SuccessResponse::send($guest, 'Данные гостя');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Гость не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_SHOW_ERROR', 'Ошибка получения гостя', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified guest.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $guest = Guest::findOrFail($id);

            $validated = $request->validate([
                'first_name' => ['sometimes', 'string', 'max:100'],
                'last_name' => ['sometimes', 'string', 'max:100'],
                'email' => ['sometimes', 'email', 'unique:guests,email,' . $id],
                'phone' => ['nullable', 'string', 'max:20'],
                'date_of_birth' => ['nullable', 'date'],
                'nationality' => ['nullable', 'string', 'max:100'],
                'passport_number' => ['nullable', 'string', 'max:50'],
            ]);

            $guest = $this->guestService->update($guest, $validated);

            return SuccessResponse::send($guest->load(['preferences', 'allergies']), 'Гость успешно обновлён');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Гость не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_UPDATE_ERROR', 'Ошибка обновления гостя', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified guest.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $guest = Guest::findOrFail($id);

            if ($guest->activeBookings()->count() > 0) {
                return ErrorResponse::send('GUEST_HAS_ACTIVE_BOOKINGS', 'Невозможно удалить гостя с активными бронированиями', null, 400);
            }

            $guest->delete();

            return SuccessResponse::send(null, 'Гость успешно удалён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Гость не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_DELETE_ERROR', 'Ошибка удаления гостя', $e->getMessage(), 500);
        }
    }

    /**
     * Merge two guests.
     */
    public function merge(Request $request, int $id): JsonResponse
    {
        try {
            $primaryGuest = Guest::findOrFail($id);

            $validated = $request->validate([
                'secondary_guest_id' => ['required', 'integer', 'exists:guests,id', 'different:id'],
            ]);

            $secondaryGuest = Guest::findOrFail($validated['secondary_guest_id']);

            $mergedGuest = $this->guestService->merge($primaryGuest, $secondaryGuest);

            return SuccessResponse::send($mergedGuest->load(['preferences', 'allergies']), 'Гости успешно объединены');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Гость не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_MERGE_ERROR', 'Ошибка объединения гостей', $e->getMessage(), 500);
        }
    }

    /**
     * Get guest's bookings.
     */
    public function bookings(int $id): JsonResponse
    {
        try {
            $guest = Guest::findOrFail($id);

            $bookings = $guest->bookings()
                ->with(['room', 'invoices'])
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            return SuccessResponse::paginate($bookings, 'Бронирования гостя');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Гость не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_BOOKINGS_ERROR', 'Ошибка получения бронирований', $e->getMessage(), 500);
        }
    }

    /**
     * Get guest's communications.
     */
    public function communications(int $id): JsonResponse
    {
        try {
            $guest = Guest::findOrFail($id);

            $communications = $guest->communications()
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            return SuccessResponse::paginate($communications, 'Коммуникации гостя');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Гость не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('GUEST_COMMUNICATIONS_ERROR', 'Ошибка получения коммуникаций', $e->getMessage(), 500);
        }
    }
}