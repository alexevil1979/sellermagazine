<?php

namespace App\Models;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    protected $fillable = [
        'category_id',
        'supplier_id',
        'sku',
        'slug',
        'name',
        'description',
        'activation_instructions',
        'region',
        'region_restrictions',
        'denomination',
        'price_usd',
        'cost_usd',
        'delivery_mode',
        'manual_in_stock',
        'image_path',
        'is_featured',
        'is_active',
        'sort_order',
        'meta_title',
        'meta_description',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'activation_instructions' => 'array',
            'region_restrictions' => 'array',
            'meta_title' => 'array',
            'meta_description' => 'array',
            'price_usd' => 'decimal:2',
            'cost_usd' => 'decimal:2',
            'delivery_mode' => DeliveryMode::class,
            'manual_in_stock' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'is_demo' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function digitalInventory(): HasMany
    {
        return $this->hasMany(DigitalInventory::class);
    }

    public function availableInventory(): HasMany
    {
        return $this->hasMany(DigitalInventory::class)
            ->where('status', InventoryStatus::Available->value);
    }

    public function supplierPurchases(): HasMany
    {
        return $this->hasMany(SupplierPurchase::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function availableStockCount(): int
    {
        if ($this->delivery_mode === DeliveryMode::Manual) {
            return $this->manual_in_stock ? 1 : 0;
        }

        if (isset($this->attributes['available_inventory_count'])) {
            return (int) $this->attributes['available_inventory_count'];
        }

        return $this->availableInventory()->count();
    }

    public function isInStock(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->delivery_mode === DeliveryMode::Manual) {
            return (bool) $this->manual_in_stock;
        }

        return $this->availableStockCount() > 0;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }
}
