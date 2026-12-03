<?php

use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::post('/session', [LoginController::class, 'login'])->middleware('throttle:login');
    Route::post('/account', [RegisterController::class, 'register'])->middleware('throttle:register');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/session', [LoginController::class, 'me'])->middleware('role:admin,worker,client');
    Route::delete('/session', [LoginController::class, 'logout']);
});
