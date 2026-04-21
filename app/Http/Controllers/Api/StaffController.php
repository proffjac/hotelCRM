<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    /**
     * Display a listing of staff.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);

            $staff = Staff::with('user')->paginate($perPage);

            return SuccessResponse::paginate($staff, 'Список персонала');
        } catch (\Exception $e) {
            return ErrorResponse::send('STAFF_LIST_ERROR', 'Ошибка получения списка персонала', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created staff member.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'user_id' => ['required', 'integer', 'exists:users,id'],
                'position' => ['required', 'string', 'max:100'],
                'department' => ['nullable', 'string', 'max:100'],
                'hire_date' => ['nullable', 'date'],
            ]);

            $staff = Staff::create($validated);

            return SuccessResponse::send($staff->load('user'), 'Персонал успешно добавлен', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('STAFF_CREATE_ERROR', 'Ошибка создания записи о персонале', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified staff member.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $staff = Staff::with('user')->findOrFail($id);

            return SuccessResponse::send($staff, 'Данные о персонале');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Персонал не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('STAFF_SHOW_ERROR', 'Ошибка получения данных о персонале', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified staff member.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $staff = Staff::findOrFail($id);

            $validated = $request->validate([
                'position' => ['sometimes', 'string', 'max:100'],
                'department' => ['nullable', 'string', 'max:100'],
                'hire_date' => ['nullable', 'date'],
            ]);

            $staff->update($validated);

            return SuccessResponse::send($staff->load('user'), 'Персонал успешно обновлён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Персонал не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('STAFF_UPDATE_ERROR', 'Ошибка обновления данных о персонале', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified staff member.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $staff = Staff::findOrFail($id);

            $staff->delete();

            return SuccessResponse::send(null, 'Персонал успешно удалён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Персонал не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('STAFF_DELETE_ERROR', 'Ошибка удаления персонала', $e->getMessage(), 500);
        }
    }

    /**
     * Get staff schedule.
     */
    public function schedule(int $id): JsonResponse
    {
        try {
            $staff = Staff::with('user')->findOrFail($id);

            // Placeholder for schedule data
            $schedule = [];

            return SuccessResponse::send([
                'staff' => $staff,
                'schedule' => $schedule,
            ], 'График работы персонала');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Персонал не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('SCHEDULE_ERROR', 'Ошибка получения графика', $e->getMessage(), 500);
        }
    }
}