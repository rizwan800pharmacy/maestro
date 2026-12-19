<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InAppNotification extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['user_id', 'event_name', 'title', 'body', 'deep_link', 'data', 'read_at', 'expires_at'];

    protected $casts = ['data' => 'array', 'read_at' => 'datetime', 'expires_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (InAppNotification $notification) => $notification->id ??= (string) Str::ulid());
    }
}
