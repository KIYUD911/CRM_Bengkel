<?php

namespace App\Models;

use App\Exceptions\InsufficientStockException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inventory extends Model
{
    use SoftDeletes;

    protected $table = 'inventories';

    protected $fillable = [
        'part_name',
        'description',
        'quantity',
        'min_stock',
        'unit_price',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'unit_price' => 'decimal:2',
    ];

    // ============ RELATIONSHIPS ============

    /**
     * Service order items using this part
     */
    public function serviceOrderItems(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class);
    }

    /**
     * Stock movements history
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // ============ SCOPES ============

    /**
     * Scope for low stock query
     */
    public function scopeLowStock($query)
    {
        return $query->whereColumn('quantity', '<', 'min_stock');
    }

    /**
     * Scope for out of stock query
     */
    public function scopeOutOfStock($query)
    {
        return $query->where('quantity', '<=', 0);
    }

    // ============ ACCESSORS ============

    /**
     * Check if item is low stock
     */
    public function getIsLowStockAttribute(): bool
    {
        return $this->quantity < $this->min_stock;
    }

    /**
     * Get computed total stock value
     */
    public function getTotalValueAttribute(): float
    {
        return $this->quantity * $this->unit_price;
    }

    // ============ HELPER METHODS ============

    /**
     * Decrement stock, throws InsufficientStockException if unavailable
     */
    public function decrementStock(int $qty)
    {
        if ($this->quantity < $qty) {
            throw new InsufficientStockException("Stok tidak cukup untuk {$this->part_name}. Stok tersedia: {$this->quantity}, dibutuhkan: {$qty}");
        }

        $this->decrement('quantity', $qty);
    }

    /**
     * Increment stock
     */
    public function incrementStock(int $qty)
    {
        $this->increment('quantity', $qty);
    }
}
