<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $result = $this->dashboardService->dashboard(
            $request->query('location_id'),
            $request->query('date_from'),
            $request->query('date_to'),
        );

        return response()->json($result, 200);
    }
}
