<?php

namespace App\Models;

use App\Enums\TriggerType;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\WorkflowFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A node graph in React Flow's format (nodes_json, edges_json).
 */
#[Fillable([
    'workspace_id', 'created_by', 'name', 'description', 'trigger_type', 'webhook_token', 'is_active',
    'nodes_json', 'edges_json', 'runs_count', 'last_run_at',
])]
class Workflow extends Model
{
    /** @use HasFactory<WorkflowFactory> */
    use BelongsToWorkspace, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger_type' => TriggerType::class,
            'is_active' => 'boolean',
            'nodes_json' => 'array',
            'edges_json' => 'array',
            'runs_count' => 'integer',
            'last_run_at' => 'datetime',
        ];
    }

    /**
     * The secret part of a webhook address.
     */
    public static function newWebhookToken(): string
    {
        return Str::random(40);
    }

    /**
     * @return HasMany<WorkflowRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(WorkflowRun::class);
    }

    /**
     * @return HasOne<WorkflowRun, $this>
     */
    public function lastRun(): HasOne
    {
        return $this->hasOne(WorkflowRun::class)->ofMany(['created_at' => 'max', 'id' => 'max']);
    }
}
