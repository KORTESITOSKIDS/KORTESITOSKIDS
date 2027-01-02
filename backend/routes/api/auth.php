<?php

use App\Http\Controllers\Api\Auth\AccountController;
use App\Http\Controllers\Api\Auth\EmailCheckController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\GoogleLoginController;
use App\Http\Controllers\Api\Auth\GoogleRegisterController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::post('/session', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::post('/account', [RegisterController::class, 'register'])->middleware('throttle:register');
    Route::post('/email-check', [EmailCheckController::class, 'check'])->middleware('throttle:email-check');
    Route::post('/password-reset', [PasswordResetController::class, 'sendLink'])->middleware('throttle:password-reset');
    Route::put('/password', [PasswordResetController::class, 'reset'])->middleware('throttle:password');

    Route::prefix('google')->group(function () {
        Route::post('/session', [GoogleLoginController::class, 'login'])->middleware('throttle:google');
        Route::post('/registration', [GoogleRegisterController::class, 'start'])->middleware('throttle:google');
        Route::post('/account', [GoogleRegisterController::class, 'register'])->middleware('throttle:register');
    });

    Route::middleware('verification.pending')->group(function () {
        Route::get('/verification', [EmailVerificationController::class, 'show']);
        Route::post('/verification', [EmailVerificationController::class, 'verify'])->middleware('throttle:verification');
        Route::post('/verification/code', [EmailVerificationController::class, 'resend'])->middleware('throttle:verification');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/session', [LoginController::class, 'me'])->middleware('role:admin,worker,client');
    Route::delete('/session', [LoginController::class, 'logout']);

    Route::middleware('role:admin,worker,client')->group(function () {
        Route::put('/account', [AccountController::class, 'update']);
        Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:account-password');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/account/photo', [AccountController::class, 'showPhoto']);
        Route::post('/account/photo', [AccountController::class, 'savePhoto']);
        Route::delete('/account/photo', [AccountController::class, 'removePhoto']);
    });
});
