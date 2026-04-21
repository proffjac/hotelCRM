<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            throw ApiException::unauthorized('Пользователь не аутентифицирован');
        }

        // Check if user has all specified roles
        if (!empty($roles)) {
            foreach ($roles as $role) {
                if (!$user->hasRole($role)) {
                    throw ApiException::forbidden(
                        'У вас нет прав для выполнения этого действия',
                        ['required_role' => $role]
                    );
                }
            }
        }

        return $next($request);
    }

    /**
     * Check roles via any (at least one).
     */
    public function any(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            throw ApiException::unauthorized('Пользователь не аутентифицирован');
        }

        if (!empty($roles)) {
            $hasAny = false;
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    $hasAny = true;
                    break;
                }
            }

            if (!$hasAny) {
                throw ApiException::forbidden(
                    'У вас нет прав для выполнения этого действия',
                    ['required_roles' => $roles]
                );
            }
        }

        return $next($request);
    }

    /**
     * Check if user is an admin.
     */
    public function admin(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            throw ApiException::unauthorized('Пользователь не аутентифицирован');
        }

        if (!$user->hasRole('admin')) {
            throw ApiException::forbidden('Доступ только для администраторов');
        }

        return $next($request);
    }
}