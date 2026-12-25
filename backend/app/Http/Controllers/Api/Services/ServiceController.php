<?php

namespace App\Http\Controllers\Api\Services;

use App\Actions\Services\MoveService;
use App\Actions\Services\SaveService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Services\ListServicesRequest;
use App\Http\Requests\Services\MoveServiceRequest;
use App\Http\Requests\Services\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\ServiceWorkerResource;
use App\Http\Responses\ApiResponse;
use App\Models\Service;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    public function index(ListServicesRequest $request): JsonResponse
    {
        $services = Service::query()->with('category:id,slug', 'editor:id,name,avatar')
            ->filtered($request->validated())->alphabetical()->paginate(10);

        return ApiResponse::success(ServiceResource::collection($services->getCollection()), meta: [
            'page' => $services->currentPage(),
            'per_page' => $services->perPage(),
            'total' => $services->total(),
        ]);
    }

    public function counts(): JsonResponse
    {
        $counts = Service::query()->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN active THEN 1 ELSE 0 END), 0) AS visible')
            ->selectRaw('COALESCE(SUM(CASE WHEN featured THEN 1 ELSE 0 END), 0) AS featured')
            ->first();

        return ApiResponse::success([
            'total' => (int) $counts->total,
            'visible' => (int) $counts->visible,
            'hidden' => (int) $counts->total - (int) $counts->visible,
            'featured' => (int) $counts->featured,
        ]);
    }

    public function board(): JsonResponse
    {
        $services = Service::query()->with('category:id,slug', 'editor:id,name,avatar')->alphabetical()->get();

        return ApiResponse::success(ServiceResource::collection($services));
    }

    public function show(Service $service): JsonResponse
    {
        $service->load('category:id,slug', 'editor:id,name,avatar', 'workers.user:id,name,avatar,role,active', 'workers.workerType:id,code,name');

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
        $service = $save->handle($request->user(), $request->validated(), $request->file('image'), video: $request->file('video'));

        return ApiResponse::success(new ServiceResource($service), 'Servicio creado.', 201);
    }

    public function update(ServiceRequest $request, Service $service, SaveService $save): JsonResponse
    {
        $service = $save->handle($request->user(), $request->validated(), $request->file('image'), $service, $request->file('video'));

        return ApiResponse::success(new ServiceResource($service), 'Servicio actualizado.');
    }

    public function move(MoveServiceRequest $request, Service $service, MoveService $move): JsonResponse
    {
        $service = $move->handle($service, $request->user(), $request->validated());

        return ApiResponse::success(new ServiceResource($service), 'Categoría del servicio actualizada.');
    }
}
