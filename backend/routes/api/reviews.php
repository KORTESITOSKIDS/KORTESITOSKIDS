<?php

use App\Http\Controllers\Api\Reviews\GoogleReviewsController;
use Illuminate\Support\Facades\Route;

// Each call may reach Google: a visitor gets five an hour (AppServiceProvider).
Route::get('/reviews', [GoogleReviewsController::class, 'show'])->middleware('throttle:reviews');
