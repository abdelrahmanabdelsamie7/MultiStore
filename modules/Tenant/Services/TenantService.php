<?php

namespace Modules\Tenant\Services;

use Modules\Tenant\Contracts\TenantRepositoryInterface;
use Modules\Tenant\Models\Tenant;
use Modules\User\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class TenantService
{
    public function __construct(
        private TenantRepositoryInterface $tenantRepository
    ) {}

    /**
     * Get all tenants (admin only)
     */
    public function getAllTenants(array $filters = [], int $perPage = 15)
    {
        return Cache::remember('tenants.list.' . md5(json_encode($filters)), 300, function () use ($filters, $perPage) {
            return $this->tenantRepository->all($filters, $perPage);
        });
    }

    /**
     * Create a new tenant with owner (Unified method)
     */
    public function createTenant(array $data, bool $sendWelcomeEmail = true): array
    {
        return DB::transaction(function () use ($data, $sendWelcomeEmail) {
            // 1. Find existing user or create new
            $user = User::where('email', $data['email'])->first();
            $isNewUser = false;

            if (!$user) {
                // Create new user (owner)
                $temporaryPassword = Str::random(12);
                $user = User::create([
                    'name' => $data['owner_name'],
                    'email' => $data['email'],
                    'password' => Hash::make($temporaryPassword),
                    'email_verified_at' => now(),
                ]);
                $isNewUser = true;
            } else {
                $temporaryPassword = null; // Existing user won't get new password
            }

            // 2. Generate unique domain
            $domain = $data['domain'] ?? $this->generateUniqueDomain($data['store_name']);

            // 3. Create tenant
            $tenant = Tenant::create([
                'uuid' => (string) Str::uuid(),
                'name' => $data['store_name'],
                'domain' => $domain,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'plan' => $data['plan'] ?? 'basic',
                'trial_ends_at' => now()->addDays(config('tenant.trial_days', 14)),
                'is_active' => true,
                'settings' => array_merge(config('tenant.default_settings', []), [
                    'owner_name' => $data['owner_name'],
                    'address' => $data['address'] ?? null,
                    'city' => $data['city'] ?? null,
                    'country' => $data['country'] ?? null,
                ]),
                'data' => [
                    'address' => $data['address'] ?? null,
                    'city' => $data['city'] ?? null,
                    'country' => $data['country'] ?? null,
                ],
            ]);

            // 4. Add domain record
            $tenant->domains()->create([
                'domain' => $domain,
                'is_primary' => true,
            ]);

            // ✅ 5. Attach user as owner (check if already attached)
            $existingRelation = $tenant->users()->where('user_id', $user->id)->exists();

            if (!$existingRelation) {
                $tenant->users()->attach($user->id, [
                    'role' => 'owner',
                    'is_active' => true,
                ]);
            }

            // 6. Create default store
            $tenant->stores()->create([
                'name' => 'Main Store',
                'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
                'is_default' => true,
            ]);

            // 7. Send welcome email only for new users
            if ($sendWelcomeEmail && $isNewUser) {
                $this->sendWelcomeEmail($tenant, $user, $temporaryPassword);
            }

            // 8. Clear cache
            Cache::forget('tenants.list');

            return [
                'tenant' => $tenant,
                'user' => $user,
                'temporary_password' => $temporaryPassword,
                'dashboard_url' => $this->getDashboardUrl($domain),
                'is_new_user' => $isNewUser,
            ];
        });
    }

    /**
     * Get current tenant details
     */
    public function getCurrentTenant(): ?Tenant
    {
        return current_tenant();
    }

    /**
     * Update tenant information
     */
    public function updateTenant(string $tenantId, array $data): Tenant
    {
        $tenant = $this->tenantRepository->find($tenantId);

        if (!$tenant) {
            throw new \Exception('Tenant not found', 404);
        }

        // Handle logo upload if present
        if (isset($data['logo']) && $data['logo']) {
            $data['logo'] = $this->uploadLogo($data['logo'], $tenantId);
        }

        $updated = $this->tenantRepository->update($tenantId, $data);

        // Clear cache
        Cache::forget("tenant.{$tenantId}");
        Cache::forget('tenants.list');

        return $updated;
    }

    /**
     * Update tenant settings
     */
    public function updateSettings(string $tenantId, array $settings): Tenant
    {
        $tenant = $this->tenantRepository->find($tenantId);

        if (!$tenant) {
            throw new \Exception('Tenant not found', 404);
        }

        $currentSettings = $tenant->settings ?? [];
        $newSettings = array_merge($currentSettings, $settings);

        $updated = $this->tenantRepository->update($tenantId, [
            'settings' => $newSettings,
        ]);

        // Clear settings cache
        Cache::forget("tenant.{$tenantId}.settings");

        return $updated;
    }

    /**
     * Upgrade tenant plan
     */
    public function upgradePlan(string $tenantId, string $newPlan): Tenant
    {
        $tenant = $this->tenantRepository->find($tenantId);

        if (!$tenant) {
            throw new \Exception('Tenant not found', 404);
        }

        $validPlans = array_keys(config('tenant.plans', ['basic', 'pro', 'enterprise']));

        if (!in_array($newPlan, $validPlans)) {
            throw new \Exception('Invalid plan selected', 400);
        }

        // Calculate new subscription end date
        $subscriptionEndsAt = $this->calculateSubscriptionEndDate($newPlan);

        $updated = $this->tenantRepository->update($tenantId, [
            'plan' => $newPlan,
            'subscription_ends_at' => $subscriptionEndsAt,
        ]);

        // Clear cache
        Cache::forget("tenant.{$tenantId}");
        Cache::forget('tenants.list');

        return $updated;
    }

    /**
     * Add custom domain to tenant
     */
    public function addCustomDomain(string $tenantId, string $customDomain): Tenant
    {
        // Validate domain format
        if (!preg_match('/^([a-zA-Z0-9-]+\.)+[a-zA-Z]{2,}$/', $customDomain)) {
            throw new \Exception('Invalid domain format. Example: example.com', 400);
        }

        // Check if domain already used
        $existingTenant = $this->tenantRepository->findByDomain($customDomain);

        if ($existingTenant && $existingTenant->id !== $tenantId) {
            throw new \Exception('This domain is already in use by another store', 409);
        }

        $updated = $this->tenantRepository->update($tenantId, [
            'custom_domain' => $customDomain,
        ]);

        // Add to domains table
        // $this->tenantRepository->addDomain($tenantId, $customDomain);

        // Clear cache
        Cache::forget("tenant.{$tenantId}");

        return $updated;
    }

    /**
     * Remove custom domain from tenant
     */
    public function removeCustomDomain(string $tenantId, string $domain): bool
    {
        $tenant = $this->tenantRepository->find($tenantId);

        if (!$tenant) {
            throw new \Exception('Tenant not found', 404);
        }

        // Don't allow removing main domain
        if ($domain === $tenant->domain) {
            throw new \Exception('Cannot remove the main domain', 400);
        }

        // Remove from domains table
        $removed = $this->tenantRepository->removeDomain($tenantId, $domain);

        // If this was the custom domain, remove it
        if ($tenant->custom_domain === $domain) {
            $this->tenantRepository->update($tenantId, ['custom_domain' => null]);
        }

        // Clear cache
        Cache::forget("tenant.{$tenantId}");

        return $removed;
    }

    /**
     * Get tenant statistics
     */
    public function getStatistics(string $tenantId): array
    {
        $cacheKey = "tenant.{$tenantId}.statistics";

        return Cache::remember($cacheKey, 300, function () use ($tenantId) {
            $tenant = $this->tenantRepository->find($tenantId);

            if (!$tenant) {
                throw new \Exception('Tenant not found', 404);
            }

            return [
                'stores' => [
                    'total' => $tenant->stores()->count(),
                    'active' => $tenant->stores()->where('is_active', true)->count(),
                ],
                'products' => [
                    'total' => $tenant->products()->count(),
                    'active' => $tenant->products()->where('is_active', true)->count(),
                    'out_of_stock' => $tenant->products()->where('stock', '<=', 0)->count(),
                    'low_stock' => $tenant->products()->whereRaw('stock <= min_stock')->count(),
                ],
                'orders' => [
                    'total' => $tenant->orders()->count(),
                    'today' => $tenant->orders()->whereDate('created_at', today())->count(),
                    'this_week' => $tenant->orders()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
                    'this_month' => $tenant->orders()->whereMonth('created_at', now()->month)->count(),
                ],
                'revenue' => [
                    'total' => $tenant->orders()->where('status', 'completed')->sum('total'),
                    'today' => $tenant->orders()->whereDate('created_at', today())->where('status', 'completed')->sum('total'),
                    'this_week' => $tenant->orders()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->where('status', 'completed')->sum('total'),
                    'this_month' => $tenant->orders()->whereMonth('created_at', now()->month)->where('status', 'completed')->sum('total'),
                ],
                'users' => [
                    'total' => $tenant->users()->count(),
                    'by_role' => [
                        'owner' => $tenant->users()->wherePivot('role', 'owner')->count(),
                        'admin' => $tenant->users()->wherePivot('role', 'admin')->count(),
                        'cashier' => $tenant->users()->wherePivot('role', 'cashier')->count(),
                        'viewer' => $tenant->users()->wherePivot('role', 'viewer')->count(),
                    ],
                ],
                'subscription' => [
                    'plan' => $tenant->plan,
                    'is_active' => $tenant->is_active,
                    'is_subscribed' => $tenant->isSubscribed(),
                    'is_on_trial' => $tenant->isOnTrial(),
                    'trial_days_left' => $tenant->trial_ends_at ? max(0, now()->diffInDays($tenant->trial_ends_at, false)) : 0,
                    'subscription_days_left' => $tenant->subscription_ends_at ? max(0, now()->diffInDays($tenant->subscription_ends_at, false)) : 0,
                    'trial_ends_at' => $tenant->trial_ends_at,
                    'subscription_ends_at' => $tenant->subscription_ends_at,
                ],
                'limits' => config("tenant.plans.{$tenant->plan}", []),
            ];
        });
    }





    /**
     * Delete tenant (admin only)
     */
    public function deleteTenant(string $tenantId)
    {
        $tenant = $this->tenantRepository->find($tenantId);

        if (!$tenant) {
            throw new \Exception('Tenant not found', 404);
        }

        DB::transaction(function () use ($tenant) {
            $tenant->stores()->forceDelete();
            $tenant->products()->forceDelete();
            // $tenant->orders()->forceDelete();
            // $tenant->domains()->forceDelete();
            $tenant->users()->detach();

            // Delete the tenant
            $this->tenantRepository->delete($tenant->id);

            // Clear all caches
            Cache::forget("tenant.{$tenant->id}");
            Cache::forget("tenant.{$tenant->id}.statistics");
            Cache::forget("tenant.{$tenant->id}.settings");
            Cache::forget('tenants.list');
        });

        return true;
    }

    /**
     * Generate unique subdomain
     */
    public function generateUniqueDomain(string $storeName): string
    {
        $base = Str::slug($storeName);
        $domain = $base;
        $counter = 1;
        while ($this->tenantRepository->findByDomain($domain)) {
            $domain = $base . $counter;
            $counter++;
        }
        return $domain;
    }

    /**
     * Calculate subscription end date based on plan
     */
    private function calculateSubscriptionEndDate(string $plan)
    {
        $durations = [
            'basic' => 30,
            'pro' => 365,
            'enterprise' => 365,
        ];

        $days = $durations[$plan] ?? 30;

        return now()->addDays($days);
    }

    /**
     * Upload tenant logo
     */
    private function uploadLogo($logo, string $tenantId): string
    {
        $path = $logo->store("tenants/{$tenantId}/logos", 'public');
        return $path;
    }

    /**
     * Get dashboard URL
     */
    private function getDashboardUrl(string $domain): string
    {
        $appDomain = config('app.domain', 'saas.localhost');

        if (app()->environment('production')) {
            return "https://{$domain}.{$appDomain}/dashboard";
        }

        return "http://{$domain}.{$appDomain}:8000/dashboard";
    }

    // ✅ أضف هذه الميثود (مستخدمة في AuthController)
    public function findById(string $id): ?Tenant
    {
        return $this->tenantRepository->find($id);
    }




    private function sendWelcomeEmail(Tenant $tenant, User $user, string $temporaryPassword): void
    {
        // TODO: Implement email sending
        // Mail::to($user->email)->send(new TenantWelcomeMail($tenant, $user, $temporaryPassword));

        // For now, log it
        // \Log::info('Tenant created', [
        //     'tenant' => $tenant->name,
        //     'owner' => $user->email,
        //     'temporary_password' => $temporaryPassword,
        // ]);
    }
}
