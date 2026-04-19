<?php

use Modules\Tenant\Models\Tenant;

if (!function_exists('current_tenant')) {
    /**
     * Get the current tenant from the container
     *
     * @return Tenant|null
     */
    function current_tenant(): ?Tenant
    {
        return app()->has('tenant') ? app('tenant') : null;
    }
}

if (!function_exists('tenant_id')) {
    /**
     * Get the current tenant ID
     *
     * @return int|null
     */
    function tenant_id(): ?int
    {
        return current_tenant()?->id;
    }
}

if (!function_exists('is_tenant_active')) {
    /**
     * Check if current tenant is active
     *
     * @return bool
     */
    function is_tenant_active(): bool
    {
        $tenant = current_tenant();
        return $tenant && $tenant->is_active;
    }
}

if (!function_exists('is_tenant_subscribed')) {
    /**
     * Check if current tenant has active subscription
     *
     * @return bool
     */
    function is_tenant_subscribed(): bool
    {
        $tenant = current_tenant();
        return $tenant && $tenant->isSubscribed();
    }
}

if (!function_exists('get_tenant_plan')) {
    /**
     * Get current tenant plan
     *
     * @return string|null
     */
    function get_tenant_plan(): ?string
    {
        return current_tenant()?->plan;
    }
}
