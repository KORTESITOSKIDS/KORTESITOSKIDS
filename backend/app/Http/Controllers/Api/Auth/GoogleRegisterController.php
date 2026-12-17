<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\RegisterGoogleClient;
use App\Actions\Auth\StartGoogleRegistration;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleCredentialRequest;
use App\Http\Requests\Auth\GoogleRegisterRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class GoogleRegisterController extends Controller
{
    public function start(GoogleCredentialRequest $request, StartGoogleRegistration $registration): JsonResponse
    {
        $identity = $request->identity();
        $registration->handle($request, $identity);

        return ApiResponse::success(
            ['registration' => ['email' => $identity->email, 'name' => $identity->name]],
            'Completa tus datos para crear tu cuenta.',
        );
    }

    public function register(GoogleRegisterRequest $request, RegisterGoogleClient $registerClient): JsonResponse
    {
        $user = $registerClient->handle($request, $request->safe()->only(['name', 'phone_country_id', 'phone']));

        return ApiResponse::success(new UserResource($user), 'Cuenta creada. Sesión iniciada.', 201);
    }
}
