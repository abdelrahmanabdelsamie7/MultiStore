<?php

namespace Modules\Store\Models;

use Modules\Core\Traits\HasSlug;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasSlug;
    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'address',
        'city',
        'country',
        'phone',
        'email',
        'working_hours',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'working_hours' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function isOpenNow(): bool
    {
        if (!$this->working_hours) return true;
        $now = now();
        $day = strtolower($now->format('l'));
        if (!isset($this->working_hours[$day])) return false;
        $hours = $this->working_hours[$day];
        $currentTime = $now->format('H:i');
        return $currentTime >= $hours['open'] && $currentTime <= $hours['close'];
    }
}
