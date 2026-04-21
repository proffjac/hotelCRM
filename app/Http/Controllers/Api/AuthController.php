<?php

namespace App\Http\Controllers\Api;

use App\Http\ApiResponses\ErrorResponse;
use App\Http\ApiResponses\SuccessResponse;
use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as RulesPassword;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Register a new user.
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => ['required', 'confirmed', RulesPassword::defaults()],
                'phone' => ['nullable', 'string', 'max:20'],
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return SuccessResponse::send([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'created_at' => $user->created_at,
                ],
                'access_token' => $token,
                'token_type' => 'Bearer',
            ], 'Пользователь успешно зарегистрирован', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('REGISTRATION_ERROR', 'Ошибка при регистрации', $e->getMessage(), 500);
        }
    }

    /**
     * Login user.
     */
    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
                'device_name' => ['nullable', 'string', 'max:255'],
            ]);

            $user = User::where('email', $validated['email'])->first();

            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return ErrorResponse::send(
                    'INVALID_CREDENTIALS',
                    'Неверный email или пароль',
                    null,
                    401
                );
            }

            if (!$user->isActive()) {
                return ErrorResponse::send(
                    'ACCOUNT_DISABLED',
                    'Аккаунт пользователя деактивирован',
                    null,
                    403
                );
            }

            // Update last login
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $deviceName = $validated['device_name'] ?? $request->userAgent() ?? 'Unknown';

            // Create token based on guard type
            $tokenType = 'Bearer';
            $accessToken = $user->createToken($deviceName)->plainTextToken;

            // If request is from mobile app, use Passport
            if ($request->boolean('use_passport')) {
                $tokenType = 'Passport';
            }

            return SuccessResponse::send([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getAllPermissions()->pluck('name'),
                ],
                'access_token' => $accessToken,
                'token_type' => $tokenType,
            ], 'Успешная авторизация');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('LOGIN_ERROR', 'Ошибка при авторизации', $e->getMessage(), 500);
        }
    }

    /**
     * Logout user.
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            // Revoke current token
            $request->user()->currentAccessToken()?->delete();

            // Or revoke all tokens for user
            if ($request->boolean('revoke_all', false)) {
                $request->user()->tokens()->delete();
            }

            return SuccessResponse::send(null, 'Успешный выход из системы');
        } catch (\Exception $e) {
            return ErrorResponse::send('LOGOUT_ERROR', 'Ошибка при выходе', $e->getMessage(), 500);
        }
    }

    /**
     * Get current user.
     */
    public function me(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ErrorResponse::send('UNAUTHENTICATED', 'Пользователь не аутентифицирован', null, 401);
            }

            $user->load(['roles', 'permissions']);

            return SuccessResponse::send([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar' => $user->avatar,
                'is_active' => $user->is_active,
                'roles' => $user->getRoleNames(),
                'permissions' => $user->getAllPermissions()->pluck('name'),
                'created_at' => $user->created_at,
                'last_login_at' => $user->last_login_at,
            ], 'Данные текущего пользователя');
        } catch (\Exception $e) {
            return ErrorResponse::send('USER_INFO_ERROR', 'Ошибка получения данных пользователя', $e->getMessage(), 500);
        }
    }

    /**
     * Refresh token.
     */
    public function refreshToken(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ErrorResponse::send('UNAUTHENTICATED', 'Пользователь не аутентифицирован', null, 401);
            }

            // Revoke current token
            $request->user()->currentAccessToken()?->delete();

            // Create new token
            $deviceName = $request->userAgent() ?? 'Unknown';
            $newToken = $user->createToken($deviceName)->plainTextToken;

            return SuccessResponse::send([
                'access_token' => $newToken,
                'token_type' => 'Bearer',
            ], 'Токен успешно обновлён');
        } catch (\Exception $e) {
            return ErrorResponse::send('TOKEN_REFRESH_ERROR', 'Ошибка обновления токена', $e->getMessage(), 500);
        }
    }

    /**
     * Send password reset link.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
            ]);

            $user = User::where('email', $validated['email'])->first();

            // Always return success for security reasons
            if (!$user) {
                return SuccessResponse::send(
                    null,
                    'Если аккаунт существует, ссылка для сброса пароля будет отправлена на email'
                );
            }

            $status = Password::sendResetLink($validated);

            if ($status !== Password::RESET_LINK_SENT) {
                return ErrorResponse::send(
                    'PASSWORD_RESET_ERROR',
                    'Ошибка отправки ссылки для сброса пароля',
                    null,
                    500
                );
            }

            return SuccessResponse::send(
                null,
                'Ссылка для сброса пароля отправлена на email'
            );
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('PASSWORD_RESET_ERROR', 'Ошибка отправки ссылки', $e->getMessage(), 500);
        }
    }

    /**
     * Reset password.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
                'token' => ['required', 'string'],
                'password' => ['required', 'confirmed', RulesPassword::defaults()],
            ]);

            $status = Password::reset(
                $validated,
                function (User $user, string $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                    ])->save();
                }
            );

            if ($status !== Password::PASSWORD_RESET) {
                $errors = ['token' => [__($status)]];
                return ErrorResponse::send('PASSWORD_RESET_FAILED', 'Ошибка сброса пароля', $errors, 400);
            }

            return SuccessResponse::send(null, 'Пароль успешно изменён');
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('PASSWORD_RESET_ERROR', 'Ошибка сброса пароля', $e->getMessage(), 500);
        }
    }

    /**
     * Create API key for webhook integrations.
     */
    public function createApiKey(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'abilities' => ['required', 'array', 'min:1'],
                'abilities.*' => ['string', 'in:read,write,webhook,report'],
                'expires_at' => ['nullable', 'date', 'after:now'],
            ]);

            $user = $request->user();

            $apiKey = ApiKey::create([
                'user_id' => $user->id,
                'name' => $validated['name'],
                'abilities' => $validated['abilities'],
                'expires_at' => $validated['expires_at'] ?? null,
                'is_active' => true,
            ]);

            return SuccessResponse::send([
                'id' => $apiKey->id,
                'name' => $apiKey->name,
                'key' => $apiKey->key, // Full key only shown once
                'masked_key' => $apiKey->masked_key,
                'abilities' => $apiKey->abilities,
                'expires_at' => $apiKey->expires_at,
                'created_at' => $apiKey->created_at,
            ], 'API ключ успешно создан', 201);
        } catch (ValidationException $e) {
            return ErrorResponse::send('VALIDATION_ERROR', 'Ошибка валидации', $e->errors(), 422);
        } catch (\Exception $e) {
            return ErrorResponse::send('API_KEY_ERROR', 'Ошибка создания API ключа', $e->getMessage(), 500);
        }
    }

    /**
     * List user's API keys.
     */
    public function listApiKeys(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $apiKeys = ApiKey::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(fn($key) => [
                    'id' => $key->id,
                    'name' => $key->name,
                    'masked_key' => $key->masked_key,
                    'abilities' => $key->abilities,
                    'is_active' => $key->is_active,
                    'expires_at' => $key->expires_at,
                    'last_used_at' => $key->last_used_at,
                    'created_at' => $key->created_at,
                ]);

            return SuccessResponse::send($apiKeys, 'Список API ключей');
        } catch (\Exception $e) {
            return ErrorResponse::send('API_KEY_ERROR', 'Ошибка получения списка API ключей', $e->getMessage(), 500);
        }
    }

    /**
     * Revoke API key.
     */
    public function revokeApiKey(Request $request, int $id): JsonResponse
    {
        try {
            $user = $request->user();

            $apiKey = ApiKey::where('user_id', $user->id)
                ->where('id', $id)
                ->first();

            if (!$apiKey) {
                return ErrorResponse::send('NOT_FOUND', 'API ключ не найден', null, 404);
            }

            $apiKey->update(['is_active' => false]);

            return SuccessResponse::send(null, 'API ключ успешно отозван');
        } catch (\Exception $e) {
            return ErrorResponse::send('API_KEY_ERROR', 'Ошибка отзыва API ключа', $e->getMessage(), 500);
        }
    }
}