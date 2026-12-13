<?php

use App\Http\Controllers\Api\Categories\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CategoryController::class, 'index']);

Route::prefix('admin/categories')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/', [CategoryController::class, 'manage']);
    Route::post('/', [CategoryController::class, 'store']);
    Route::put('/{category}', [CategoryController::class, 'update'])->whereUuid('category');
    Route::delete('/{category}', [CategoryController::class, 'destroy'])->whereUuid('category');
});
