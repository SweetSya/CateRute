<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Domain\DashboardService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $date = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())
            : now();

        return $this->apiResponse->success(
            $this->dashboardService->getOverview($date),
        );
    }
}
