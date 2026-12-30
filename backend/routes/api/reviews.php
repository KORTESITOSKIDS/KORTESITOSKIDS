<?php

use App\Http\Controllers\Api\Reviews\GoogleReviewsController;
use Illuminate\Support\Facades\Route;

// Each call may reach Google: a visitor gets 20 a minute.
Route::get('/reviews', [GoogleReviewsController::class, 'show'])->middleware('throttle:20,1');
