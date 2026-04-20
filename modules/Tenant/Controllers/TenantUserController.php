<?php

namespace Modules\Tenant\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Controllers\BaseController;
use Modules\Tenant\Contracts\TenantRepositoryInterface;
use Modules\Tenant\Requests\User\AddUserRequest;
use Modules\Tenant\Requests\User\UpdateUserRoleRequest;
use Modules\Tenant\Services\TenantService;
use Modules\User\Models\User;
use Modules\User\Resources\UserResource;

class TenantUserController extends BaseController
{
    public function __construct(
        private TenantRepositoryInterface $tenantRepository,
        private TenantService $tenantService
    ) {}

    /**
     * Get all users for current tenant
     * GET /api/v1/tenant/users
     */
    public function getUsers(Request $request)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $users = $tenant->users()
            ->when($request->role, fn($q) => $q->wherePivot('role', $request->role))
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->get();

        return $this->sendResourceCollection(
            collection: UserResource::collection($users),
            message: 'Users retrieved successfully'
        );
    }

    /**
     * Add existing user to tenant
     * POST /api/v1/tenant/users
     */
    public function addUser(AddUserRequest $request)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        // Check if user already belongs to this tenant
        $existingUser = $tenant->users()->where('user_id', $request->user_id)->first();

        if ($existingUser) {
            return $this->sendError(
                message: 'User already belongs to this store',
                code: 409
            );
        }

        try {
            $this->tenantRepository->addUser(
                tenantId: $tenant->id,
                userId: $request->user_id,
                role: $request->role ?? 'cashier'
            );

            $user = User::find($request->user_id);

            return $this->sendCreated(
                data: new UserResource($user),
                message: 'User added to store successfully'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Failed to add user',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Create new user and add to tenant
     * POST /api/v1/tenant/users/create
     */
    public function createAndAddUser(Request $request)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,cashier,viewer',
        ]);

        try {
            $temporaryPassword = Str::random(12);

            // Create new user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($temporaryPassword),
                'email_verified_at' => now(),
            ]);

            // Add to tenant
            $this->tenantRepository->addUser(
                tenantId: $tenant->id,
                userId: $user->id,
                role: $request->role
            );

            // TODO: Send welcome email with temporary password

            return $this->sendCreated(
                data: [
                    'user' => new UserResource($user),
                    'temporary_password' => $temporaryPassword,
                ],
                message: 'User created and added to store successfully'
            );
        } catch (\Exception $e) {
            return $this->sendError(
                message: 'Failed to create user',
                errors: $e->getMessage(),
                code: 400
            );
        }
    }

    /**
     * Remove user from tenant
     * DELETE /api/v1/tenant/users/{userId}
     */
    public function removeUser(int $userId)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        // Get user's role
        $user = $tenant->users()->where('user_id', $userId)->first();

        if (!$user) {
            return $this->sendNotFound('User not found in this store');
        }

        // Don't allow removing owner
        if ($user->pivot->role === 'owner') {
            return $this->sendError(
                message: 'Cannot remove the store owner',
                code: 400
            );
        }

        $removed = $this->tenantRepository->removeUser($tenant->id, $userId);

        if (!$removed) {
            return $this->sendError(message: 'Failed to remove user', code: 500);
        }

        return $this->sendSuccess(
            message: 'User removed from store successfully'
        );
    }

    /**
     * Update user role in tenant
     * PUT /api/v1/tenant/users/{userId}/role
     */
    public function updateUserRole(UpdateUserRoleRequest $request, int $userId)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        // Get current user
        $user = $tenant->users()->where('user_id', $userId)->first();

        if (!$user) {
            return $this->sendNotFound('User not found in this store');
        }

        // Don't allow changing owner role
        if ($user->pivot->role === 'owner') {
            return $this->sendError(
                message: 'Cannot change the store owner role',
                code: 400
            );
        }

        $updated = $this->tenantRepository->updateUserRole(
            tenantId: $tenant->id,
            userId: $userId,
            role: $request->role
        );

        if (!$updated) {
            return $this->sendError(message: 'Failed to update user role', code: 500);
        }

        return $this->sendSuccess(
            data: ['user_id' => $userId, 'new_role' => $request->role],
            message: 'User role updated successfully'
        );
    }

    /**
     * Get user statistics for tenant
     * GET /api/v1/tenant/users/statistics
     */
    public function getUserStatistics()
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $users = $tenant->users()->get();

        $stats = [
            'total_users' => $users->count(),
            'by_role' => [
                'owner' => $users->where('pivot.role', 'owner')->count(),
                'admin' => $users->where('pivot.role', 'admin')->count(),
                'cashier' => $users->where('pivot.role', 'cashier')->count(),
                'viewer' => $users->where('pivot.role', 'viewer')->count(),
            ],
            'active_users' => $users->where('pivot.is_active', true)->count(),
        ];

        return $this->sendSuccess(
            data: $stats,
            message: 'User statistics retrieved successfully'
        );
    }

    /**
     * Get single user details
     * GET /api/v1/tenant/users/{userId}
     */
    public function getUser(int $userId)
    {
        $tenant = current_tenant();

        if (!$tenant) {
            return $this->sendNotFound('Tenant not found');
        }

        $user = $tenant->users()->where('user_id', $userId)->first();

        if (!$user) {
            return $this->sendNotFound('User not found in this store');
        }

        return $this->sendResource(
            resource: new UserResource($user),
            message: 'User retrieved successfully'
        );
    }
}
