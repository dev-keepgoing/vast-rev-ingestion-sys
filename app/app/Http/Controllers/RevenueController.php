<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportRevenueRequest;
use App\Services\RevenueImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RevenueController extends Controller
{
    public function __construct(
        private readonly RevenueImportService $importService,
    ) {}

    public function import(Request $request): JsonResponse
    {
        $body = $request->json()->all();

        if (! is_array($body) || ! array_is_list($body)) {
            return response()->json([
                'message' => 'The request body must be a JSON array of revenue records.',
            ], 422);
        }

        $result = $this->importService->import($body);

        return response()->json($result->toArray(), 200);
    }
}
