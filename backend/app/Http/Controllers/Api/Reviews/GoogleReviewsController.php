<?php

namespace App\Http\Controllers\Api\Reviews;

use App\Actions\Reviews\FetchGoogleReviews;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

class GoogleReviewsController extends Controller
{
    public function show(FetchGoogleReviews $fetch): JsonResponse
    {
        $response = ApiResponse::success($fetch->handle());
        // Google's policies also forbid keeping the reviews in the browser.
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
