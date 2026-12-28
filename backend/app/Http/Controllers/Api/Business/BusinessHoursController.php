<?php

namespace App\Http\Controllers\Api\Business;

use App\Actions\Business\SaveBusinessHours;
use App\Actions\Workers\FindShiftsOutsideHours;
use App\Http\Controllers\Controller;
use App\Http\Requests\Business\BusinessHoursRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class BusinessHoursController extends Controller
{
    private const NAMES_IN_MESSAGE = 3;

    public function update(BusinessHoursRequest $request, SaveBusinessHours $saveHours, FindShiftsOutsideHours $findOutside): JsonResponse
    {
        $business = $saveHours->handle($request->user(), $request->validated());

        return ApiResponse::success(new BusinessResource($business), $this->message($findOutside->handle()));
    }

    // Names who was left with shifts outside the hours; their shifts stay as they were.
    private function message(Collection $outside): string
    {
        if ($outside->isEmpty()) {
            return 'Horario guardado.';
        }

        $who = $outside->count() > self::NAMES_IN_MESSAGE
            ? "{$outside->count()} personas tienen"
            : $outside->pluck('name')->join(', ', ' y ').($outside->count() === 1 ? ' tiene' : ' tienen');

        return "Horario guardado. {$who} franjas por fuera del nuevo horario; revísalas en «Equipo».";
    }
}
