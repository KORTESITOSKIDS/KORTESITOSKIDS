<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::error('Inicia sesión para continuar.', 401);
        }

        if (! $user->active) {
            return ApiResponse::error('Tu cuenta está desactivada.', 403);
        }

        if (! $user->hasVerifiedEmail()) {
            return ApiResponse::error('Verifica tu correo para continuar.', 403);
        }

        if (! in_array($user->role->value, $roles, true)) {
            return ApiResponse::error('No tienes permiso para esto.', 403);
        }

        return $next($request);
    }
}
