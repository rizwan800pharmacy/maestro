<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'type', 'status', 'settings'];

    protected $casts = ['settings' => 'array'];

    protected static function booted(): void
    {
        static::creating(fn (Organization $organization) => $organization->public_id ??= (string) Str::ulid());
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class, 'supplier_organization_id');
    }
}
