<?php

namespace App\Http\Controllers\Api\Services;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceCatalogResource;
use App\Http\Responses\ApiResponse;
use App\Models\Service;
use App\Support\Cache\QueryCache;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceCatalogController extends Controller
{
    public function index(Request $request, QueryCache $cache): JsonResponse
    {
        $services = $cache->remember(QueryCache::SERVICES, 'public', function () {
            // Services without a visible category are listed only under «Todos».
            $services = Service::query()
                ->leftJoin('categories', fn (JoinClause $join) => $join
                    ->on('categories.id', '=', 'services.category_id')
                    ->where('categories.active', true))
                ->where('services.active', true)
                ->select('services.*', 'categories.slug as category_slug')
                ->orderByRaw('LOWER(services.name)')->orderBy('services.id')->get();

            return ServiceCatalogResource::collection($services)->resolve();
        });

        return ApiResponse::conditionalSuccess($request, $services);
    }
}
