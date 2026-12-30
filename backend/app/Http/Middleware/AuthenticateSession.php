<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession as SanctumAuthenticateSession;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSession extends SanctumAuthenticateSession
{
    private const ROLE_KEY = 'role_web';

    // Like a password change, a new role closes the other sessions: a client who joins the team.
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $request->hasSession() ? $guard->user() : null;
        $role = $user ? $request->session()->get(self::ROLE_KEY) : null;

        if ($role !== null && $role !== $user->role->value) {
            $guard->logoutCurrentDevice();
            $request->session()->flush();

            throw new AuthenticationException('Unauthenticated.', ['web', 'sanctum']);
        }

        return tap(parent::handle($request, $next), function () use ($request, $guard) {
            if ($request->hasSession() && $guard->hasUser()) {
                $request->session()->put(self::ROLE_KEY, $guard->user()->role->value);
            }
        });
    }
}
