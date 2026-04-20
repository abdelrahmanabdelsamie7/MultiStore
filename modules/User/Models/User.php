<?php

namespace Modules\User\Models;

use Modules\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_super_admin'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin === true;
    }

    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    public function hasRoleInTenant(string $role, ?string $tenantId = null): bool
    {
        $tenantId = $tenantId ?? tenant_id();

        if (!$tenantId) {
            return false;
        }

        $pivot = $this->tenants()
            ->where('tenant_id', $tenantId)
            ->first();

        return $pivot && $pivot->pivot->role === $role;
    }

    public function isOwnerOfTenant(string $tenantId): bool
    {
        return $this->hasRoleInTenant('owner', $tenantId);
    }

    public function isAdminOfTenant(string $tenantId): bool
    {
        return $this->hasRoleInTenant('admin', $tenantId);
    }
}
