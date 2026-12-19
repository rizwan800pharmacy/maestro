<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DeviceInstallation extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['user_id', 'installation_id', 'platform', 'push_token', 'token_hash', 'app_version', 'build_number', 'locale', 'timezone', 'last_seen_at', 'revoked_at'];
    protected $casts = ['last_seen_at' => 'datetime', 'revoked_at' => 'datetime'];
    protected static function booted(): void { static::creating(fn (self $model) => $model->id ??= (string) Str::ulid()); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
