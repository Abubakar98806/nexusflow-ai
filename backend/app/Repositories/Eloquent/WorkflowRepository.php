<?php

namespace App\Repositories\Eloquent;

use App\Models\Workflow;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class WorkflowRepository implements WorkflowRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return Workflow::query()
            ->with('lastRun')
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function loadLastRun(Workflow $workflow): Workflow
    {
        return $workflow->load('lastRun');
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
