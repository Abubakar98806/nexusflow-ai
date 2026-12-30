<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Analytics\PlatformMetrics;
use App\Services\Analytics\WorkspaceMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    private const DEFAULT_DAYS = 30;

    public function __invoke(Request $request, WorkspaceMetrics $metrics, PlatformMetrics $platform): JsonResponse
    {
        $validated = $request->validate(['days' => ['nullable', 'integer', 'between:1,90']]);
        $days = (int) ($validated['days'] ?? self::DEFAULT_DAYS);

        // Whole UTC days, today included.
        $since = now()->startOfDay()->subDays($days - 1);

        return response()->json([
            'period' => ['days' => $days, 'from' => $since->toDateString(), 'to' => now()->toDateString()],
            ...$metrics->collect($since),
            'platform' => $request->user()->isSuperAdmin() ? $platform->collect($since) : null,
        ]);
    }
}
