<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WarehouseOption extends Model
{
    protected $fillable = ['group', 'key', 'label', 'active', 'sort_order'];

    protected $casts = ['active' => 'boolean', 'sort_order' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn (WarehouseOption $option) => $option->public_id ??= (string) Str::ulid());
    }
}
