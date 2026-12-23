<?php

namespace App\Http\Controllers\Api\Categories;

use App\Actions\Categories\SaveCategoryOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\CategoryOrderRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class CategoryOrderController extends Controller
{
    public function update(CategoryOrderRequest $request, SaveCategoryOrder $save): JsonResponse
    {
        $categories = $save->handle($request->validated('slugs'));

        return ApiResponse::success(CategoryResource::collection($categories), 'Orden guardado.');
    }
}
