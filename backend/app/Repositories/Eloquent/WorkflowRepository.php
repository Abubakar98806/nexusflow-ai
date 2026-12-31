<?php

namespace App\Repositories\Eloquent;

use App\Enums\TriggerType;
use App\Models\Scopes\WorkspaceScope;
use App\Models\Workflow;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class WorkflowRepository implements WorkflowRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return Workflow::query()
            ->with('lastRun.startedBy:id,name')
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function loadLastRun(Workflow $workflow): Workflow
    {
        return $workflow->load('lastRun.startedBy:id,name');
    }

    public function activeWithTrigger(TriggerType $trigger): Collection
    {
        return Workflow::query()
            ->where('trigger_type', $trigger)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
    }

    public function findByWebhookToken(string $token): ?Workflow
    {
        return Workflow::query()
            ->withoutGlobalScope(WorkspaceScope::class)
            ->where('webhook_token', $token)
            ->where('trigger_type', TriggerType::Webhook)
            ->with('workspace')
            ->first();
    }

    public function create(array $attributes): Workflow
    {
        return Workflow::query()->create($attributes)->refresh();
    }

    public function update(Workflow $workflow, array $attributes): void
    {
        $workflow->fill($attributes)->save();
    }

    public function recordRun(Workflow $workflow): void
    {
        $workflow->newQuery()->whereKey($workflow->getKey())->toBase()->update([
            'runs_count' => $workflow->getConnection()->raw('runs_count + 1'),
            'last_run_at' => now(),
        ]);
    }
}
