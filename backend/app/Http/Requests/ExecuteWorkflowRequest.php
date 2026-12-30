<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class ExecuteWorkflowRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payload' => [
                'sometimes',
                'array',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $limit = (int) config('nexusflow.workflows.max_payload_characters');

                    if (strlen((string) json_encode($value)) > $limit) {
                        $fail("The payload must not be larger than {$limit} characters.");
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->input('payload', []);
    }
}
