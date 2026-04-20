<?php

namespace Modules\Tenant\Models;

use Illuminate\Database\Eloquent\Relations\{BelongsToMany, HasMany};
use Modules\Core\Traits\HasUuid;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\Store\Models\Store;
use Modules\Tenant\Models\Domain;
use Modules\User\Models\User;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    use HasUuid;
    protected $fillable = [
        'name',
        'domain',
        'custom_domain',
        'email',
        'phone',
        'logo',
        'plan',
        'trial_ends_at',
        'subscription_ends_at',
        'is_active',
        'settings',
        'data',
        'tenant_columns',
        'tenancy_db_name',
    ];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'is_active' => 'boolean',
        'settings' => 'array',
        'data' => 'array',
        'tenant_columns' => 'array',
    ];

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class, 'tenant_id', 'id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->withPivot('role', 'is_active')
            ->withTimestamps();
    }

    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSubscribed($query)
    {
        return $query->where('subscription_ends_at', '>', now());
    }

    public function getCurrentDomainAttribute(): string
    {
        return $this->custom_domain ?? $this->domain;
    }

    public function getDashboardUrlAttribute(): string
    {
        $domain = $this->getCurrentDomainAttribute();
        $port = app()->environment('local') ? ':8000' : '';
        return "http://{$domain}.localhost{$port}/dashboard";
    }

    // ✅ Helper Methods
    public function isSubscribed(): bool
    {
        return $this->subscription_ends_at && $this->subscription_ends_at->isFuture();
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function canCreateMoreProducts(): bool
    {
        $maxProducts = match ($this->plan) {
            'basic' => 100,
            'pro' => 1000,
            'enterprise' => 10000,
            default => 50,
        };

        return $this->products()->count() < $maxProducts;
    }
}
