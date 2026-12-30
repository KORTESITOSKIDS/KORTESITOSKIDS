<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Actions\Inventory\DeleteProductCategory;
use App\Actions\Inventory\SaveProductCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ProductCategoryRequest;
use App\Http\Resources\ProductCategoryResource;
use App\Http\Responses\ApiResponse;
use App\Models\ProductCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = ProductCategory::query()->withCount('products')->with('editor:id,name')
            ->orderByRaw('LOWER(name)')->orderBy('id')->get();

        return ApiResponse::success(ProductCategoryResource::collection($categories));
    }

    public function store(ProductCategoryRequest $request, SaveProductCategory $save): JsonResponse
    {
        $category = $save->handle($request->user(), $request->validated('name'), null, $request->validated('active'));

        return ApiResponse::success($this->resource($category), 'Categoría creada.', 201);
    }

    public function update(ProductCategoryRequest $request, ProductCategory $productCategory, SaveProductCategory $save): JsonResponse
    {
        $category = $save->handle($request->user(), $request->validated('name'), $productCategory, $request->validated('active'));

        return ApiResponse::success($this->resource($category), 'Categoría actualizada.');
    }

    public function destroy(Request $request, ProductCategory $productCategory, DeleteProductCategory $delete): JsonResponse
    {
        $data = $request->validate(['move_to' => ['nullable', 'string', 'max:60']], ['move_to' => 'Elige a qué categoría pasan los productos.']);
        $delete->handle($request->user(), $productCategory, $data['move_to'] ?? null);

        return ApiResponse::success(message: 'Categoría eliminada.');
    }

    private function resource(ProductCategory $category): ProductCategoryResource
    {
        return new ProductCategoryResource($category->loadCount('products')->load('editor:id,name'));
    }
}
