<?php

namespace Modules\Tenant\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class CreateTenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user() && auth()->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'tenant.name' => 'required|string|max:255|unique:tenants,name',
            'tenant.domain' => 'nullable|string|max:255|unique:tenants,domain',
            'tenant.plan' => 'sometimes|in:basic,pro,enterprise',
            'tenant.address' => 'nullable|string|max:500',
            'tenant.city' => 'nullable|string|max:100',
            'tenant.country' => 'nullable|string|max:100',
            'tenant.phone' => 'nullable|string|max:20',

            'owner.name' => 'required|string|max:255',
            'owner.email' => 'required|email'
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated();
        return [
            'store_name' => $data['tenant']['name'],
            'domain' => $data['tenant']['domain'] ?? null,
            'plan' => $data['tenant']['plan'] ?? 'basic',
            'address' => $data['tenant']['address'] ?? null,
            'city' => $data['tenant']['city'] ?? null,
            'country' => $data['tenant']['country'] ?? null,
            'phone' => $data['tenant']['phone'] ?? null,
            'owner_name' => $data['owner']['name'],
            'email' => $data['owner']['email'],
        ];
    }

    public function messages(): array
    {
        return [
            'tenant.name.required' => 'Store name is required',
            'tenant.name.unique' => 'This store name is already taken',
            'owner.name.required' => 'Owner name is required',
            'owner.email.required' => 'Owner email is required',
            'owner.email.unique' => 'This email is already registered',
        ];
    }
}
