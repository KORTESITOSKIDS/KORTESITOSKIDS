<?php

namespace App\Http\Controllers\Api\Booking;

use App\Actions\Booking\FindDaySlots;
use App\Actions\Booking\ListBookingDays;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\BookingScheduleRequest;
use App\Http\Requests\Booking\BookingSlotsRequest;
use App\Http\Resources\BookingSlotResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class BookingScheduleController extends Controller
{
    public function days(BookingScheduleRequest $request, ListBookingDays $listDays): JsonResponse
    {
        return ApiResponse::success($listDays->handle($request->worker(), $request->service()));
    }

    public function slots(BookingSlotsRequest $request, FindDaySlots $findSlots): JsonResponse
    {
        $day = $findSlots->handle($request->worker(), $request->service(), $request->validated('date'));

        return ApiResponse::success([...$day, 'slots' => BookingSlotResource::collection($day['slots'])]);
    }
}
