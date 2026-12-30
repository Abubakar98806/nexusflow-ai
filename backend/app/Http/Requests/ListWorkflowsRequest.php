<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ListWorkflowsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
