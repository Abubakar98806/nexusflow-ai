<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnalyticsOverviewRequest;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function __construct(private AnalyticsService $analytics) {}

    public function __invoke(AnalyticsOverviewRequest $request): JsonResponse
    {
        return response()->json($this->analytics->overview($request->days(), $request->user()));
    }
}
