<?php

namespace App\Services\Workflows;

use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use App\Services\Audit\AuditService;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The workflows of the current workspace.
 */
class WorkflowService
{
    private const PER_PAGE = 25;

    public function __construct(
        private WorkflowRepositoryInterface $workflows,
        private WorkflowEngine $engine,
        private AuditService $audit,
    ) {}

    /**
     * @param  array{per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Workflow>
     */
    public function list(array $filters): LengthAwarePaginator
    {
        return $this->workflows->paginate($filters['per_page'] ?? self::PER_PAGE);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $author): Workflow
    {
        $workflow = $this->workflows->create([...$attributes, 'created_by' => $author->getKey()]);

        $this->record('workflow.created', $author, $workflow);

        return $this->workflows->loadLastRun($workflow);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Workflow $workflow, array $attributes, User $actor): Workflow
    {
        $this->workflows->update($workflow, $attributes);

        $this->record('workflow.updated', $actor, $workflow, ['changed' => array_keys($attributes)]);

        return $this->workflows->loadLastRun($workflow);
    }

    /**
     * Runs the graph now. The outcome is in the run's status and trace.
     *
     * @param  array<string, mixed>  $payload
     */
    public function execute(Workflow $workflow, array $payload, User $actor): WorkflowRun
    {
        abort_unless($workflow->is_active, Response::HTTP_CONFLICT, 'This workflow is turned off. Activate it to run it.');

        $run = $this->engine->run($workflow, $payload, $actor);

        $this->record('workflow.executed', $actor, $workflow, ['run_id' => $run->getKey(), 'status' => $run->status->value]);

        return $run;
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function record(string $event, User $actor, Workflow $workflow, array $metadata = []): void
    {
        $this->audit->record(
            $event,
            $actor,
            ['workflow_id' => $workflow->getKey(), ...$metadata],
            workspaceId: $workflow->workspace_id,
        );
    }
}
