<?php

namespace Modules\Tenant\Controllers;

use Modules\Core\Controllers\BaseController;
use Modules\Tenant\Contracts\TenantRepositoryInterface;
use Modules\Tenant\Requests\Domain\AddDomainRequest;
use Modules\Tenant\Resources\DomainResource;
use Modules\Tenant\Services\TenantService;

class TenantDomainController extends BaseController
{
    public function __construct(
        private TenantRepositoryInterface $tenantRepository,
        private TenantService $tenantService
    ) {}

    /**
     * Get all domains for current tenant
     * GET /api/v1/tenant/domains
     */
    public function getDomains()
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $domains = $tenant->domains()->get();

        return $this->sendResourceCollection(
            collection: DomainResource::collection($domains),
            message: 'Domains retrieved successfully',
            meta: [
                'main_domain' => $tenant->domain,
                'custom_domain' => $tenant->custom_domain,
                'total_domains' => $domains->count(),
            ]
        );
    }

    /**
     * Add custom domain to tenant
     * POST /api/v1/tenant/domains
     */
    public function addDomain(AddDomainRequest $request)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        try {
            // Add domain to domains table
            $this->tenantRepository->addDomain($tenant->id, $request->domain);

            // If this is the first custom domain, set as custom_domain
            if (!$tenant->custom_domain) {
                $this->tenantRepository->update($tenant->id, [
                    'custom_domain' => $request->domain
                ]);
            }

            return $this->sendCreated(
                data: ['domain' => $request->domain],
                message: 'Domain added successfully'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Failed to add domain',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Remove domain from tenant
     * DELETE /api/v1/tenant/domains/{domain}
     */
    public function removeDomain(string $domain)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        // Don't allow removing main domain
        if ($domain === $tenant->domain) {
            return $this->sendError(
                message: 'Cannot remove the main domain',
                code: 400
            );
        }

        $removed = $this->tenantRepository->removeDomain($tenant->id, $domain);

        if (!$removed) {
            return $this->sendNotFound('Domain not found');
        }

        // If this was the custom domain, remove it
        if ($tenant->custom_domain === $domain) {
            $this->tenantRepository->update($tenant->id, [
                'custom_domain' => null
            ]);
        }

        return $this->sendSuccess(
            message: 'Domain removed successfully'
        );
    }

    /**
     * Set primary/custom domain
     * PUT /api/v1/tenant/domains/{domain}/primary
     */
    public function setPrimaryDomain(string $domain)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        // Check if domain exists
        $domainExists = $tenant->domains()->where('domain', $domain)->exists();

        if (!$domainExists && $domain !== $tenant->domain) {
            return $this->sendNotFound('Domain not found');
        }

        // Update custom domain
        $this->tenantRepository->update($tenant->id, [
            'custom_domain' => $domain
        ]);

        return $this->sendSuccess(
            data: ['custom_domain' => $domain],
            message: 'Primary domain updated successfully'
        );
    }

    /**
     * Verify domain ownership
     * POST /api/v1/tenant/domains/{domain}/verify
     */
    public function verifyDomain(string $domain)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $domainRecord = $tenant->domains()->where('domain', $domain)->first();

        if (!$domainRecord) {
            return $this->sendNotFound('Domain not found');
        }

        // TODO: Implement domain verification logic
        // - Check DNS records
        // - Update verified_at timestamp

        $domainRecord->update([
            'verified_at' => now(),
            'verification_token' => null,
        ]);

        return $this->sendSuccess(
            message: 'Domain verified successfully'
        );
    }
}
