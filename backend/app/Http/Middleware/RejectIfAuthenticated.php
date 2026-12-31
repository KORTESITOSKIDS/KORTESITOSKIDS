<?php

namespace App\Http\Middleware;

use App\Actions\Auth\EndSession;
use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RejectIfAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        // The session of a turned-off account doesn't count: anyone can sign in on this browser.
        if ($user && ! $user->active) {
            app(EndSession::class)->handle($request);
        } elseif ($user) {
            return ApiResponse::error('Ya iniciaste sesión.', 409);
        }

        return $next($request);
    }
}
