<?php

namespace App\Http\Controllers;

use App\Services\ClientDashboardService;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardService $dashboardService,
        ClientDashboardService $clientDashboardService
    ): View {
        if ($request->user()->isAdmin()) {
            return view('dashboard', $dashboardService->data());
        }

        return view('dashboard-client', $clientDashboardService->data($request->user()));
    }
}
