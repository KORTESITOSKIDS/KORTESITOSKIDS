<?php

namespace App\Http\Controllers\Api\Workers;

use App\Actions\Workers\SaveWorkerShifts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workers\WorkerShiftsRequest;
use App\Http\Resources\TeamMemberDetailResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class WorkerShiftsController extends Controller
{
    // Admins don't attend clients, so they have no shifts and get a 404.
    public function update(WorkerShiftsRequest $request, string $member, SaveWorkerShifts $saveShifts): JsonResponse
    {
        $found = User::query()->team()->whereHas('worker')->with('worker')->findOrFail($member);
        $saveShifts->handle($found, $request->validated(), $request->user());
        $saved = User::query()->with(TeamMemberDetailResource::RELATIONS)->findOrFail($found->id);

        return ApiResponse::success(new TeamMemberDetailResource($saved), "Guardamos el horario de {$found->name}.");
    }
}
