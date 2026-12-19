<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MarketingForm extends Model
{
    protected $fillable = ['name', 'slug', 'status', 'current_version', 'created_by', 'campaign_id'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->public_id ??= (string) Str::ulid());
    }

    public function versions(): HasMany
    {
        return $this->hasMany(MarketingFormVersion::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(CrmLead::class);
    }

    public function campaign()
    {
        return $this->belongsTo(MarketingCampaign::class, 'campaign_id');
    }
}
