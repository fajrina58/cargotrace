<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * Display role-scoped operational dashboard with live database metrics (Slide 10).
     */
    public function index(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return view('dashboard', compact('metrics'));
    }

    /**
     * Admin dedicated control dashboard.
     */
    public function admin(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return view('admin.dashboard', compact('metrics'));
    }

    /**
     * Operator dedicated logistics action dashboard.
     */
    public function operator(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return view('operator.dashboard', compact('metrics'));
    }

    /**
     * Customer dedicated personal portal dashboard.
     */
    public function customer(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return view('customer.dashboard', compact('metrics'));
    }
}
