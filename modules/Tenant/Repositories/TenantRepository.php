<?php

namespace Modules\Tenant\Repositories;

use Modules\Tenant\Contracts\TenantRepositoryInterface;
use Modules\Tenant\Models\Tenant;
use Modules\User\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class TenantRepository implements TenantRepositoryInterface
{
    protected Tenant $model;

    public function __construct(Tenant $model)
    {
        $this->model = $model;
    }

    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery();

        if (!empty($filters['plan'])) {
            $query->where('plan', $filters['plan']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('email', 'like', "%{$filters['search']}%")
                    ->orWhere('domain', 'like', "%{$filters['search']}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function find(string $id): ?Tenant
    {
        return $this->model->with(['users', 'stores'])->find($id);
    }

    public function findByDomain(string $domain): ?Tenant
    {
        return $this->model->where('domain', $domain)
            ->orWhere('custom_domain', $domain)
            ->first();
    }

    public function create(array $data): Tenant
    {
        return DB::transaction(function () use ($data) {
            $data['uuid'] = $data['uuid'] ?? (string) Str::uuid();
            $data['trial_ends_at'] = $data['trial_ends_at'] ?? now()->addDays(config('tenant.trial_days', 14));
            return $this->model->create($data);
        });
    }

    public function update(string $id, array $data): Tenant
    {
        $tenant = $this->find($id);
        if (!$tenant) {
            throw new \Exception('Tenant not found');
        }
        $tenant->update($data);
        return $tenant->fresh();
    }

    public function delete(string $id): bool
    {
        $tenant = $this->find($id);
        if (!$tenant) {
            return false;
        }
        return DB::transaction(function () use ($tenant) {
            $tenant->domains()->delete();
            $tenant->users()->detach();
            return $tenant->delete();
        });
    }

    public function addDomain(int $tenantId, string $domain): void
    {
        $tenant = $this->find($tenantId);
        if (!$tenant) {
            throw new \Exception('Tenant not found');
        }
        $tenant->domains()->create(['domain' => $domain]);
    }

    public function removeDomain(int $tenantId, string $domain): bool
    {
        $tenant = $this->find($tenantId);
        if (!$tenant) {
            return false;
        }
        return $tenant->domains()->where('domain', $domain)->delete() > 0;
    }

    public function addUser(int $tenantId, int $userId, string $role = 'cashier'): void
    {
        $tenant = $this->find($tenantId);
        $user = User::find($userId);
        if (!$tenant || !$user) {
            throw new \Exception('Tenant or User not found');
        }
        $tenant->users()->attach($userId, [
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function removeUser(int $tenantId, int $userId): bool
    {
        $tenant = $this->find($tenantId);
        if (!$tenant) {
            return false;
        }
        return $tenant->users()->detach($userId) > 0;
    }

    public function updateUserRole(int $tenantId, int $userId, string $role): bool
    {
        $tenant = $this->find($tenantId);
        if (!$tenant) {
            return false;
        }
        $tenant->users()->updateExistingPivot($userId, ['role' => $role]);
        return true;
    }

    public function getUsers(int $tenantId): array
    {
        $tenant = $this->find($tenantId);
        if (!$tenant) {
            return [];
        }
        return $tenant->users()->get()->toArray();
    }
}
