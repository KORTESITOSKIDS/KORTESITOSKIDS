<?php

namespace App\Http\Controllers\Api\Business;

use App\Actions\Business\DeleteSpecialDate;
use App\Actions\Business\SaveSpecialDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Business\SpecialDateRequest;
use App\Http\Resources\SpecialDateResource;
use App\Http\Responses\ApiResponse;
use App\Models\BusinessSpecialDate;
use Illuminate\Http\JsonResponse;

class SpecialDateController extends Controller
{
    public function store(SpecialDateRequest $request, SaveSpecialDate $save): JsonResponse
    {
        $specialDate = $save->handle($request->user(), $request->validated());

        return ApiResponse::success(new SpecialDateResource($specialDate), 'Día especial guardado.', 201);
    }

    public function update(SpecialDateRequest $request, BusinessSpecialDate $specialDate, SaveSpecialDate $save): JsonResponse
    {
        $specialDate = $save->handle($request->user(), $request->validated(), $specialDate);

        return ApiResponse::success(new SpecialDateResource($specialDate), 'Día especial guardado.');
    }

    public function destroy(BusinessSpecialDate $specialDate, DeleteSpecialDate $delete): JsonResponse
    {
        $delete->handle($specialDate);

        return ApiResponse::success(message: 'Día especial quitado.');
    }
}
