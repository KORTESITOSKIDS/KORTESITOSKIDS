<?php

use App\Http\Controllers\Api\Countries\CountryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CountryController::class, 'index']);
