<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnalyticsOverviewRequest extends FormRequest
{
    private const DEFAULT_DAYS = 30;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'days' => ['nullable', 'integer', 'between:1,90'],
        ];
    }

    public function days(): int
    {
        return (int) ($this->validated('days') ?? self::DEFAULT_DAYS);
    }
}
