<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Auth\SignInWithGoogle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleCredentialRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class GoogleLoginController extends Controller
{
    public function login(GoogleCredentialRequest $request, SignInWithGoogle $signIn): JsonResponse
    {
        $user = $signIn->handle($request, $request->identity());

        return ApiResponse::success(new UserResource($user), 'Sesión iniciada.');
    }
}
