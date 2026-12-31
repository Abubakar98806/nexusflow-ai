<?php

namespace App\Services\Workflows;

use App\Enums\TriggerType;
use App\Models\Workflow;
use App\Repositories\Contracts\WorkflowRepositoryInterface;
use App\Support\WorkspaceContext;
use Illuminate\Http\Response;

use function Illuminate\Support\defer;

/**
 * Starts workflows without a person: when something happens in a workspace and
 * when another system calls a workflow's webhook address.
 *
 * Runs start once the response has been sent, so nobody waits for them. Changes
 * made by a workflow do not raise events, so workflows cannot start each other
 * in a circle.
 */
class AutomationService
{
    public function __construct(
        private WorkflowRepositoryInterface $workflows,
        private WorkflowEngine $engine,
        private WorkspaceContext $context,
    ) {}

    /**
     * Starts every active workflow of the current workspace that waits for this event.
     *
     * @param  array<string, mixed>  $payload
     */
    public function raise(TriggerType $event, array $payload): void
    {
        foreach ($this->workflows->activeWithTrigger($event) as $workflow) {
            $this->startLater($workflow, $payload);
        }
    }

    /**
     * Starts the workflow behind a webhook address. The caller has no account:
     * the token in the address is the permission.
     *
     * @param  array<string, mixed>  $payload
     */
    public function receive(string $token, array $payload): void
    {
        $workflow = $this->workflows->findByWebhookToken($token);

        abort_if(
            $workflow === null || ! $workflow->workspace->status->allowsAccess(),
            Response::HTTP_NOT_FOUND,
            'This webhook address does not exist.',
        );
        abort_unless($workflow->is_active, Response::HTTP_CONFLICT, 'This workflow is turned off.');

        $this->startLater($workflow, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function startLater(Workflow $workflow, array $payload): void
    {
        $workspace = $this->context->workspace() ?? $workflow->workspace;

        defer(fn () => $this->context->runAs($workspace, fn () => $this->engine->run($workflow, $payload)));
    }
}
