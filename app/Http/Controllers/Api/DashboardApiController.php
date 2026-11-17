<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardApiController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * Get operational logistics dashboard metrics from real database queries (Slide 10).
     */
    public function metrics(Request $request): JsonResponse
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return response()->json([
            'success' => true,
            'data' => $metrics,
        ], 200);
    }
}
