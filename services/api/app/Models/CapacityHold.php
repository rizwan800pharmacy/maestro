<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CapacityHold extends Model
{
    protected $fillable = ['booking_id', 'warehouse_id', 'capacity_sqm', 'start_date', 'end_date', 'status', 'expires_at', 'allocated_at', 'released_at'];

    protected $casts = ['capacity_sqm' => 'decimal:2', 'start_date' => 'date', 'end_date' => 'date', 'expires_at' => 'datetime', 'allocated_at' => 'datetime', 'released_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (CapacityHold $hold) => $hold->public_id ??= (string) Str::ulid());
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }
}
