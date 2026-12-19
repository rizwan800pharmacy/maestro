<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BookingContract extends Model
{
    protected $fillable = ['booking_id', 'customer_organization_id', 'supplier_organization_id', 'status', 'billing_frequency', 'start_date', 'end_date', 'recurring_amount', 'deposit_amount', 'currency', 'grace_days', 'cancellation_notice_days', 'auto_renew', 'next_invoice_date', 'terms', 'created_by'];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date', 'next_invoice_date' => 'date', 'recurring_amount' => 'decimal:2', 'deposit_amount' => 'decimal:2', 'auto_renew' => 'boolean', 'terms' => 'array'];

    protected static function booted(): void
    {
        static::creating(fn (BookingContract $contract) => $contract->public_id ??= (string) Str::ulid());
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function invoices(): HasMany { return $this->hasMany(BillingInvoice::class, 'contract_id'); }
}
