<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Actions\Inventory\BuildMonthlyReport;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryReportController extends Controller
{
    public function show(Request $request, BuildMonthlyReport $report): JsonResponse
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']], [
            'month.required' => 'Elige el mes del reporte.',
            'month.date_format' => 'Elige un mes válido.',
        ]);

        return ApiResponse::success($report->handle($data['month']));
    }
}
