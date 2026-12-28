<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Actions\Inventory\MoveProduct;
use App\Actions\Inventory\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\MoveProductRequest;
use App\Http\Requests\Inventory\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::query()->with('category', 'editor:id,name')->alphabetical()->get();

        return ApiResponse::success(ProductResource::collection($products));
    }

    public function lowStock(): JsonResponse
    {
        $products = Product::query()->lowStock()->with('category')->alphabetical()->get();

        return ApiResponse::success(ProductResource::collection($products));
    }

    public function show(Product $product): JsonResponse
    {
        return ApiResponse::success(new ProductResource($product->load('category', 'editor:id,name')));
    }

    public function store(ProductRequest $request, SaveProduct $save): JsonResponse
    {
        $product = $save->handle($request->user(), $request->validated());

        return ApiResponse::success(new ProductResource($product), 'Producto creado.', 201);
    }

    public function move(MoveProductRequest $request, Product $product, MoveProduct $move): JsonResponse
    {
        $product = $move->handle($request->user(), $product, $request->validated());

        $message = $product->category
            ? "Producto movido a {$product->category->name}."
            : 'Se quitó la categoría del producto.';

        return ApiResponse::success(new ProductResource($product), $message);
    }

    public function update(ProductRequest $request, Product $product, SaveProduct $save): JsonResponse
    {
        $product = $save->handle($request->user(), $request->validated(), $product);

        return ApiResponse::success(new ProductResource($product), 'Producto actualizado.');
    }
}
