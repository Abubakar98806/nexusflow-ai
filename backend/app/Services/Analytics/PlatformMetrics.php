<?php

namespace App\Services\Analytics;

use App\Enums\WorkspaceStatus;
use App\Models\Workspace;
use App\Repositories\Contracts\AiMessageRepositoryInterface;
use App\Repositories\Contracts\WorkspaceRepositoryInterface;
use Carbon\CarbonInterface;

/**
 * Revenue and usage across every workspace. For super admins only.
 */
class PlatformMetrics
{
    public function __construct(
        private WorkspaceRepositoryInterface $workspaces,
        private AiMessageRepositoryInterface $messages,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function collect(CarbonInterface $since): array
    {
        $tokens = $this->messages->tokensPerWorkspaceSince($since);
        $workspaces = $this->workspaces->allWithUserCount();

        // Trials and suspended workspaces do not pay, so they do not count towards MRR.
        $paying = $workspaces->where('status', WorkspaceStatus::Active);
        $mrr = $paying->sum('mrr_cents') / 100;

        return [
            'mrr' => $mrr,
            'arr' => $mrr * 12,
            'currency' => 'USD',
            'workspaces_total' => $workspaces->count(),
            'workspaces_paying' => $paying->count(),
            'mrr_by_plan' => (object) $paying
                ->groupBy(fn (Workspace $workspace): string => $workspace->plan->value)
                ->map(fn ($group) => $group->sum('mrr_cents') / 100)
                ->all(),
            'workspaces' => $workspaces->map(fn (Workspace $workspace): array => [
                'id' => $workspace->id,
                'name' => $workspace->name,
                'slug' => $workspace->slug,
                'plan' => $workspace->plan->value,
                'status' => $workspace->status->value,
                'mrr' => $workspace->status === WorkspaceStatus::Active ? $workspace->mrr_cents / 100 : 0,
                'users' => $workspace->users_count,
                'token_usage' => (int) ($tokens[$workspace->id] ?? 0),
            ])->all(),
        ];
    }
}
