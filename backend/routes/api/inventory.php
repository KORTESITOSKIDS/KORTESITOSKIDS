<?php

use App\Http\Controllers\Api\Inventory\InventoryReportController;
use App\Http\Controllers\Api\Inventory\MovementController;
use App\Http\Controllers\Api\Inventory\ProductCategoryController;
use App\Http\Controllers\Api\Inventory\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/inventory')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/categories', [ProductCategoryController::class, 'index']);
    Route::post('/categories', [ProductCategoryController::class, 'store']);
    Route::put('/categories/{productCategory}', [ProductCategoryController::class, 'update']);
    Route::delete('/categories/{productCategory}', [ProductCategoryController::class, 'destroy']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/counts', [ProductController::class, 'counts']);
    Route::get('/products/all', [ProductController::class, 'all']);
    Route::get('/products/low-stock', [ProductController::class, 'lowStock']);
    Route::post('/products', [ProductController::class, 'store']);
    Route::get('/products/{product}', [ProductController::class, 'show'])->where('product', 'PRD-[0-9]{8}');
    Route::put('/products/{product}', [ProductController::class, 'update'])->where('product', 'PRD-[0-9]{8}');
    Route::patch('/products/{product}/category', [ProductController::class, 'move'])->where('product', 'PRD-[0-9]{8}');

    Route::get('/products/{product}/movements', [MovementController::class, 'product'])->where('product', 'PRD-[0-9]{8}');
    Route::post('/products/{product}/movements', [MovementController::class, 'store'])->where('product', 'PRD-[0-9]{8}');
    Route::get('/movements', [MovementController::class, 'index']);
    Route::get('/movements/authors', [MovementController::class, 'authors']);
    Route::post('/movements/{movement}/reversal', [MovementController::class, 'reverse'])->whereUuid('movement');

    Route::get('/report', [InventoryReportController::class, 'show']);
});
