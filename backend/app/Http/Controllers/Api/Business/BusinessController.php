<?php

namespace App\Http\Controllers\Api\Business;

use App\Http\Controllers\Controller;
use App\Http\Resources\BusinessResource;
use App\Http\Responses\ApiResponse;
use App\Models\Business;
use Illuminate\Http\JsonResponse;

class BusinessController extends Controller
{
    public function show(): JsonResponse
    {
        $business = Business::current();
        abort_unless($business->is_visible, 404);

        return ApiResponse::success(new BusinessResource($business->loadSchedule(upcomingOnly: true)));
    }
}
