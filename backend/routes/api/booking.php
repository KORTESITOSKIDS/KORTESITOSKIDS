<?php

use App\Http\Controllers\Api\Booking\BookingCatalogController;
use App\Http\Controllers\Api\Booking\BookingScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:booking')->group(function () {
    Route::get('/services', [BookingCatalogController::class, 'services']);
    Route::get('/workers', [BookingCatalogController::class, 'workers']);
    Route::get('/days', [BookingScheduleController::class, 'days']);
    Route::get('/slots', [BookingScheduleController::class, 'slots']);
});
