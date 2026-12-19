<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BillingInvoice extends Model
{
    protected $fillable = ['contract_id', 'booking_id', 'number', 'period_start', 'period_end', 'due_date', 'status', 'subtotal', 'tax_amount', 'discount_amount', 'total_amount', 'amount_paid', 'currency', 'issued_at', 'paid_at', 'metadata'];

    protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'due_date' => 'date', 'issued_at' => 'datetime', 'paid_at' => 'datetime', 'subtotal' => 'decimal:2', 'tax_amount' => 'decimal:2', 'discount_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'amount_paid' => 'decimal:2', 'metadata' => 'array'];

    protected static function booted(): void
    {
        static::creating(fn (BillingInvoice $invoice) => $invoice->public_id ??= (string) Str::ulid());
    }

    public function contract(): BelongsTo { return $this->belongsTo(BookingContract::class, 'contract_id'); }
    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function ledgerEntries(): HasMany { return $this->hasMany(FinanceLedgerEntry::class, 'invoice_id'); }
}
