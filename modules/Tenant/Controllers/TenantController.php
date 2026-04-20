<?php

namespace Modules\Tenant\Controllers;

use Modules\Core\Controllers\BaseController;
use Modules\Tenant\Requests\Tenant\{CreateTenantRequest, UpdateTenantRequest};
use Modules\Tenant\Resources\TenantResource;
use Modules\Tenant\Services\TenantService;
use Illuminate\Http\Request;

class TenantController extends BaseController
{
    public function __construct(
        private TenantService $tenantService
    ) {
        $this->resourceClass = TenantResource::class;
    }

    /**
     * List all tenants (Admin only)
     * GET /api/v1/admin/tenants
     */
    public function index(Request $request)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            return $this->sendForbidden('Only super admin can access this resource');
        }
        $filters = $request->only(['plan', 'is_active', 'search', 'date_from', 'date_to']);
        $tenants = $this->tenantService->getAllTenants($filters, $this->getPerPage($request));
        return $this->sendPaginated(
            paginator: $tenants,
            data: $this->formatCollection($tenants),
            message: 'Tenants retrieved successfully'
        );
    }

    /**
     * Create new tenant (Admin only)
     * POST /api/v1/admin/tenants
     */
    public function store(CreateTenantRequest $request)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            return $this->sendForbidden('Only super admin can create tenants');
        }
        try {
            $result = $this->tenantService->createTenant($request->validated());
            return $this->sendCreated(
                [
                    'tenant' => new TenantResource($result['tenant']),
                    'user' => [
                        'id' => $result['user']->id,
                        'name' => $result['user']->name,
                        'email' => $result['user']->email,
                        'temporary_password' => $result['temporary_password'],
                    ],
                    'dashboard_url' => $result['dashboard_url'],
                ],
                'Store created successfully! Owner has been notified.'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Tenant creation failed',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Delete tenant (Admin only)
     * DELETE /api/v1/admin/tenants/{id}
     */
    public function destroy(string $id)
    {
        if (!auth()->user()?->isSuperAdmin()) {
            return $this->sendForbidden('Only super admin can delete tenants');
        }

        try {
            $this->tenantService->deleteTenant($id);
            return $this->sendSuccess(message: 'Tenant deleted successfully');
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Deletion failed',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Get current tenant details
     * GET /api/v1/tenant
     */
    public function show(Request $request)
    {
        $tenant = $this->tenantService->getCurrentTenant();
        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }
        if ($request->boolean('include_stats')) {
            $tenant->loadCount(['stores', 'products', 'orders', 'users']);
        }

        return $this->sendResource(
            resource: new TenantResource($tenant),
            message: 'Tenant retrieved successfully'
        );
    }

    /**
     * Update current tenant
     * PUT /api/v1/tenant
     */
    public function update(UpdateTenantRequest $request)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        try {
            $updated = $this->tenantService->updateTenant($tenant->id, $request->validated());

            return $this->sendSuccess(
                data: new TenantResource($updated),
                message: 'Store updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Update failed',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Update tenant settings
     * PUT /api/v1/tenant/settings
     */
    public function updateSettings(Request $request)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $request->validate([
            'settings' => 'required|array',
            'settings.currency' => 'sometimes|string|size:3',
            'settings.timezone' => 'sometimes|string|timezone',
            'settings.tax_rate' => 'sometimes|numeric|min:0|max:100',
        ]);

        try {
            $updated = $this->tenantService->updateSettings($tenant->id, $request->settings);

            return $this->sendSuccess(
                data: new TenantResource($updated),
                message: 'Settings updated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Failed to update settings',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Get tenant settings
     * GET /api/v1/tenant/settings
     */
    public function getSettings()
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        return $this->sendSuccess(
            data: [
                'settings' => $tenant->settings,
                'available_currencies' => $this->getAvailableCurrencies(),
                'available_timezones' => $this->getAvailableTimezones(),
            ],
            message: 'Settings retrieved successfully'
        );
    }

    /**
     * Get tenant statistics
     * GET /api/v1/tenant/statistics
     */
    public function statistics()
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        try {
            $stats = $this->tenantService->getStatistics($tenant->id);

            return $this->sendSuccess(
                data: $stats,
                message: 'Statistics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Failed to retrieve statistics',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Get tenant plan details
     * GET /api/v1/tenant/plan
     */
    public function getPlanDetails()
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $allPlans = config('tenant.plans', []);
        $currentPlan = $allPlans[$tenant->plan] ?? [];

        return $this->sendSuccess(
            data: [
                'current_plan' => [
                    'name' => $tenant->plan,
                    'details' => $currentPlan,
                    'ends_at' => $tenant->subscription_ends_at,
                    'days_left' => $tenant->subscription_ends_at ? max(0, now()->diffInDays($tenant->subscription_ends_at, false)) : 0,
                ],
            ],
            message: 'Plan details retrieved successfully'
        );
    }

    // Helper methods
    private function getAvailableCurrencies(): array
    {
        return [
            'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'code' => 'USD'],
            'EUR' => ['name' => 'Euro', 'symbol' => '€', 'code' => 'EUR'],
            'EGP' => ['name' => 'Egyptian Pound', 'symbol' => 'E£', 'code' => 'EGP'],
        ];
    }

    private function getAvailableTimezones(): array
    {
        return [
            'UTC' => 'UTC',
            'Africa/Cairo' => 'Africa/Cairo',
            'Asia/Dubai' => 'Asia/Dubai',
        ];
    }
}
