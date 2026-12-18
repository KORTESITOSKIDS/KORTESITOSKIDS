<?php

use App\Http\Controllers\Api\Services\ServiceCatalogController;
use App\Http\Controllers\Api\Services\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/services', [ServiceCatalogController::class, 'index']);

Route::prefix('admin/services')->middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('/', [ServiceController::class, 'index']);
    Route::get('/board', [ServiceController::class, 'board']);
    Route::get('/workers', [ServiceController::class, 'workers']);
    Route::post('/', [ServiceController::class, 'store']);
    Route::get('/{service}', [ServiceController::class, 'show'])->whereUuid('service');
    Route::put('/{service}', [ServiceController::class, 'update'])->whereUuid('service');
    Route::patch('/{service}/category', [ServiceController::class, 'move'])->whereUuid('service');
});
