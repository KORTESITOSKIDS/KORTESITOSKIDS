<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EmailCheckRequest;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class EmailCheckController extends Controller
{
    public function check(EmailCheckRequest $request): JsonResponse
    {
        return ApiResponse::success(message: 'El correo está disponible.');
    }
}
