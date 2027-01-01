<?php

namespace App\Http\Controllers\Api\Categories;

use App\Actions\Categories\DeleteCategory;
use App\Actions\Categories\SaveCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\CategoryRequest;
use App\Http\Resources\CategoryCatalogResource;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Category;
use App\Support\Cache\QueryCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request, QueryCache $cache): JsonResponse
    {
        $categories = $cache->remember(QueryCache::CATEGORIES, 'public', fn () => CategoryCatalogResource::collection(
            Category::query()->publiclyVisible()->ordered()->get(),
        )->resolve());

        return ApiResponse::conditionalSuccess($request, $categories);
    }

    public function manage(): JsonResponse
    {
        return ApiResponse::success(CategoryResource::collection(Category::query()->with('editor:id,name,email')->ordered()->get()));
    }

    public function store(CategoryRequest $request, SaveCategory $save): JsonResponse
    {
        $category = $save->handle($request->user(), $request->safe()->only(['name', 'active']), null, $request->file('image'), false);

        return ApiResponse::success(new CategoryResource($category), 'Categoría creada.', 201);
    }

    public function update(CategoryRequest $request, Category $category, SaveCategory $save): JsonResponse
    {
        $category = $save->handle($request->user(), $request->safe()->only(['name', 'active']), $category, $request->file('image'), $request->boolean('remove_image'));

        return ApiResponse::success(new CategoryResource($category), 'Categoría actualizada.');
    }

    public function destroy(Category $category, DeleteCategory $delete): JsonResponse
    {
        $delete->handle($category);

        return ApiResponse::success(message: 'Categoría eliminada.');
    }
}
