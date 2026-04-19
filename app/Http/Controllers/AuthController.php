<?php

namespace App\Http\Controllers;

use App\Models\User;
use Modules\Core\Controllers\BaseController;
use Modules\Tenant\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends BaseController
{
    /**
     * Login user (regular users)
     * POST /api/v1/auth/login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                errors: $validator->errors(),
                message: 'Validation failed'
            );
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->sendError(
                message: 'Invalid credentials',
                code: 401
            );
        }

        // Delete old tokens
        $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Get user's tenants
        $tenants = $user->tenants()->get();

        return $this->sendSuccess(
            data: [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_super_admin' => $user->is_super_admin ?? false,
                ],
                'tenants' => $tenants->map(function ($tenant) {
                    return [
                        'id' => $tenant->id,
                        'name' => $tenant->name,
                        'domain' => $tenant->domain,
                        'role' => $tenant->pivot->role,
                    ];
                }),
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Login successful'
        );
    }

    /**
     * Admin Login (Super Admin only)
     * POST /api/v1/admin/login
     */
    public function adminLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                errors: $validator->errors(),
                message: 'Validation failed'
            );
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->sendError(
                message: 'Invalid credentials',
                code: 401
            );
        }

        // ✅ Check if user is super admin
        if (!$user->is_super_admin) {
            return $this->sendForbidden('Unauthorized. Admin access only.');
        }

        // Delete old tokens
        $user->tokens()->delete();

        // Create new token with admin abilities
        $token = $user->createToken('admin_token', ['admin:all'])->plainTextToken;

        return $this->sendSuccess(
            data: [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_super_admin' => true,
                ],
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Admin login successful'
        );
    }

    /**
     * Login to specific tenant (switch tenant)
     * POST /api/v1/auth/switch-tenant
     */
    public function loginToTenant(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tenant_id' => 'required|exists:tenants,id',
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                errors: $validator->errors(),
                message: 'Validation failed'
            );
        }

        $user = $request->user();
        $tenant = Tenant::find($request->tenant_id);

        // Check if user belongs to this tenant
        $userTenant = $user->tenants()->where('tenant_id', $tenant->id)->first();

        if (!$userTenant && !($user->is_super_admin ?? false)) {
            return $this->sendForbidden('You do not have access to this store');
        }

        // Create token with tenant scope
        $token = $user->createToken('auth_token', ['tenant:' . $tenant->id])->plainTextToken;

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

    /**
     * Logout user (revoke token)
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->sendSuccess(
            message: 'Logged out successfully'
        );
    }

    /**
     * Get authenticated user with tenants
     * GET /api/v1/auth/me
     */
    public function me(Request $request)
    {
        $user = $request->user();

        return $this->sendSuccess(
            data: [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'is_super_admin' => $user->is_super_admin ?? false,
                ],
                // 'tenants' => $user->tenants()->get()->map(function ($tenant) {
                //     return [
                //         'id' => $tenant->id,
                //         'name' => $tenant->name,
                //         'domain' => $tenant->domain,
                //         'role' => $tenant->pivot->role,
                //         'is_active' => (bool) $tenant->pivot->is_active,
                //     ];
                // }),
            ],
            message: 'User data retrieved successfully'
        );
    }

    /**
     * Refresh token
     * POST /api/v1/auth/refresh
     */
    public function refresh(Request $request)
    {
        $user = $request->user();

        // Delete current token
        $user->currentAccessToken()->delete();

        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        return $this->sendSuccess(
            data: [
                'token' => $token,
                'token_type' => 'Bearer',
            ],
            message: 'Token refreshed successfully'
        );
    }

    /**
     * Change password
     * POST /api/v1/auth/change-password
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return $this->sendValidationError(
                errors: $validator->errors(),
                message: 'Validation failed'
            );
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->sendError(
                message: 'Current password is incorrect',
                code: 400
            );
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        // Delete all tokens except current
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return $this->sendSuccess(
            message: 'Password changed successfully'
        );
    }
}
