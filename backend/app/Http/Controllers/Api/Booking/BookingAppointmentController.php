<?php

namespace App\Http\Controllers\Api\Booking;

use App\Actions\Booking\ConfirmBooking;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\BookingConfirmRequest;
use App\Http\Resources\BookingAppointmentResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class BookingAppointmentController extends Controller
{
    public function store(BookingConfirmRequest $request, ConfirmBooking $confirmBooking): JsonResponse
    {
        $appointment = $confirmBooking->handle($request->session(), $request->client());

        return ApiResponse::success(new BookingAppointmentResource($appointment->load(['service', 'worker.user'])), 'Tu cita quedó reservada.', 201);
    }
}
