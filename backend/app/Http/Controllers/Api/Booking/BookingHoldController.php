<?php

namespace App\Http\Controllers\Api\Booking;

use App\Actions\Booking\HoldSlot;
use App\Actions\Booking\ReleaseHold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\BookingHoldRequest;
use App\Http\Resources\BookingHoldResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingHoldController extends Controller
{
    public function store(BookingHoldRequest $request, HoldSlot $holdSlot): JsonResponse
    {
        $hold = $holdSlot->handle($request->session(), $request->worker(), $request->service(), $request->startsAt());
        $minutes = config('booking.hold_min');

        return ApiResponse::success(new BookingHoldResource($hold), "Te apartamos este horario por {$minutes} minutos.", 201);
    }

    public function destroy(Request $request, ReleaseHold $releaseHold): JsonResponse
    {
        $releaseHold->handle($request->session());

        return ApiResponse::success(message: 'Soltamos el horario.');
    }
}
