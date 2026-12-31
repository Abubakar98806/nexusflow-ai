<?php

namespace App\Repositories\Eloquent;

use App\Enums\RunStatus;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Repositories\Contracts\WorkflowRunRepositoryInterface;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class WorkflowRunRepository implements WorkflowRunRepositoryInterface
{
    public function paginateFor(Workflow $workflow, int $perPage): LengthAwarePaginator
    {
        return $workflow->runs()
            ->with('startedBy:id,name')
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(Workflow $workflow, array $attributes): WorkflowRun
    {
        return $workflow->runs()->create(['workspace_id' => $workflow->workspace_id, ...$attributes]);
    }

    public function update(WorkflowRun $run, array $attributes): void
    {
        $run->fill($attributes)->save();
    }

    public function totalsBetween(CarbonInterface $from, CarbonInterface $until): object
    {
        return WorkflowRun::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $until)
            ->toBase()
            ->selectRaw('count(*) as total, avg(duration_ms) as duration')
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as completed', [RunStatus::Completed->value])
            ->selectRaw('sum(case when status = ? then 1 else 0 end) as failed', [RunStatus::Failed->value])
            ->first();
    }

    public function dailyCountsSince(CarbonInterface $since): Collection
    {
        return WorkflowRun::query()
            ->where('created_at', '>=', $since)
            ->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupByRaw('date(created_at)')
            ->pluck('total', 'day');
    }
}
