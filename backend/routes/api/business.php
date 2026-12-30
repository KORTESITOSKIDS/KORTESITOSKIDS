<?php

use App\Exceptions\ApiException;
use App\Http\Controllers\Api\Business\BusinessController;
use App\Http\Controllers\Api\Business\BusinessHoursController;
use App\Http\Controllers\Api\Business\ManageBusinessController;
use App\Http\Controllers\Api\Business\SpecialDateController;
use Illuminate\Support\Facades\Route;

Route::get('/business', [BusinessController::class, 'show']);

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin/business')->group(function () {
    $gone = fn () => throw new ApiException(404, 'Ese día especial ya no existe.');

    Route::get('/', [ManageBusinessController::class, 'show']);
    Route::put('/', [ManageBusinessController::class, 'update']);
    Route::put('/hours', [BusinessHoursController::class, 'update']);
    Route::post('/special-dates', [SpecialDateController::class, 'store']);
    Route::put('/special-dates/{specialDate}', [SpecialDateController::class, 'update'])->whereUuid('specialDate')->missing($gone);
    Route::delete('/special-dates/{specialDate}', [SpecialDateController::class, 'destroy'])->whereUuid('specialDate')->missing($gone);
});
