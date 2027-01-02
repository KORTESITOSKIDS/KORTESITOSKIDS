<?php

use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(base_path('routes/api/auth.php'));
Route::prefix('countries')->group(base_path('routes/api/countries.php'));
Route::group([], base_path('routes/api/workers.php'));
Route::group([], base_path('routes/api/business.php'));
Route::group([], base_path('routes/api/categories.php'));
Route::group([], base_path('routes/api/services.php'));
Route::prefix('webhooks')->group(base_path('routes/api/webhooks.php'));
Route::group([], base_path('routes/api/inventory.php'));
Route::group([], base_path('routes/api/reviews.php'));
Route::prefix('booking')->group(base_path('routes/api/booking.php'));
