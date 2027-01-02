<?php

use App\Http\Controllers\Api\Workers\InvitationAcceptanceController;
use App\Http\Controllers\Api\Workers\OwnScheduleController;
use App\Http\Controllers\Api\Workers\StaffInvitationController;
use App\Http\Controllers\Api\Workers\TeamController;
use App\Http\Controllers\Api\Workers\WorkerShiftsController;
use App\Http\Controllers\Api\Workers\WorkerTypeController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:invitation')->group(function () {
    Route::post('/invitation-check', [InvitationAcceptanceController::class, 'show']);
    Route::put('/invitation', [InvitationAcceptanceController::class, 'accept']);
});

Route::prefix('admin/workers')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/types', [WorkerTypeController::class, 'index']);
    Route::post('/types', [WorkerTypeController::class, 'store']);
    Route::put('/types/{workerType}', [WorkerTypeController::class, 'update'])->whereUuid('workerType');
    Route::delete('/types/{workerType}', [WorkerTypeController::class, 'destroy'])->whereUuid('workerType');

    Route::post('/invitations', [StaffInvitationController::class, 'store'])->middleware('throttle:account-password');
    Route::put('/invitations/{invitation}', [StaffInvitationController::class, 'update'])->whereUuid('invitation');
    Route::delete('/invitations/{invitation}', [StaffInvitationController::class, 'destroy'])->whereUuid('invitation');

    Route::get('/', [TeamController::class, 'index']);
    Route::get('/{member}', [TeamController::class, 'show'])->whereUuid('member');
    Route::put('/{member}', [TeamController::class, 'update'])->whereUuid('member');
    Route::put('/status/{member}', [TeamController::class, 'status'])->whereUuid('member')->middleware('throttle:account-password');
    Route::get('/photo/{member}', [TeamController::class, 'showPhoto'])->whereUuid('member');
    Route::post('/photo/{member}', [TeamController::class, 'savePhoto'])->whereUuid('member');
    Route::delete('/photo/{member}', [TeamController::class, 'removePhoto'])->whereUuid('member');
    Route::put('/shifts/{member}', [WorkerShiftsController::class, 'update'])->whereUuid('member');
});

Route::get('/worker/schedule', [OwnScheduleController::class, 'show'])->middleware(['auth:sanctum', 'role:worker']);
