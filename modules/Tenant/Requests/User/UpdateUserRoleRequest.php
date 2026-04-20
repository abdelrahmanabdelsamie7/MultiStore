<?php

namespace Modules\Tenant\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = current_tenant();
        return $tenant && $this->user()->can('manageUsers', $tenant);
    }

    public function rules(): array
    {
        return [
            'role' => 'required|in:admin,cashier,viewer', // owner cannot be changed
        ];
    }
}
