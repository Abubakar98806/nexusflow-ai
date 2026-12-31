<?php

namespace App\Repositories\Contracts;

use App\Models\Workflow;
use App\Models\WorkflowRun;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Limited to the current workspace.
 */
interface WorkflowRunRepositoryInterface
{
    /**
     * Newest first, with the person who started each run.
     *
     * @return LengthAwarePaginator<int, WorkflowRun>
     */
    public function paginateFor(Workflow $workflow, int $perPage): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(Workflow $workflow, array $attributes): WorkflowRun;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WorkflowRun $run, array $attributes): void;

    /**
     * Runs started from the first moment up to, but not including, the second.
     *
     * @return object{total: int|string, duration: mixed, completed: int|string|null, failed: int|string|null}
     */
    public function totalsBetween(CarbonInterface $from, CarbonInterface $until): object;

    /**
     * Days without runs are missing.
     *
     * @return Collection<string, int|string> Day => number of runs.
     */
    public function dailyCountsSince(CarbonInterface $since): Collection;
}
