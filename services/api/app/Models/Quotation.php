<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Quotation extends Model
{
    protected $fillable = ['reference', 'customer_requirement_id', 'warehouse_id', 'supplier_organization_id', 'revision', 'capacity_sqm', 'rate', 'rate_period', 'subtotal', 'inbound_charge', 'outbound_charge', 'service_charges', 'other_charges', 'discount_amount', 'tax_amount', 'total_amount', 'currency', 'valid_until', 'terms', 'status', 'created_by'];

    protected $casts = ['capacity_sqm' => 'decimal:2', 'rate' => 'decimal:2', 'subtotal' => 'decimal:2', 'inbound_charge' => 'decimal:2', 'outbound_charge' => 'decimal:2', 'service_charges' => 'decimal:2', 'other_charges' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'total_amount' => 'decimal:2', 'valid_until' => 'date'];

    public function negotiations() { return $this->hasMany(QuotationNegotiation::class)->latest(); }

    protected static function booted(): void
    {
        static::creating(fn (Quotation $quotation) => $quotation->public_id ??= (string) Str::ulid());
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(CustomerRequirement::class, 'customer_requirement_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'supplier_organization_id');
    }
}
