<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\ResetPassword;
use App\Actions\Auth\SendPasswordResetLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordResetLinkRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class PasswordResetController extends Controller
{
    public function sendLink(PasswordResetLinkRequest $request, SendPasswordResetLink $sendLink): JsonResponse
    {
        $resendIn = $sendLink->handle($request->validated('email'));

        return ApiResponse::success(
            ['resend_in' => $resendIn, 'expires_in' => config('auth.passwords.users.expire') * 60],
            'Si el correo tiene una cuenta, te enviamos un enlace para crear una contraseña nueva.',
        );
    }

    public function reset(ResetPasswordRequest $request, ResetPassword $resetPassword): JsonResponse
    {
        $resetPassword->handle($request->safe()->only(['token', 'email', 'password', 'password_confirmation']));

        return ApiResponse::success(message: 'Contraseña actualizada. Inicia sesión.');
    }
}
