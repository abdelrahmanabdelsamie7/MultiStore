<?php

namespace Modules\Tenant\Requests\Domain;

use Illuminate\Foundation\Http\FormRequest;

class AddDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tenant = current_tenant();
        return $tenant && $this->user()->can('update', $tenant);
    }

    public function rules(): array
    {
        return [
            'domain' => 'required|string|regex:/^([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/|unique:domains,domain',
        ];
    }

    public function messages(): array
    {
        return [
            'domain.regex' => 'Please enter a valid domain name (e.g., example.com)',
            'domain.unique' => 'This domain is already in use',
        ];
    }
}
