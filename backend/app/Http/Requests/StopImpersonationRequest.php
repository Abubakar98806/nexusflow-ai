<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Without an impersonation_id every impersonation of this admin ends.
 */
class StopImpersonationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'impersonation_id' => ['nullable', 'integer'],
        ];
    }
}
