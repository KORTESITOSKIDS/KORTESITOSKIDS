<?php

namespace App\Http\Controllers\Api\Countries;

use App\Http\Controllers\Controller;
use App\Http\Resources\CountryResource;
use App\Http\Responses\ApiResponse;
use App\Models\Country;
use Illuminate\Http\JsonResponse;

class CountryController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success(CountryResource::collection(Country::query()->active()->orderBy('name')->get()));
    }
}
