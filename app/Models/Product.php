<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'supplier_id', 'name', 'stock', 'damaged_stock', 'safety_stock_limit', 'minimum_stock', 'price', 'unit', 'is_active'])]
class Product extends Model
{
    use Auditable, HasFactory;

    public const UNITS = [
        'sak',
        'batang',
        'colt',
        'pcs',
        'meter',
        'dus',
        'buah',
        'galon',
        'rol',
        'kg',
        'lembar',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'damaged_stock' => 'integer',
            'safety_stock_limit' => 'integer',
            'minimum_stock' => 'integer',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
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

    public function transactionDetails(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function stockInDetails(): HasMany
    {
        return $this->hasMany(StockInDetail::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function damagedItems(): HasMany
    {
        return $this->hasMany(DamagedItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCriticalStock(Builder $query): Builder
    {
        return $query->active()
            ->whereColumn('stock', '<=', 'safety_stock_limit');
    }

    /**
     * Stok menipis menurut batas minimum produk.
     * Produk dengan minimum_stock = 0 tidak dianggap menipis.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->active()
            ->where('minimum_stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock');
    }

    /** Cek apakah stok saat ini sudah mencapai ambang safety stock. */
    public function isStockCritical(): bool
    {
        return $this->stock <= $this->safety_stock_limit;
    }

    /** Cek apakah stok saat ini sudah mencapai batas minimum. */
    public function isLowStock(): bool
    {
        return $this->minimum_stock > 0 && $this->stock <= $this->minimum_stock;
    }

    /** Status stok: habis, menipis, atau aman. */
    public function stockStatus(): string
    {
        if ($this->stock === 0) {
            return 'habis';
        }

        if ($this->isLowStock()) {
            return 'menipis';
        }

        return 'aman';
    }
}
