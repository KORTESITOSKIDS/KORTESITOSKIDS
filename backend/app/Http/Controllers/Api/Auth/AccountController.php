<?php

namespace App\Http\Controllers\Api\Auth;

use App\Actions\Images\ReadStoredImage;
use App\Actions\Workers\SaveStaffPhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateAccountRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Workers\StaffPhotoRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function update(UpdateAccountRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return ApiResponse::success(new UserResource($user->load('phoneCountry')), 'Guardamos tus datos.');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $created = $user->password === null;

        // A new remember token and password hash close the other sessions.
        $user->forceFill([
            'password' => $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        return ApiResponse::success(
            new UserResource($user),
            $created ? 'Creamos tu contraseña.' : 'Cambiamos tu contraseña.',
        );
    }

    // Only admins choose their own photo; a worker's is chosen by an admin.
    public function showPhoto(Request $request, ReadStoredImage $readImage): JsonResponse
    {
        return ApiResponse::success(['image' => $readImage->handle($request->user()->storedAvatarPath())]);
    }

    public function savePhoto(StaffPhotoRequest $request, SaveStaffPhoto $savePhoto): JsonResponse
    {
        $user = $request->user();
        $savePhoto->handle($user, $request->file('image'), $user);

        return ApiResponse::success(new UserResource($user->refresh()->load('phoneCountry')), 'Guardamos tu foto.');
    }

    public function removePhoto(Request $request, SaveStaffPhoto $savePhoto): JsonResponse
    {
        $user = $request->user();
        $savePhoto->handle($user, null, $user);

        return ApiResponse::success(new UserResource($user->refresh()->load('phoneCountry')), 'Quitamos tu foto.');
    }
}
