<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityAuthorizationCode extends Model
{
    protected $fillable = ['code_hash', 'identity_client_id', 'user_id', 'organization_id', 'redirect_uri', 'scopes', 'expires_at', 'consumed_at'];

    protected $casts = ['scopes' => 'array', 'expires_at' => 'datetime', 'consumed_at' => 'datetime'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(IdentityClient::class, 'identity_client_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
