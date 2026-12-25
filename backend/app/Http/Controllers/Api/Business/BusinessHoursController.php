<?php

namespace App\Http\Controllers\Api\Business;

use App\Actions\Business\SaveBusinessHours;
use App\Http\Controllers\Controller;
use App\Http\Requests\Business\BusinessHoursRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class BusinessHoursController extends Controller
{
    public function update(BusinessHoursRequest $request, SaveBusinessHours $saveHours): JsonResponse
    {
        $business = $saveHours->handle($request->user(), $request->validated());

        return ApiResponse::success(new BusinessResource($business), 'Horario guardado.');
    }
}
