<?php

use App\Http\Controllers\Api\Workers\InvitationAcceptanceController;
use App\Http\Controllers\Api\Workers\StaffInvitationController;
use App\Http\Controllers\Api\Workers\WorkerTypeController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/invitation-check', [InvitationAcceptanceController::class, 'show']);
    Route::put('/invitation', [InvitationAcceptanceController::class, 'accept']);
});

Route::prefix('admin/workers')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/types', [WorkerTypeController::class, 'index']);

    Route::post('/invitations', [StaffInvitationController::class, 'store']);
    Route::put('/invitations/{invitation}', [StaffInvitationController::class, 'update'])->whereUuid('invitation');
    Route::delete('/invitations/{invitation}', [StaffInvitationController::class, 'destroy'])->whereUuid('invitation');
});
