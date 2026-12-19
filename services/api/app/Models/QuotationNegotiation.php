<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class QuotationNegotiation extends Model
{
    protected $fillable = ['quotation_id', 'submitted_by', 'party', 'proposed_amount', 'currency', 'message', 'status'];
    protected $casts = ['proposed_amount' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(fn (self $item) => $item->public_id ??= (string) Str::ulid());
    }

    public function quotation(): BelongsTo { return $this->belongsTo(Quotation::class); }
}
