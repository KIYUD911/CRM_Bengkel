<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    // Hanya ada created_at, tidak ada updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'user_name',
        'table_name',
        'record_id',
        'action',
        'old_values',
        'new_values',
        'changed_fields',
        'ip_address',
        'user_agent',
        'description',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // ============ RELATIONSHIPS ============

    /**
     * User yang melakukan perubahan
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
