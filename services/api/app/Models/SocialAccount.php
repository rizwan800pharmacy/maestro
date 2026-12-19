<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SocialAccount extends Model
{
    protected $fillable = ['provider', 'name', 'provider_account_id', 'credential_reference', 'status', 'created_by', 'oauth_access_token', 'oauth_token_expires_at', 'market_codes', 'is_global', 'default_language', 'default_currency', 'default_timezone'];

    protected $hidden = ['oauth_access_token'];
    protected $casts = ['oauth_access_token' => 'encrypted', 'oauth_token_expires_at' => 'datetime', 'market_codes' => 'array', 'is_global' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->public_id ??= (string) Str::ulid());
    }
}
