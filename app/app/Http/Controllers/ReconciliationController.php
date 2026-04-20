<?php

namespace App\Http\Controllers;

use App\Services\ReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReconciliationController extends Controller
{
    public function __construct(
        private readonly ReconciliationService $reconciliationService,
    ) {}

    public function reconcile(Request $request): JsonResponse
    {
        $result = $this->reconciliationService->reconcile(
            $request->query('location_id'),
            $request->query('date'),
        );

        return response()->json($result, 200);
    }
}
