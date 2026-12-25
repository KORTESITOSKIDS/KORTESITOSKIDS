<?php

use App\Exceptions\ApiException;
use App\Http\Controllers\Api\Categories\CategoryController;
use App\Http\Controllers\Api\Categories\CategoryOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CategoryController::class, 'index']);

Route::prefix('admin/categories')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    $renamed = fn () => throw new ApiException(404, 'Esta categoría cambió de nombre o ya no existe.');

    Route::get('/', [CategoryController::class, 'manage']);
    Route::post('/', [CategoryController::class, 'store']);
    Route::put('/{category:slug}', [CategoryController::class, 'update'])->missing($renamed);
    Route::delete('/{category:slug}', [CategoryController::class, 'destroy'])->missing($renamed);
});

Route::put('/admin/category-order', [CategoryOrderController::class, 'update'])->middleware(['auth:sanctum', 'role:admin']);
