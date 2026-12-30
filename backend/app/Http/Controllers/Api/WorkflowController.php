<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExecuteWorkflowRequest;
use App\Http\Requests\SaveWorkflowRequest;
use App\Http\Resources\WorkflowResource;
use App\Http\Resources\WorkflowRunResource;
use App\Models\AuditLog;
use App\Models\Workflow;
use App\Services\Workflows\WorkflowEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WorkflowController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['per_page' => ['nullable', 'integer', 'between:1,100']]);

        return WorkflowResource::collection(
            Workflow::query()
                ->with('lastRun')
                ->latest('updated_at')
                ->orderByDesc('id')
                ->paginate($filters['per_page'] ?? 25)
                ->withQueryString(),
        );
    }

    public function store(SaveWorkflowRequest $request): JsonResponse
    {
        $workflow = Workflow::query()->create([
            ...$request->attributesToSave(),
            'created_by' => $request->user()->getKey(),
        ])->refresh();

        $this->audit('workflow.created', $request, $workflow);

        return WorkflowResource::make($workflow->load('lastRun'))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SaveWorkflowRequest $request, Workflow $workflow): WorkflowResource
    {
        $workflow->update($request->attributesToSave());

        $this->audit('workflow.updated', $request, $workflow, ['changed' => array_keys($request->attributesToSave())]);

        return WorkflowResource::make($workflow->load('lastRun'));
    }

    /**
     * Runs the graph now. A run with a failed step is still a 200: the outcome is
     * in the run's status and trace.
     */
    public function execute(ExecuteWorkflowRequest $request, Workflow $workflow, WorkflowEngine $engine): JsonResponse
    {
        abort_unless($workflow->is_active, Response::HTTP_CONFLICT, 'This workflow is turned off. Activate it to run it.');

        $run = $engine->run($workflow, $request->payload(), $request->user());

        $this->audit('workflow.executed', $request, $workflow, ['run_id' => $run->getKey(), 'status' => $run->status->value]);

        return WorkflowRunResource::make($run)->response()->setStatusCode(Response::HTTP_OK);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function audit(string $event, Request $request, Workflow $workflow, array $metadata = []): void
    {
        AuditLog::record(
            $event,
            $request->user(),
            $request,
            ['workflow_id' => $workflow->getKey(), ...$metadata],
            workspaceId: $workflow->workspace_id,
        );
    }
}
