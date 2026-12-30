<?php

namespace App\Repositories\Contracts;

use App\Models\Workflow;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Limited to the current workspace.
 */
interface WorkflowRepositoryInterface
{
    /**
     * Latest change first, with the last run.
     *
     * @return LengthAwarePaginator<int, Workflow>
     */
    public function paginate(int $perPage): LengthAwarePaginator;

    public function loadLastRun(Workflow $workflow): Workflow;

    /**
     * Returned with every column, including those filled in by the database.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Workflow;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Workflow $workflow, array $attributes): void;

    /**
     * Counts one more run, started now. The count is raised in the database, so
     * simultaneous runs are all counted, and updated_at stays as it is.
     */
    public function recordRun(Workflow $workflow): void;
}
