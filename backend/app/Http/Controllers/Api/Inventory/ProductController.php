<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Actions\Inventory\MoveProduct;
use App\Actions\Inventory\SaveProduct;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\ListProductsRequest;
use App\Http\Requests\Inventory\MoveProductRequest;
use App\Http\Requests\Inventory\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    // Cap of the full list (rules.md 1.8): the board, the pickers and today's stock value need every product.
    private const ALL_LIMIT = 300;

    public function index(ListProductsRequest $request): JsonResponse
    {
        $products = Product::query()->with('category', 'editor:id,name')
            ->filtered($request->validated())->restockFirst()->paginate(10);

        return ApiResponse::success(ProductResource::collection($products->getCollection()), meta: [
            'page' => $products->currentPage(),
            'per_page' => $products->perPage(),
            'total' => $products->total(),
        ]);
    }

    // How many products each filter of the list shows.
    public function counts(): JsonResponse
    {
        $counts = Product::query()->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'sale' THEN 1 ELSE 0 END), 0) AS sale")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'supply' THEN 1 ELSE 0 END), 0) AS supply")
            ->selectRaw('COALESCE(SUM(CASE WHEN active AND stock < min_stock THEN 1 ELSE 0 END), 0) AS low')
            ->first();

        return ApiResponse::success([
            'total' => (int) $counts->total,
            'sale' => (int) $counts->sale,
            'supply' => (int) $counts->supply,
            'low' => (int) $counts->low,
        ]);
    }

    public function all(): JsonResponse
    {
        $products = Product::query()->with('category', 'editor:id,name')->alphabetical()->limit(self::ALL_LIMIT)->get();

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
