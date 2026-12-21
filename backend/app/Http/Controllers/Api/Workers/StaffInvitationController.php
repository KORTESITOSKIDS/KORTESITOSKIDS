<?php

namespace App\Http\Controllers\Api\Workers;

use App\Actions\Workers\CancelInvitation;
use App\Actions\Workers\InviteStaff;
use App\Actions\Workers\ResendInvitation;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workers\InviteStaffRequest;
use App\Http\Resources\StaffInvitationResource;
use App\Http\Responses\ApiResponse;
use App\Models\StaffInvitation;
use Illuminate\Http\JsonResponse;

class StaffInvitationController extends Controller
{
    public function store(InviteStaffRequest $request, InviteStaff $invite): JsonResponse
    {
        $invitation = $invite->handle($request->validated(), $request->user());
        $name = $invitation->user->name;
        $message = $invitation->user->role === Role::Client
            ? "Invitamos a {$name}. Su correo ya era de un cliente: seguirá como cliente hasta que acepte."
            : "Invitamos a {$name}. El enlace vence en 48 horas.";

        return ApiResponse::success(new StaffInvitationResource($invitation), $message, 201);
    }

    public function update(StaffInvitation $invitation, ResendInvitation $resend): JsonResponse
    {
        $invitation = $resend->handle($invitation);

        return ApiResponse::success(new StaffInvitationResource($invitation), "Reenviamos la invitación a {$invitation->user->email}.");
    }

    public function destroy(StaffInvitation $invitation, CancelInvitation $cancel): JsonResponse
    {
        $cancel->handle($invitation);

        return ApiResponse::success(message: 'Cancelamos la invitación.');
    }
}
