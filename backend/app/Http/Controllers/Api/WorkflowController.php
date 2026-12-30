<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExecuteWorkflowRequest;
use App\Http\Requests\ListWorkflowsRequest;
use App\Http\Requests\StoreWorkflowRequest;
use App\Http\Requests\UpdateWorkflowRequest;
use App\Http\Resources\WorkflowResource;
use App\Http\Resources\WorkflowRunResource;
use App\Models\Workflow;
use App\Services\Workflows\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class WorkflowController extends Controller
{
    public function __construct(private WorkflowService $workflows) {}

    public function index(ListWorkflowsRequest $request): AnonymousResourceCollection
    {
        return WorkflowResource::collection($this->workflows->list($request->validated())->withQueryString());
    }

    public function store(StoreWorkflowRequest $request): JsonResponse
    {
        return WorkflowResource::make($this->workflows->create($request->attributesToSave(), $request->user()))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateWorkflowRequest $request, Workflow $workflow): WorkflowResource
    {
        return WorkflowResource::make($this->workflows->update($workflow, $request->attributesToSave(), $request->user()));
    }

    /**
     * Runs the graph now. A run with a failed step is still a 200: the outcome is
     * in the run's status and trace.
     */
    public function execute(ExecuteWorkflowRequest $request, Workflow $workflow): JsonResponse
    {
        $run = $this->workflows->execute($workflow, $request->payload(), $request->user());

        return WorkflowRunResource::make($run)->response()->setStatusCode(Response::HTTP_OK);
    }
}
