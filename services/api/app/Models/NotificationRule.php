<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NotificationRule extends Model
{
    protected $fillable = ['event_name', 'name', 'template_key', 'channels', 'recipient_scope', 'enabled', 'updated_by'];
    protected $casts = ['channels' => 'array', 'enabled' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (self $rule) => $rule->public_id ??= (string) Str::ulid());
    }
}
