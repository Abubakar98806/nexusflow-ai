<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Keep-alive target for uptime monitors. Touches no database, cache or session.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()
            ->json(['status' => 'ok', 'service' => config('app.name'), 'time' => now()->toIso8601String()])
            ->header('Cache-Control', 'no-store');
    }
}
