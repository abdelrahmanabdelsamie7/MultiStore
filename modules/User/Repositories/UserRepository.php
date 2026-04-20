<?php

namespace Modules\User\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Modules\User\Contracts\UserRepositoryInterface;
use Modules\User\Models\User;

class UserRepository implements UserRepositoryInterface
{
    protected User $model;

    public function __construct(User $model)
    {
        $this->model = $model;
    }

    public function findByEmail(string $email): ?object
    {
        return $this->model->where('email', $email)->first();
    }

    public function findById(int $id): ?object
    {
        return $this->model->with('tenants')->find($id);
    }

    public function create(array $data): object
    {
        return $this->model->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => $data['email_verified_at'] ?? now(),
            'is_super_admin' => $data['is_super_admin'] ?? false,
        ]);
    }

    public function update(int $id, array $data): object
    {
        $user = $this->findById($id);

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);
        return $user->fresh();
    }

    public function delete(int $id): bool
    {
        $user = $this->findById($id);
        return $user ? $user->delete() : false;
    }

    public function all(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->model->newQuery();

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                    ->orWhere('email', 'like', "%{$filters['search']}%");
            });
        }

        if (isset($filters['is_super_admin'])) {
            $query->where('is_super_admin', $filters['is_super_admin']);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function attachToTenant(int $userId, int $tenantId, string $role = 'cashier'): void
    {
        $user = $this->findById($userId);
        $user->tenants()->attach($tenantId, ['role' => $role, 'is_active' => true]);
    }

    public function detachFromTenant(int $userId, int $tenantId): bool
    {
        $user = $this->findById($userId);
        return $user->tenants()->detach($tenantId) > 0;
    }

    public function getUserTenants(int $userId): array
    {
        $user = $this->findById($userId);
        return $user->tenants()->get()->toArray();
    }

    public function updatePassword(int $userId, string $password): bool
    {
        $user = $this->findById($userId);
        return $user->update(['password' => Hash::make($password)]);
    }

    public function createToken(object $user, string $name, array $abilities = []): string
    {
        return $user->createToken($name, $abilities)->plainTextToken;
    }

    public function revokeTokens(int $userId): void
    {
        $user = $this->findById($userId);
        $user->tokens()->delete();
    }
}
