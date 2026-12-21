<?php

namespace App\Http\Controllers\Api\Workers;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkerTypeResource;
use App\Http\Responses\ApiResponse;
use App\Models\WorkerType;
use Illuminate\Http\JsonResponse;

class WorkerTypeController extends Controller
{
    // Only the types that can still be chosen for new people.
    public function index(): JsonResponse
    {
        $types = WorkerType::query()->where('active', true)->orderBy('name')->get();

        return ApiResponse::success(WorkerTypeResource::collection($types));
    }
}
