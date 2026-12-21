<?php

namespace App\Http\Controllers\Api\Workers;

use App\Actions\Workers\AcceptInvitation;
use App\Actions\Workers\FindInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workers\AcceptInvitationRequest;
use App\Http\Requests\Workers\InvitationCodeRequest;
use App\Http\Resources\InvitationPreviewResource;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class InvitationAcceptanceController extends Controller
{
    public function show(InvitationCodeRequest $request, FindInvitation $findInvitation): JsonResponse
    {
        return ApiResponse::success(new InvitationPreviewResource($findInvitation->handle($request->validated('code'))));
    }

    // Any other session open in this browser is replaced by the invited account.
    public function accept(AcceptInvitationRequest $request, AcceptInvitation $acceptInvitation): JsonResponse
    {
        $user = $acceptInvitation->handle($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return ApiResponse::success(new UserResource($user), 'Te damos la bienvenida al equipo.');
    }
}
