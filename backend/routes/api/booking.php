<?php

use App\Http\Controllers\Api\Booking\BookingAppointmentController;
use App\Http\Controllers\Api\Booking\BookingCatalogController;
use App\Http\Controllers\Api\Booking\BookingHoldController;
use App\Http\Controllers\Api\Booking\BookingScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:booking')->group(function () {
    Route::get('/services', [BookingCatalogController::class, 'services']);
    Route::get('/workers', [BookingCatalogController::class, 'workers']);
    Route::get('/days', [BookingScheduleController::class, 'days']);
    Route::get('/slots', [BookingScheduleController::class, 'slots']);
});

Route::middleware(['session.required', 'throttle:booking-hold'])->group(function () {
    Route::post('/hold', [BookingHoldController::class, 'store']);
    Route::delete('/hold', [BookingHoldController::class, 'destroy']);
});

Route::middleware(['session.required', 'throttle:booking-confirm'])->group(function () {
    Route::post('/appointments', [BookingAppointmentController::class, 'store']);
});
