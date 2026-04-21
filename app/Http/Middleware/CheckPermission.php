<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user) {
            throw ApiException::unauthorized('Пользователь не аутентифицирован');
        }

        // Check if user has all specified permissions
        if (!empty($permissions)) {
            foreach ($permissions as $permission) {
                if (!$user->can($permission)) {
                    throw ApiException::forbidden(
                        'У вас нет прав для выполнения этого действия',
                        ['required_permission' => $permission]
                    );
                }
            }
        }

        return $next($request);
    }

    /**
     * Check permissions via any (at least one).
     */
    public function any(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user) {
            throw ApiException::unauthorized('Пользователь не аутентифицирован');
        }

        if (!empty($permissions)) {
            $hasAny = false;
            foreach ($permissions as $permission) {
                if ($user->can($permission)) {
                    $hasAny = true;
                    break;
                }
            }

            if (!$hasAny) {
                throw ApiException::forbidden(
                    'У вас нет прав для выполнения этого действия',
                    ['required_permissions' => $permissions]
                );
            }
        }

        return $next($request);
    }
}