<?php

namespace App\Repositories\Contracts;

use App\Models\Workflow;
use App\Models\WorkflowRun;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Limited to the current workspace.
 */
interface WorkflowRunRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Workflow $workflow, array $attributes): WorkflowRun;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WorkflowRun $run, array $attributes): void;

    /**
     * @return object{total: int|string, duration: mixed, completed: int|string|null, failed: int|string|null}
     */
    public function totalsSince(CarbonInterface $since): object;

    /**
     * Days without runs are missing.
     *
     * @return Collection<string, int|string> Day => number of runs.
     */
    public function dailyCountsSince(CarbonInterface $since): Collection;
}
