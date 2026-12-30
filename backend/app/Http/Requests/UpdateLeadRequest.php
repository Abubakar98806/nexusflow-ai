<?php

namespace App\Http\Requests;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Score, sentiment and intent are not editable: they are recalculated when the
 * message or the deal value changes.
 */
class UpdateLeadRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Lead $lead */
        $lead = $this->route('lead');

        return [
            'status' => ['sometimes', Rule::enum(LeadStatus::class)],
            'assigned_agent_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('workspace_id', $lead->workspace_id)
                    ->whereIn('role', [UserRole::Admin->value, UserRole::Agent->value]),
            ],
            'deal_value' => ['sometimes', 'numeric', 'min:0', 'max:1000000000'],
            'message' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['assigned_agent_id.exists' => 'Choose an agent or admin of this workspace.'];
    }

    /**
     * Column values for the lead. Money is stored in cents.
     *
     * @return array<string, mixed>
     */
    public function attributesToSave(): array
    {
        $attributes = $this->safe()->except('deal_value');

        if ($this->has('deal_value')) {
            $attributes['deal_value_cents'] = (int) round($this->float('deal_value') * 100);
        }

        return $attributes;
    }
}
