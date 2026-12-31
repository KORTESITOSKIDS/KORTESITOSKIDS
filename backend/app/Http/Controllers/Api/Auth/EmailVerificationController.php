<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\RegisterClient;
use App\Actions\Auth\SendVerificationCode;
use App\Actions\Auth\StartEmailVerification;
use App\Actions\Auth\VerifyEmailCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailVerificationController extends Controller
{
    public function show(Request $request, SendVerificationCode $sender): JsonResponse
    {
        return ApiResponse::success($sender->state($request->attributes->get('pendingUser')));
    }

    public function verify(VerifyEmailRequest $request, VerifyEmailCode $verifier, RegisterClient $registration): JsonResponse
    {
        $user = $request->attributes->get('pendingUser');
        $verifier->handle($user, $request->validated('code'), $registration->pending($request, $user));

        $request->session()->forget([StartEmailVerification::SESSION_KEY, RegisterClient::SESSION_KEY]);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return ApiResponse::success(new UserResource($user->refresh()), 'Correo verificado.');
    }

    public function resend(Request $request, SendVerificationCode $sender): JsonResponse
    {
        $user = $request->attributes->get('pendingUser');
        $sender->handle($user);

        return ApiResponse::success($sender->state($user), 'Te enviamos un código nuevo.');
    }
}
