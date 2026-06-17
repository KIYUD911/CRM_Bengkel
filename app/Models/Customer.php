<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'notes',
        'tags',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_visit_date' => 'datetime',
    ];

    // ============ RELATIONSHIPS ============
    
    /**
     * Semua kendaraan milik customer ini (1:N)
     * Jadi saat akses $customer->vehicles, dia bisa punya multiple vehicles
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /**
     * Semua service orders milik customer ini
     * Direct relationship ke service orders
     */
    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    // ============ SCOPES (Reusable Query Logic) ============

    /**
     * Scope untuk filter hanya active customers
     * Usage: Customer::active()->get()
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope untuk filter VIP customers (yang pernah spend > Rp 5 juta)
     */
    public function scopeVip($query)
    {
        return $query->where('total_spent', '>', 5000000);
    }

    /**
     * Scope untuk search berdasarkan nama atau phone
     */
    public function scopeSearch($query, $search)
    {
        return $query->where('name', 'like', "%{$search}%")
                     ->orWhere('phone', 'like', "%{$search}%");
    }

    /**
     * Scope untuk recent customers (visited in last 30 days)
     */
    public function scopeRecent($query)
    {
        return $query->where('last_visit_date', '>=', now()->subDays(30));
    }

    // ============ ACCESSORS & MUTATORS ============

    /**
     * Format tags menjadi array
     * Jadi $customer->tags_array bisa langsung pakai
     */
    public function getTagsArrayAttribute()
    {
        return $this->tags ? explode(',', $this->tags) : [];
    }

    /**
     * Total spending in formatted Rupiah
     */
    public function getFormattedTotalSpentAttribute()
    {
        return 'Rp ' . number_format($this->total_spent, 0, ',', '.');
    }

    /**
     * Status dengan badge color untuk UI
     */
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'active' => 'success',
            'inactive' => 'secondary',
            'blocked' => 'danger',
        ];
        return $badges[$this->status] ?? 'secondary';
    }

    // ============ HELPER METHODS ============

    /**
     * Increment total orders count dan last visit date
     * Dipanggil setelah service order dibuat
     */
    public function recordVisit()
    {
        $this->last_visit_date = now();
        $this->total_orders += 1;
        $this->save();
    }

    /**
     * Update total spent (dipanggil saat payment recorded)
     */
    public function addSpent($amount)
    {
        $this->increment('total_spent', $amount);
    }

    /**
     * Check if customer is VIP
     */
    public function isVip(): bool
    {
        return $this->total_spent >= 5000000;
    }
}
