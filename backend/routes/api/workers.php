<?php

use App\Http\Controllers\Api\Workers\StaffInvitationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/workers/invitations')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::post('/', [StaffInvitationController::class, 'store']);
    Route::put('/{invitation}', [StaffInvitationController::class, 'update'])->whereUuid('invitation');
    Route::delete('/{invitation}', [StaffInvitationController::class, 'destroy'])->whereUuid('invitation');
});
