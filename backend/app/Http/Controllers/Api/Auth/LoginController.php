<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\RegisterClient;
use App\Actions\Auth\StartEmailVerification;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function login(LoginRequest $request, StartEmailVerification $verification): JsonResponse
    {
        $guard = Auth::guard('web');
        $credentials = [...$request->validated(), 'active' => true];

        if (! $guard->validate($credentials)) {
            throw ValidationException::withMessages(['email' => 'Correo o contraseña incorrectos.']);
        }

        $user = $guard->getLastAttempted();
        if (config('hashing.rehash_on_login', true)) {
            $guard->getProvider()->rehashPasswordIfRequired($user, $credentials);
        }

        if (! $user->hasVerifiedEmail()) {
            $result = $verification->handle($request, $user);
            $request->session()->forget(RegisterClient::SESSION_KEY);

            return ApiResponse::success(
                ['verification' => $result['verification']],
                $result['sent'] ? 'Te enviamos un código a tu correo.' : 'Escribe el código que te enviamos a tu correo.',
            );
        }

        $guard->login($user);
        $request->session()->regenerate();

        return ApiResponse::success(new UserResource($user), 'Sesión iniciada.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(new UserResource($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ApiResponse::success(message: 'Sesión cerrada.');
    }
}
