<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MarketingCampaign extends Model
{
    protected $fillable = ['name', 'slug', 'status', 'channel', 'source', 'medium', 'content', 'budget', 'starts_at', 'ends_at', 'settings', 'created_by'];
    protected $casts = ['budget' => 'decimal:2', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'settings' => 'array'];

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->public_id ??= (string) Str::ulid());
    }

    public function forms(): HasMany { return $this->hasMany(MarketingForm::class, 'campaign_id'); }
    public function regionalContents(): HasMany { return $this->hasMany(MarketingRegionalContent::class, 'campaign_id'); }
}
