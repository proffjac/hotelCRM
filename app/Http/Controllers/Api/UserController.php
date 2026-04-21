<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);

            $users = User::with('roles')->paginate($perPage);

            return SuccessResponse::paginate($users, 'Список пользователей');
        } catch (\Exception $e) {
            return ErrorResponse::send('USER_LIST_ERROR', 'Ошибка получения списка пользователей', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'string', 'min:8'],
                'phone' => ['nullable', 'string', 'max:20'],
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => bcrypt($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            return SuccessResponse::send($user->load('roles'), 'Пользователь успешно создан', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('USER_CREATE_ERROR', 'Ошибка создания пользователя', $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified user.
     */
    public function show(int $id): JsonResponse
    {
        try {
            $user = User::with(['roles', 'permissions'])->findOrFail($id);

            return SuccessResponse::send($user, 'Данные пользователя');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Пользователь не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('USER_SHOW_ERROR', 'Ошибка получения пользователя', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);

            $validated = $request->validate([
                'name' => ['sometimes', 'string', 'max:255'],
                'email' => ['sometimes', 'email', 'unique:users,email,' . $id],
                'phone' => ['nullable', 'string', 'max:20'],
                'is_active' => ['sometimes', 'boolean'],
            ]);

            $user->update($validated);

            return SuccessResponse::send($user->load('roles'), 'Пользователь успешно обновлён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Пользователь не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('USER_UPDATE_ERROR', 'Ошибка обновления пользователя', $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified user.
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);

            if ($user->id === auth()->id()) {
                return ErrorResponse::send('CANNOT_DELETE_SELF', 'Невозможно удалить собственный аккаунт', null, 400);
            }

            $user->delete();

            return SuccessResponse::send(null, 'Пользователь успешно удалён');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Пользователь не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('USER_DELETE_ERROR', 'Ошибка удаления пользователя', $e->getMessage(), 500);
        }
    }

    /**
     * Assign roles to user.
     */
    public function assignRoles(Request $request, int $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);

            $validated = $request->validate([
                'roles' => ['required', 'array'],
                'roles.*' => ['string', 'exists:roles,name'],
            ]);

            $user->syncRoles($validated['roles']);

            return SuccessResponse::send($user->load('roles'), 'Роли назначены');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Пользователь не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('ROLE_ASSIGN_ERROR', 'Ошибка назначения ролей', $e->getMessage(), 500);
        }
    }

    /**
     * Assign permissions to user.
     */
    public function assignPermissions(Request $request, int $id): JsonResponse
    {
        try {
            $user = User::findOrFail($id);

            $validated = $request->validate([
                'permissions' => ['required', 'array'],
                'permissions.*' => ['string', 'exists:permissions,name'],
            ]);

            $user->syncPermissions($validated['permissions']);

            return SuccessResponse::send($user->load('permissions'), 'Разрешения назначены');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ErrorResponse::send('NOT_FOUND', 'Пользователь не найден', null, 404);
        } catch (\Exception $e) {
            return ErrorResponse::send('PERMISSION_ASSIGN_ERROR', 'Ошибка назначения разрешений', $e->getMessage(), 500);
        }
    }
}