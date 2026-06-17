<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrderItem extends Model
{
    protected $table = 'service_order_items';

    protected $fillable = [
        'service_order_id',
        'inventory_id',
        'quantity_used',
        'unit_price_at_time',
        'labor_cost',
        'subtotal',
        'warranty_period_days',
        'warranty_expiry_date',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'unit_price_at_time' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'warranty_expiry_date' => 'date',
    ];

    // ============ ACCESSORS ============

    /**
     * Check if this item is currently under warranty
     */
    public function getIsUnderWarrantyAttribute(): bool
    {
        if (!$this->warranty_expiry_date) {
            return false;
        }
        return now()->startOfDay()->lte($this->warranty_expiry_date);
    }

    // ============ RELATIONSHIPS ============

    /**
     * Parent Service Order
     */
    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    /**
     * Spare part yang digunakan
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }
}
