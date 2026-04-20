<?php

namespace Modules\User\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;


interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?object;
    public function findById(int $id): ?object;
    public function create(array $data): object;
    public function update(int $id, array $data): object;
    public function delete(int $id): bool;
    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function attachToTenant(int $userId, int $tenantId, string $role = 'cashier'): void;
    public function detachFromTenant(int $userId, int $tenantId): bool;
    public function getUserTenants(int $userId): array;
    public function updatePassword(int $userId, string $password): bool;
    public function createToken(object $user, string $name, array $abilities = []): string;
    public function revokeTokens(int $userId): void;
}