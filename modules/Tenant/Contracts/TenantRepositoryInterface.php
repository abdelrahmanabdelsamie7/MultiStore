<?php

namespace Modules\Tenant\Contracts;

use Modules\Tenant\Models\Tenant;
use Illuminate\Pagination\LengthAwarePaginator;

interface TenantRepositoryInterface
{
    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function find(string $id): ?Tenant;
    public function findByDomain(string $domain): ?Tenant;
    public function create(array $data): Tenant;
    public function update(string $id, array $data): Tenant;
    public function delete(string $id): bool;

    public function addDomain(int $tenantId, string $domain): void;
    public function removeDomain(int $tenantId, string $domain): bool;

    public function addUser(int $tenantId, int $userId, string $role = 'cashier'): void;
    public function removeUser(int $tenantId, int $userId): bool;
    public function updateUserRole(int $tenantId, int $userId, string $role): bool;
    public function getUsers(int $tenantId): array;
}
