<?php

namespace App\Http\Controllers\Api\Workers;

use App\Actions\Images\ReadStoredImage;
use App\Actions\Workers\DeactivateStaff;
use App\Actions\Workers\ReactivateStaff;
use App\Actions\Workers\SaveStaffPhoto;
use App\Actions\Workers\UpdateTeamMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workers\StaffPhotoRequest;
use App\Http\Requests\Workers\TeamMemberStatusRequest;
use App\Http\Requests\Workers\UpdateTeamMemberRequest;
use App\Http\Resources\TeamMemberDetailResource;
use App\Http\Resources\TeamMemberResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    // Invitations that need an answer first, then active people, then turned-off accounts.
    private const ORDER = ['expired' => 0, 'pending' => 1, 'active' => 2, 'inactive' => 3];

    public function index(): JsonResponse
    {
        $members = User::query()->team()->with(['staffInvitation', 'worker.workerType', 'worker.shifts.businessHour'])->get()
            ->sortBy([
                fn (User $a, User $b) => self::ORDER[$a->teamStatus()] <=> self::ORDER[$b->teamStatus()],
                fn (User $a, User $b) => strcasecmp($a->name, $b->name),
            ])->values();

        return ApiResponse::success(TeamMemberResource::collection($members));
    }

    public function show(string $member): JsonResponse
    {
        return ApiResponse::success(new TeamMemberDetailResource($this->find($member)));
    }

    public function update(UpdateTeamMemberRequest $request, string $member, UpdateTeamMember $updateMember): JsonResponse
    {
        $updated = $updateMember->handle($this->find($member), $request->validated(), $request->user());

        return ApiResponse::success(new TeamMemberDetailResource($this->find($updated->id)), "Guardamos los datos de {$updated->name}.");
    }

    public function status(
        TeamMemberStatusRequest $request,
        string $member,
        DeactivateStaff $deactivate,
        ReactivateStaff $reactivate,
    ): JsonResponse {
        $found = $this->find($member);
        $active = $request->boolean('active');
        $active ? $reactivate->handle($found, $request->user()) : $deactivate->handle($found, $request->user());
        $message = $active
            ? "Reactivamos la cuenta de {$found->name}."
            : "Desactivamos la cuenta de {$found->name}. Ya no puede entrar ni aparece en las reservas.";

        return ApiResponse::success(new TeamMemberDetailResource($this->find($found->id)), $message);
    }

    public function showPhoto(string $member, ReadStoredImage $readImage): JsonResponse
    {
        $found = User::query()->team()->findOrFail($member);

        return ApiResponse::success(['image' => $readImage->handle($found->storedAvatarPath())]);
    }

    public function savePhoto(StaffPhotoRequest $request, string $member, SaveStaffPhoto $savePhoto): JsonResponse
    {
        $found = $this->find($member);
        $savePhoto->handle($found, $request->file('image'), $request->user());

        return ApiResponse::success(new TeamMemberDetailResource($this->find($found->id)), "Guardamos la foto de {$found->name}.");
    }

    public function removePhoto(Request $request, string $member, SaveStaffPhoto $savePhoto): JsonResponse
    {
        $found = $this->find($member);
        $savePhoto->handle($found, null, $request->user());

        return ApiResponse::success(new TeamMemberDetailResource($this->find($found->id)), "Quitamos la foto de {$found->name}.");
    }

    private function find(string $id): User
    {
        return User::query()->team()->with(TeamMemberDetailResource::RELATIONS)->findOrFail($id);
    }
}
