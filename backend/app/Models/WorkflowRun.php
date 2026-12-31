<?php

namespace App\Models;

use App\Enums\RunStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workspace_id', 'workflow_id', 'triggered_by', 'status',
    'trigger_payload_json', 'execution_trace_json', 'duration_ms',
])]
class WorkflowRun extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'trigger_payload_json' => 'array',
            'execution_trace_json' => 'array',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * The person who started the run; nobody when it started by itself.
     *
     * @return BelongsTo<User, $this>
     */
    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    /**
     * @return BelongsTo<Workflow, $this>
     */
    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }
}
