<?php

namespace App\Http\Requests;

use App\Enums\LeadIntent;
use App\Enums\LeadSentiment;
use App\Enums\LeadStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListLeadsRequest extends FormRequest
{
    public const SORTS = ['score', 'deal_value_cents', 'last_activity_at', 'created_at', 'name'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'open' => ['nullable', 'boolean'],
            'sentiment' => ['nullable', Rule::enum(LeadSentiment::class)],
            'intent' => ['nullable', Rule::enum(LeadIntent::class)],
            'assigned_agent_id' => ['nullable', 'integer'],
            'min_score' => ['nullable', 'integer', 'between:0,100'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
