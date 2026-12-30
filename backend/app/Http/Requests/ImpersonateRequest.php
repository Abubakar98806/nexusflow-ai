<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Either user_id, or workspace_slug with an optional role (admin by default).
 */
class ImpersonateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['required_without:workspace_slug', 'integer'],
            'workspace_slug' => ['required_without:user_id', 'string', 'max:80'],
            'role' => ['sometimes', Rule::enum(UserRole::class)->except([UserRole::SuperAdmin])],
        ];
    }
}
