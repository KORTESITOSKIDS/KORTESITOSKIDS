<?php

namespace App\Http\Middleware;

use App\Actions\Auth\StartEmailVerification;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVerificationPending
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::find($request->session()->get(StartEmailVerification::SESSION_KEY));

        if (! $user || ! $user->active || $user->hasVerifiedEmail()) {
            return ApiResponse::error('No encontramos lo que buscas.', 404);
        }

        $request->attributes->set('pendingUser', $user);

        return $next($request);
    }
}
