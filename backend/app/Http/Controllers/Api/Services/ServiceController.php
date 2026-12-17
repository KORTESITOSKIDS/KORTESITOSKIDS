<?php

namespace App\Http\Controllers\Api\Services;

use App\Actions\Services\SaveService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Services\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\ServiceWorkerResource;
use App\Http\Responses\ApiResponse;
use App\Models\Service;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['page' => ['sometimes', 'required', 'integer', 'between:1,2147483647']]);
        $services = Service::query()->orderByRaw('LOWER(name)')->orderBy('id')->paginate(10);

        return ApiResponse::success(ServiceResource::collection($services->getCollection()), meta: [
            'page' => $services->currentPage(),
            'per_page' => $services->perPage(),
            'total' => $services->total(),
        ]);
    }

    public function show(Service $service): JsonResponse
    {
        $service->load('workers.user:id,name,avatar,role,active', 'workers.workerType:id,code,name');

        return ApiResponse::success(new ServiceResource($service));
    }

    public function workers(): JsonResponse
    {
        $workers = Worker::query()->assignable()
            ->with('user:id,name,avatar,role,active', 'workerType:id,code,name')
            ->orderByRaw('LOWER(users.name)')->orderBy('workers.id')
            ->get(['workers.*']);

        return ApiResponse::success(ServiceWorkerResource::collection($workers));
    }

    public function store(ServiceRequest $request, SaveService $save): JsonResponse
    {
        $service = $save->handle($request->user(), $request->validated(), $request->file('image'));

        return ApiResponse::success(new ServiceResource($service), 'Servicio creado.', 201);
    }

    public function update(ServiceRequest $request, Service $service, SaveService $save): JsonResponse
    {
        $service = $save->handle($request->user(), $request->validated(), $request->file('image'), $service);

        return ApiResponse::success(new ServiceResource($service), 'Servicio actualizado.');
    }
}
