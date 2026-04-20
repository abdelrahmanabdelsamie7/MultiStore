<?php

namespace Modules\Product\Models;

use Modules\Store\Models\Store;
use Modules\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'tenant_id',
        'store_id',
        'name',
        'description',
        'sku',
        'barcode',
        'price',
        'cost',
        'stock',
        'min_stock',
        'category',
        'taxes',
        'is_active'
    ];

    protected $casts = [
        'taxes' => 'array',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    // public function orderItems()
    // {
    //     return $this->hasMany(OrderItem::class);
    // }

    // Check if product is in stock
    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    // Check if need to reorder
    public function needsReorder(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    // Decrease stock with lock for update
    public function decreaseStock(int $quantity): bool
    {
        if ($this->stock < $quantity) {
            return false;
        }

        $this->decrement('stock', $quantity);
        return true;
    }

    // Register media collections
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('product_images')
            ->useDisk('public')
            ->withResponsiveImages();
    }

    // Scopes
    public function scopeLowStock($query)
    {
        return $query->whereRaw('stock <= min_stock');
    }

    public function scopeInStock($query)
    {
        return $query->where('stock', '>', 0);
    }
}