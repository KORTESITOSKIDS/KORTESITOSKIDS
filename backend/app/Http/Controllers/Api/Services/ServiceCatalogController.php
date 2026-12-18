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
        $services = Service::query()->where('active', true)->orderByRaw('LOWER(name)')->orderBy('id')->get();

        return ApiResponse::success(ServiceCatalogResource::collection($services));
    }
}
