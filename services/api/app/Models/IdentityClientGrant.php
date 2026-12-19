<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityClientGrant extends Model
{
    protected $fillable = ['identity_client_id', 'user_id', 'organization_id', 'status', 'scopes'];

    protected $casts = ['scopes' => 'array'];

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
