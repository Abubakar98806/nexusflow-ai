<?php

namespace App\Services\Analytics;

use App\Models\User;

/**
 * The figures behind the overview and analytics pages.
 */
class AnalyticsService
{
    public function __construct(
        private WorkspaceMetrics $workspaceMetrics,
        private PlatformMetrics $platformMetrics,
    ) {}

    /**
     * Covers whole UTC days, today included. Only super admins get the figures
     * of the platform.
     *
     * @return array<string, mixed>
     */
    public function overview(int $days, User $viewer): array
    {
        $since = now()->startOfDay()->subDays($days - 1);

        return [
            'period' => ['days' => $days, 'from' => $since->toDateString(), 'to' => now()->toDateString()],
            ...$this->workspaceMetrics->collect($since, $days),
            'platform' => $viewer->isSuperAdmin() ? $this->platformMetrics->collect($since) : null,
        ];
    }
}
