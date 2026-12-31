<?php

namespace App\Services\Workflows;

use App\Enums\TriggerType;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use App\Repositories\Contracts\WorkflowRunRepositoryInterface;
use App\Services\Audit\AuditService;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The workflows of the current workspace.
 */
class WorkflowService
{
    private const PER_PAGE = 25;

    private const RUNS_PER_PAGE = 15;

    public function __construct(
        private WorkflowRepositoryInterface $workflows,
        private WorkflowRunRepositoryInterface $runs,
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
        $workflow = $this->workflows->create([
            ...$attributes,
            'created_by' => $author->getKey(),
            'webhook_token' => $attributes['trigger_type'] === TriggerType::Webhook->value ? Workflow::newWebhookToken() : null,
        ]);

        $this->record('workflow.created', $author, $workflow);

        return $this->workflows->loadLastRun($workflow);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Workflow $workflow, array $attributes, User $actor): Workflow
    {
        $trigger = $attributes['trigger_type'] ?? $workflow->trigger_type->value;
        $needsToken = $trigger === TriggerType::Webhook->value && $workflow->webhook_token === null;

        $this->workflows->update($workflow, [
            ...$attributes,
            ...($needsToken ? ['webhook_token' => Workflow::newWebhookToken()] : []),
        ]);

        $this->record('workflow.updated', $actor, $workflow, ['changed' => array_keys($attributes)]);

        return $this->workflows->loadLastRun($workflow);
    }

    /**
     * Gives the workflow a new webhook address. The old one stops working.
     */
    public function renewWebhook(Workflow $workflow, User $actor): Workflow
    {
        abort_unless($workflow->trigger_type === TriggerType::Webhook, Response::HTTP_CONFLICT, 'This workflow is not started by a webhook.');

        $this->workflows->update($workflow, ['webhook_token' => Workflow::newWebhookToken()]);

        $this->record('workflow.webhook_renewed', $actor, $workflow);

        return $this->workflows->loadLastRun($workflow);
    }

    /**
     * @param  array{per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, WorkflowRun>
     */
    public function runs(Workflow $workflow, array $filters): LengthAwarePaginator
    {
        return $this->runs->paginateFor($workflow, $filters['per_page'] ?? self::RUNS_PER_PAGE);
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

        return $run->setRelation('startedBy', $actor);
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
