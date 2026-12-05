<?php

use App\Http\Controllers\Api\Auth\EmailCheckController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::post('/session', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::post('/account', [RegisterController::class, 'register'])->middleware('throttle:register');
    Route::post('/email-check', [EmailCheckController::class, 'check'])->middleware('throttle:email-check');

    Route::middleware('verification.pending')->group(function () {
        Route::get('/verification', [EmailVerificationController::class, 'show']);
        Route::post('/verification', [EmailVerificationController::class, 'verify'])->middleware('throttle:verification');
        Route::post('/verification/code', [EmailVerificationController::class, 'resend'])->middleware('throttle:verification');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/session', [LoginController::class, 'me'])->middleware('role:admin,worker,client');
    Route::delete('/session', [LoginController::class, 'logout']);
});
