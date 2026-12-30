<?php

namespace App\Http\Resources;

use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lead
 */
class LeadResource extends JsonResource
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
            'email' => $this->email,
            'company' => $this->company,
            'job_title' => $this->job_title,
            'company_size' => $this->company_size,
            'source' => $this->source,
            'status' => $this->status->value,
            'score' => $this->score,
            'sentiment' => $this->sentiment->value,
            'intent' => $this->intent->value,
            'score_factors' => $this->score_factors_json,
            'deal_value' => $this->deal_value_cents / 100,
            'message' => $this->message,
            'notes' => $this->notes,
            'assigned_agent' => $this->assignedAgent?->only(['id', 'name', 'email']),
            'last_activity_at' => $this->last_activity_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
