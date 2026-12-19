<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OtpChallenge extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['purpose', 'channel', 'identifier', 'code_hash', 'payload', 'attempts', 'expires_at', 'consumed_at'];

    protected $casts = ['payload' => 'array', 'expires_at' => 'datetime', 'consumed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (OtpChallenge $challenge) => $challenge->id ??= (string) Str::ulid());
    }
}
