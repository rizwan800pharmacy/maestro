<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPostVariant extends Model
{
    protected $fillable = ['social_post_id', 'social_account_id', 'body', 'link_url', 'media_asset_id', 'provider_post_id', 'status', 'metrics', 'regional_targeting', 'instagram_global_acknowledged', 'instagram_container_id'];

    protected function casts(): array
    {
        return ['metrics' => 'array', 'regional_targeting' => 'array', 'instagram_global_acknowledged' => 'boolean'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(SocialPost::class, 'social_post_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }
}
