<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class FinanceLedgerEntry extends Model
{
    protected $fillable = ['booking_id', 'contract_id', 'invoice_id', 'organization_id', 'entry_type', 'direction', 'amount', 'currency', 'reference', 'description', 'metadata', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'metadata' => 'array'];

    protected static function booted(): void
    {
        static::creating(fn (FinanceLedgerEntry $entry) => $entry->public_id ??= (string) Str::ulid());
        static::updating(fn (): never => throw new \LogicException('Finance ledger entries are immutable. Create an adjustment entry instead.'));
        static::deleting(fn (): never => throw new \LogicException('Finance ledger entries cannot be deleted.'));
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function contract(): BelongsTo { return $this->belongsTo(BookingContract::class, 'contract_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(BillingInvoice::class, 'invoice_id'); }
    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
