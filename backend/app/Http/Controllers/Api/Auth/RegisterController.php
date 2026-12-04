<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\RegisterClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    public function register(RegisterRequest $request, RegisterClient $registerClient): JsonResponse
    {
        $result = $registerClient->handle($request, $request->safe()->only(['name', 'email', 'phone_country_id', 'phone', 'password']));
        $verification = $result['verification'];

        $message = match (true) {
            $result['sent'] => 'Cuenta creada. Te enviamos un código a tu correo.',
            $verification['resend_in'] === null => 'Cuenta creada. Hoy no podemos enviar más códigos; inténtalo mañana.',
            default => 'Cuenta creada. Escribe el código que te enviamos a tu correo.',
        };

        return ApiResponse::success(['verification' => $verification], $message, 201);
    }
}
