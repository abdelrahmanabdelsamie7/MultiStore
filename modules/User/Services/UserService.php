<?php

namespace Modules\User\Services;

use Modules\User\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    public function authenticate(string $email, string $password): ?object
    {
        $user = $this->userRepository->findByEmail($email);
        if (!$user || !Hash::check($password, $user->password)) {
            return null;
        }
        return $user;
    }

    public function login(object $user, string $tokenName = 'auth_token', array $abilities = []): array
    {
        $this->userRepository->revokeTokens($user->id);
        $token = $this->userRepository->createToken($user, $tokenName, $abilities);
        $tenants = $this->userRepository->getUserTenants($user->id);    
        return [
            'user' => $user,
            'tenants' => $tenants,
            'token' => $token,
        ];
    }

    public function createUser(array $data): object
    {
        return $this->userRepository->create($data);
    }

    public function updateUser(int $id, array $data): object
    {
        return $this->userRepository->update($id, $data);
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $user = $this->userRepository->findById($userId);
        if (!Hash::check($currentPassword, $user->password)) {
            return false;
        }
        return $this->userRepository->updatePassword($userId, $newPassword);
    }

    public function attachToTenant(int $userId, int $tenantId, string $role = 'cashier'): void
    {
        $this->userRepository->attachToTenant($userId, $tenantId, $role);
    }

    // modules/User/Services/UserService.php

    // ✅ أضف هذه الميثود
    public function createTenantToken(object $user, int $tenantId): string
    {
        // Revoke old tokens
        $this->userRepository->revokeTokens($user->id);

        // Create new token with tenant scope
        return $this->userRepository->createToken($user, 'tenant_token', ['tenant:' . $tenantId]);
    }
}