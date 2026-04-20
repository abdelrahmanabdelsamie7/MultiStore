<?php

namespace Modules\Tenant\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class AddUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = current_tenant();
        return $tenant && $this->user()->can('manageUsers', $tenant);
    }

    public function rules(): array
    {
        return [
            'user_id' => 'required|exists:users,id',
            'role' => 'sometimes|in:owner,admin,cashier,viewer',
        ];
    }
}
