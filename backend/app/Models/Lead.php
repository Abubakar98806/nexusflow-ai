<?php

namespace App\Models;

use App\Enums\LeadIntent;
use App\Enums\LeadSentiment;
use App\Enums\LeadStatus;
use App\Models\Concerns\BelongsToWorkspace;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * score, sentiment, intent and score_factors_json are written by the LeadScorer.
 */
#[Fillable([
    'workspace_id', 'assigned_agent_id', 'name', 'email', 'company', 'job_title', 'company_size', 'source',
    'status', 'score', 'sentiment', 'intent', 'score_factors_json', 'deal_value_cents', 'message', 'notes',
    'last_activity_at',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToWorkspace, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'company_size' => 'integer',
            'status' => LeadStatus::class,
            'score' => 'integer',
            'sentiment' => LeadSentiment::class,
            'intent' => LeadIntent::class,
            'score_factors_json' => 'array',
            'deal_value_cents' => 'integer',
            'last_activity_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_agent_id');
    }
}
