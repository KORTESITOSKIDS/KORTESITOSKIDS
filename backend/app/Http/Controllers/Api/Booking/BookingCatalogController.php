<?php

namespace App\Http\Controllers\Api\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\BookingWorkersRequest;
use App\Http\Resources\BookingWorkerResource;
use App\Http\Resources\ServiceCatalogResource;
use App\Http\Responses\ApiResponse;
use App\Models\Service;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;

class BookingCatalogController extends Controller
{
    // The active services at least one active worker with shifts does; without a visible category, category_slug is null.
    public function services(): JsonResponse
    {
        $services = Service::query()
            ->leftJoin('categories', fn (JoinClause $join) => $join
                ->on('categories.id', '=', 'services.category_id')
                ->where('categories.active', true))
            ->where('services.active', true)
            ->whereHas('workers', fn (Builder $workers) => $workers->assignable()->whereHas('shifts'))
            ->select('services.*', 'categories.slug as category_slug')
            ->orderByRaw('LOWER(services.name)')->orderBy('services.id')->get();

        return ApiResponse::success(ServiceCatalogResource::collection($services));
    }

    // Without shifts a worker has no day to offer, so they wait until an admin sets their week.
    public function workers(BookingWorkersRequest $request): JsonResponse
    {
        $workers = Worker::query()->assignable()
            ->select('workers.*')
            ->whereHas('shifts')
            ->whereHas('services', fn (Builder $services) => $services->whereKey($request->service()->id))
            ->with(['user', 'workerType'])
            ->orderBy('users.name')->orderBy('workers.id')->get();

        return ApiResponse::success(BookingWorkerResource::collection($workers));
    }
}
