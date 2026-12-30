<?php

namespace App\Services\Analytics;

use App\Enums\MessageRole;
use App\Enums\WorkspaceStatus;
use App\Models\AiMessage;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workspace;
use Carbon\CarbonInterface;

/**
 * Revenue and usage across every workspace. For super admins only.
 */
class PlatformMetrics
{
    /**
     * @return array<string, mixed>
     */
    public function collect(CarbonInterface $since): array
    {
        $tokens = AiMessage::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->where('role', MessageRole::Assistant)
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('workspace_id, sum(prompt_tokens + completion_tokens) as tokens')
            ->groupBy('workspace_id')
            ->pluck('tokens', 'workspace_id');

        $workspaces = Workspace::query()->withCount('users')->orderByDesc('mrr_cents')->orderBy('id')->get();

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
