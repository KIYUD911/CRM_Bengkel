<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'service_order_id',
        'received_by',
        'amount',
        'method', // cash, transfer, card, check
        'reference',
        'status', // pending, completed, cancelled
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    // ============ RELATIONSHIPS ============

    /**
     * Service Order terkait
     */
    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    /**
     * Staff/User yang menerima pembayaran
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    // ============ SCOPES ============

    /**
     * Scope for completed payments
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for recent payments
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('paid_at', 'desc');
    }
}
