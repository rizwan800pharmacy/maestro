<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NotificationDelivery extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['user_id', 'event_name', 'channel', 'recipient', 'status', 'deduplication_key', 'provider', 'provider_reference', 'content_snapshot', 'scheduled_at', 'sent_at', 'delivered_at', 'read_at'];

    protected $casts = ['content_snapshot' => 'array', 'scheduled_at' => 'datetime', 'sent_at' => 'datetime', 'delivered_at' => 'datetime', 'read_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (NotificationDelivery $delivery) => $delivery->id ??= (string) Str::ulid());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
