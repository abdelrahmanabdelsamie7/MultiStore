<?php

namespace Modules\User\Controllers;

use Illuminate\Http\Request;
use Modules\Core\Controllers\BaseController;
use Modules\Tenant\Services\TenantService;
use Modules\User\Requests\{LoginRequest, SwitchTenantRequest, ChangePasswordRequest};
use Modules\User\Resources\UserResource;
use Modules\User\Services\UserService;

class AuthController extends BaseController
{
    public function __construct(
        private UserService $userService,
        private TenantService $tenantService
    ) {}

    /**
     * Login Admin
     * POST /api/v1/auth/admin/login
     */
    public function adminLogin(LoginRequest $request)
    {
        $user = $this->userService->authenticate($request->email, $request->password);
        if (!$user) {
            return $this->sendError(message: 'Invalid credentials', code: 401);
        }
        if (!$user->is_super_admin) {
            return $this->sendForbidden('Unauthorized. Admin access only.');
        }
        $result = $this->userService->login($user, 'admin_token', ['admin:all']);
        return $this->sendSuccess(
            data: [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
            ],
            message: 'Admin login successful'
        );
    }

    /**
     * Logout
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return $this->sendSuccess(message: 'Logged out successfully');
    }

    /**
     * Get current user
     * GET /api/v1/auth/me
     */
    public function me(Request $request)
    {
        return $this->sendSuccess(
            data: ['user' => new UserResource($request->user())],
            message: 'User data retrieved successfully'
        );
    }

    /**
     * Change password
     * POST /api/v1/auth/change-password
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        $changed = $this->userService->changePassword(
            $request->user()->id,
            $request->current_password,
            $request->new_password
        );
        if (!$changed) {
            return $this->sendError(message: 'Current password is incorrect', code: 400);
        }
        return $this->sendSuccess(message: 'Password changed successfully');
    }

    /**
     * Login user
     * POST /api/v1/auth/login
     */
    public function login(LoginRequest $request)
    {
        $user = $this->userService->authenticate(
            $request->email,
            $request->password
        );
        if (!$user) {
            return $this->sendError(
                message: 'Invalid credentials',
                code: 401
            );
        }
        $result = $this->userService->login($user, 'auth_token');
        return $this->sendSuccess(
            data: [
                'user' => new UserResource($result['user']),
                'tenants' => $result['tenants'],
                'token' => $result['token'],
            ],
            message: 'Login successful'
        );
    }
 
    /**
     * Switch to specific tenant
     * POST /api/v1/auth/switch-tenant
     */
    public function loginToTenant(SwitchTenantRequest $request)
    {
        $user = $request->user();
        $tenant = $this->tenantService->findById($request->tenant_id);

        $userTenant = $user->tenants()->where('tenant_id', $tenant->id)->first();

        if (!$userTenant && !$user->is_super_admin) {
            return $this->sendForbidden('You do not have access to this store');
        }

        // Create tenant-specific token
        $token = $this->userService->createTenantToken($user, $tenant->id);

        return $this->sendSuccess(
            data: [
                'tenant' => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'domain' => $tenant->domain,
                    'role' => $userTenant?->pivot->role ?? 'admin',
                ],
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Switched to store successfully'
        );
    }
}
