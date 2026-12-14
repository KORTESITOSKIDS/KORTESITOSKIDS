<?php

use App\Http\Controllers\Api\Business\BusinessController;
use App\Http\Controllers\Api\Business\ManageBusinessController;
use Illuminate\Support\Facades\Route;

Route::get('/business', [BusinessController::class, 'show']);

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin/business')->group(function () {
    Route::get('/', [ManageBusinessController::class, 'show']);
    Route::put('/', [ManageBusinessController::class, 'update']);
});
