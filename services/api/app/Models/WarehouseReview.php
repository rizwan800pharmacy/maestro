<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class WarehouseReview extends Model
{
    protected $fillable = ['booking_id', 'warehouse_id', 'customer_organization_id', 'created_by', 'rating', 'title', 'comment', 'status'];

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->public_id ??= (string) Str::ulid());
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
}
