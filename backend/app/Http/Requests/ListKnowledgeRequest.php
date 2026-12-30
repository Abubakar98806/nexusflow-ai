<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListKnowledgeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
