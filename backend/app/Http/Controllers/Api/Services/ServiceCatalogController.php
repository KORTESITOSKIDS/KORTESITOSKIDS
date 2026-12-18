<?php

namespace App\Http\Controllers\Api\Services;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceCatalogResource;
use App\Http\Responses\ApiResponse;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceCatalogController extends Controller
{
    public function index(): JsonResponse
    {
        $services = Service::query()
            ->join('categories', 'categories.id', '=', 'services.category_id')
            ->where('services.active', true)
            ->where('categories.active', true)
            ->select('services.*', 'categories.slug as category_slug')
            ->orderByRaw('LOWER(services.name)')->orderBy('services.id')->get();

        return ApiResponse::success(ServiceCatalogResource::collection($services));
    }
}
