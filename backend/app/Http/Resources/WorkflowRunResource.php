<?php

namespace App\Http\Resources;

use App\Models\WorkflowRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkflowRun
 */
class WorkflowRunResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'workflow_id' => $this->workflow_id,
            'status' => $this->status->value,
            // Null for runs that started by themselves.
            'started_by' => $this->whenLoaded('startedBy', fn (): ?string => $this->startedBy?->name),
            // An empty payload is still an object for the client.
            'trigger_payload' => (object) $this->trigger_payload_json,
            'execution_trace' => $this->execution_trace_json,
            'duration_ms' => $this->duration_ms,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
