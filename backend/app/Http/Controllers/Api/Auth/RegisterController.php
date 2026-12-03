<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $user->terms_accepted_at = now();
        $user->save();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return ApiResponse::success(new UserResource($user->refresh()), 'Cuenta creada.', 201);
    }
}
