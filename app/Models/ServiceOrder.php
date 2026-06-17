<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'wo_number',
        'customer_id',
        'vehicle_id',
        'created_by',
        'issue_description',
        'solution_description',
        'status',
        'started_at',
        'completed_at',
        'labor_cost',
        'parts_cost',
        'total_cost',
        'amount_paid',
        'rating',
        'customer_feedback',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'labor_cost' => 'decimal:2',
        'parts_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'rating' => 'integer',
    ];

    // ============ RELATIONSHIPS ============

    /**
     * Pemilik WO (Customer yang memiliki order ini)
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Kendaraan yang di-service
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * User yang membuat WO (Staff)
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Items/spare parts yang digunakan dalam WO ini
     */
    public function items(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class);
    }

    /**
     * Payments untuk WO ini
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // ============ SCOPES ============

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeUnpaid($query)
    {
        return $query->whereColumn('total_cost', '>', 'amount_paid');
    }

    // ============ ACCESSORS ============

    /**
     * Remaining amount to be paid
     */
    public function getRemainingAmountAttribute()
    {
        return $this->total_cost - $this->amount_paid;
    }

    /**
     * Format status dengan warna
     */
    public function getStatusColorAttribute()
    {
        $colors = [
            'pending' => 'warning',
            'in_progress' => 'info',
            'completed' => 'success',
            'cancelled' => 'danger',
        ];
        return $colors[$this->status] ?? 'secondary';
    }

    /**
     * Human readable status
     */
    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Menunggu',
            'in_progress' => 'Sedang dikerjakan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
        return $labels[$this->status] ?? 'Unknown';
    }

    /**
     * Check if payment sudah complete
     */
    public function getIsPaidAttribute()
    {
        return $this->amount_paid >= $this->total_cost;
    }

    // ============ HELPER METHODS ============

    /**
     * Mulai pekerjaan WO ini
     */
    public function start()
    {
        $this->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
    }

    /**
     * Selesaikan pekerjaan dan calculate total cost
     */
    public function complete()
    {
        // Hitung total dari items (parts_cost) + labor_cost
        $this->total_cost = $this->parts_cost + $this->labor_cost;
        
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'total_cost' => $this->total_cost,
        ]);

        // Update customer stats
        $this->customer->recordVisit();
    }

    /**
     * Record payment untuk WO ini
     */
    public function recordPayment($amount)
    {
        $newPaidAmount = $this->amount_paid + $amount;
        $this->update(['amount_paid' => $newPaidAmount]);

        // Update customer total spent
        $this->customer->addSpent($amount);
    }

    /**
     * Add spare part ke WO
     */
    public function addPart(Inventory $inventory, $quantity, $laborCost = 0)
    {
        $itemCost = $inventory->unit_price * $quantity;
        
        // Create service order item
        $this->items()->create([
            'inventory_id' => $inventory->id,
            'quantity_used' => $quantity,
            'labor_cost' => $laborCost,
            'subtotal' => $itemCost + $laborCost,
        ]);

        // Update parts cost
        $this->parts_cost += $itemCost;
        $this->labor_cost += $laborCost;
        $this->save();

        // Decrement inventory
        $inventory->decrementStock($quantity);
    }

    /**
     * Catat rating dan umpan balik pelanggan
     */
    public function submitFeedback(int $rating, string $feedback = null)
    {
        if ($this->status !== 'completed') {
            throw new \DomainException("Feedback hanya dapat diberikan pada Work Order yang sudah selesai!");
        }
        if ($rating < 1 || $rating > 5) {
            throw new \InvalidArgumentException("Rating harus berkisar antara 1 sampai 5.");
        }
        $this->update([
            'rating' => $rating,
            'customer_feedback' => $feedback,
        ]);
    }
}
