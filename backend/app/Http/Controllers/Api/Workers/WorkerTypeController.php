<?php

namespace App\Http\Controllers\Api\Workers;

use App\Actions\Workers\DeleteWorkerType;
use App\Actions\Workers\SaveWorkerType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workers\WorkerTypeRequest;
use App\Http\Resources\WorkerTypeResource;
use App\Http\Responses\ApiResponse;
use App\Models\WorkerType;
use Illuminate\Http\JsonResponse;

class WorkerTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $types = WorkerType::query()->withCount('workers')->orderBy('name')->get();

        return ApiResponse::success(WorkerTypeResource::collection($types));
    }

    public function store(WorkerTypeRequest $request, SaveWorkerType $saveType): JsonResponse
    {
        $type = $saveType->handle(null, $request->validated(), $request->user())->loadCount('workers');

        return ApiResponse::success(new WorkerTypeResource($type), "Creamos el tipo {$type->name}.", 201);
    }

    public function update(WorkerTypeRequest $request, WorkerType $workerType, SaveWorkerType $saveType): JsonResponse
    {
        $type = $saveType->handle($workerType, $request->validated(), $request->user())->loadCount('workers');

        return ApiResponse::success(new WorkerTypeResource($type), "Guardamos el tipo {$type->name}.");
    }

    public function destroy(WorkerType $workerType, DeleteWorkerType $deleteType): JsonResponse
    {
        $deleteType->handle($workerType);

        return ApiResponse::success(message: "Borramos el tipo {$workerType->name}.");
    }
}
