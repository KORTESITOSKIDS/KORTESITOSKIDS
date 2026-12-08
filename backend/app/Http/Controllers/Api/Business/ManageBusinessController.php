<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Http\Requests\Business\UpdateBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Responses\ApiResponse;
use App\Models\Business;
use Illuminate\Http\JsonResponse;

class ManageBusinessController extends Controller
{
    public function show(): JsonResponse
    {
        return ApiResponse::success(new BusinessResource(Business::current()));
    }

    public function update(UpdateBusinessRequest $request): JsonResponse
    {
        $business = Business::current();
        $business->fill($request->validated());
        $business->user()->associate($request->user());
        $business->save();

        return ApiResponse::success(new BusinessResource($business), 'Datos del negocio guardados.');
    }
}
