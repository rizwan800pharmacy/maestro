<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    protected $fillable = ['reference', 'quotation_id', 'customer_organization_id', 'supplier_organization_id', 'warehouse_id', 'capacity_sqm', 'rate', 'rate_period', 'start_date', 'end_date', 'subtotal', 'inbound_charge', 'outbound_charge', 'service_charges', 'other_charges', 'discount_amount', 'tax_amount', 'total_amount', 'currency', 'installments_requested', 'installment_count', 'amount_paid', 'status', 'terms_snapshot', 'customer_terms_accepted_at', 'customer_terms_accepted_by', 'supplier_terms_accepted_at', 'supplier_terms_accepted_by', 'admin_approved_at', 'admin_approved_by', 'payment_approved_at', 'payment_approved_by', 'confirmed_at', 'cancelled_at', 'cancellation_reason', 'created_by', 'confirmed_by'];

    protected $casts = ['capacity_sqm' => 'decimal:2', 'rate' => 'decimal:2', 'subtotal' => 'decimal:2', 'inbound_charge' => 'decimal:2', 'outbound_charge' => 'decimal:2', 'service_charges' => 'decimal:2', 'other_charges' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'amount_paid' => 'decimal:2', 'installments_requested' => 'boolean', 'start_date' => 'date', 'end_date' => 'date', 'confirmed_at' => 'datetime', 'cancelled_at' => 'datetime', 'customer_terms_accepted_at' => 'datetime', 'supplier_terms_accepted_at' => 'datetime', 'admin_approved_at' => 'datetime', 'payment_approved_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Booking $booking) => $booking->public_id ??= (string) Str::ulid());
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'customer_organization_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'supplier_organization_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function capacityHold(): HasOne
    {
        return $this->hasOne(CapacityHold::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(WarehouseReview::class);
    }

    public function contract(): HasOne
    {
        return $this->hasOne(BookingContract::class);
    }

    public function billingInvoices(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function ledgerEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FinanceLedgerEntry::class);
    }
}
