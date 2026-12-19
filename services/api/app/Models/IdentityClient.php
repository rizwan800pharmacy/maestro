<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class IdentityClient extends Model
{
    protected $fillable = ['key', 'name', 'secret_hash', 'redirect_uris', 'scopes', 'active'];

    protected $hidden = ['secret_hash'];

    protected $casts = ['redirect_uris' => 'array', 'scopes' => 'array', 'active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (IdentityClient $client) => $client->public_id ??= (string) Str::ulid());
    }

    public function grants(): HasMany
    {
        return $this->hasMany(IdentityClientGrant::class);
    }
}
