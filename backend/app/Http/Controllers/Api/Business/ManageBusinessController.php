<?php

namespace App\Http\Controllers\Api\Business;

use App\Actions\Business\UpdateBusiness;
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
        return ApiResponse::success(new BusinessResource(Business::current()->loadSchedule()));
    }

    public function update(UpdateBusinessRequest $request, UpdateBusiness $updateBusiness): JsonResponse
    {
        $business = $updateBusiness->handle($request->user(), $request->validated());

        return ApiResponse::success(new BusinessResource($business->loadSchedule()), 'Datos del negocio guardados.');
    }
}
