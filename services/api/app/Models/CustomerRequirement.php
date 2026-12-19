<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CustomerRequirement extends Model
{
    use SoftDeletes;

    protected $fillable = ['customer_organization_id', 'reference', 'title', 'country', 'emirate', 'city', 'storage_type', 'required_capacity_sqm', 'required_from', 'required_until', 'goods_description', 'handling_requirements', 'status', 'assigned_to', 'created_by'];

    protected $casts = ['required_capacity_sqm' => 'decimal:2', 'required_from' => 'date', 'required_until' => 'date'];

    protected static function booted(): void
    {
        static::creating(fn (CustomerRequirement $requirement) => $requirement->public_id ??= (string) Str::ulid());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'customer_organization_id');
    }
}
