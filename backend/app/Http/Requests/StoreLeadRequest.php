<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Score, sentiment and intent are not accepted: they are read from the message.
 */
class StoreLeadRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(WorkspaceContext $context): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('leads', 'email')->where('workspace_id', $context->id())],
            'company' => ['required', 'string', 'max:160'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'company_size' => ['nullable', 'integer', 'between:1,10000000'],
            'source' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/'],
            'deal_value' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'message' => ['nullable', 'string', 'max:5000'],
            'assigned_agent_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('workspace_id', $context->id())
                    ->whereIn('role', [UserRole::Admin->value, UserRole::Agent->value]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'A lead with this email address already exists.',
            'assigned_agent_id.exists' => 'Choose an agent or admin of this workspace.',
        ];
    }

    /**
     * Column values for the lead. Money is stored in cents.
     *
     * @return array<string, mixed>
     */
    public function attributesToSave(): array
    {
        return [
            ...$this->safe()->except(['deal_value', 'source']),
            'source' => $this->validated('source') ?? 'manual',
            'deal_value_cents' => (int) round($this->float('deal_value') * 100),
        ];
    }
}
