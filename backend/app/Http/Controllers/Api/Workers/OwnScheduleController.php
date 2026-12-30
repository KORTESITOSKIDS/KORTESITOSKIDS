<?php

namespace App\Http\Controllers\Api\Workers;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessHourResource;
use App\Http\Resources\SpecialDateResource;
use App\Http\Resources\WorkerShiftResource;
use App\Http\Responses\ApiResponse;
use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnScheduleController extends Controller
{
    // The signed-in worker's week, the business hours and the special dates of the coming month; only an admin changes them.
    public function show(Request $request): JsonResponse
    {
        $worker = $request->user()->worker()->with('shifts.businessHour')->first();
        $business = Business::current()->loadSchedule(upcomingOnly: true);

        return ApiResponse::success([
            'shifts' => WorkerShiftResource::collection($worker?->shifts ?? collect()),
            'hours' => BusinessHourResource::collection($business->hours),
            'special_dates' => SpecialDateResource::collection($business->specialDates),
        ]);
    }
}
