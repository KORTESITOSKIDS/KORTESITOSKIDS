<?php

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSession
{
    // A hold lives in the browser's session; a call from outside the app has none, so it gets the 419 of an expired one.
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return ApiResponse::error('Tu sesión expiró. Intenta de nuevo.', 419);
        }

        return $next($request);
    }
}
