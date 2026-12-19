<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentIntent extends Model
{
    protected $fillable = ['booking_id', 'idempotency_key', 'provider', 'provider_reference', 'amount', 'currency', 'status', 'metadata', 'proof_url', 'proof_name', 'proof_type', 'proof_uploaded_at', 'proof_note', 'expires_at', 'completed_at', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'metadata' => 'array', 'expires_at' => 'datetime', 'completed_at' => 'datetime', 'proof_uploaded_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (PaymentIntent $intent) => $intent->public_id ??= (string) Str::ulid());
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
