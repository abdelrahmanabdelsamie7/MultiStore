<?php

namespace Modules\Tenant\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = current_tenant();
        return $tenant && $this->user()->can('update', $tenant);
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'logo' => 'nullable|image|max:2048',
            'settings' => 'nullable|array',
            'settings.currency' => 'nullable|string|size:3',
            'settings.timezone' => 'nullable|string|timezone',
            'settings.tax_rate' => 'nullable|numeric|min:0|max:100',
        ];
    }
}
