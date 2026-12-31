<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\Workflow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * nodes and edges can be passed to React Flow as they are.
 *
 * @mixin Workflow
 */
class WorkflowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspace_id,
            'name' => $this->name,
            'description' => $this->description,
            'trigger_type' => $this->trigger_type->value,
            // Whoever knows the token can start the workflow, so only its editors see it.
            'webhook_token' => $this->when($request->user()->hasRole(UserRole::Admin, UserRole::SuperAdmin), $this->webhook_token),
            'is_active' => $this->is_active,
            'nodes' => $this->nodes_json,
            'edges' => $this->edges_json,
            'runs_count' => $this->runs_count,
            'last_run_at' => $this->last_run_at?->toIso8601String(),
            'last_run' => $this->whenLoaded('lastRun', fn () => $this->lastRun ? new WorkflowRunResource($this->lastRun) : null),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
