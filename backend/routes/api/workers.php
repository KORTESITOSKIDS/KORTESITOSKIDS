<?php

use App\Http\Controllers\Api\Workers\InvitationAcceptanceController;
use App\Http\Controllers\Api\Workers\StaffInvitationController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/invitation-check', [InvitationAcceptanceController::class, 'show']);
    Route::put('/invitation', [InvitationAcceptanceController::class, 'accept']);
});

Route::prefix('admin/workers/invitations')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/', [StaffInvitationController::class, 'store']);
    Route::put('/{invitation}', [StaffInvitationController::class, 'update'])->whereUuid('invitation');
    Route::delete('/{invitation}', [StaffInvitationController::class, 'destroy'])->whereUuid('invitation');
});
