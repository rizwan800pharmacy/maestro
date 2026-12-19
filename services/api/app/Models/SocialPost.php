<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SocialPost extends Model
{
    protected $fillable = ['page_id', 'title', 'status', 'scheduled_at', 'created_by', 'approved_by', 'approved_at', 'published_at', 'whatsapp_cta_enabled', 'whatsapp_cta_label', 'whatsapp_cta_message', 'whatsapp_cta_phone', 'options_configured', 'regional_content_id'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'approved_at' => 'datetime', 'published_at' => 'datetime', 'whatsapp_cta_enabled' => 'boolean', 'options_configured' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->public_id ??= (string) Str::ulid());
    }

    public function variants(): HasMany
    {
        return $this->hasMany(SocialPostVariant::class);
    }

    public function visits(): HasMany { return $this->hasMany(SocialPostVisit::class); }
    public function regionalContent() { return $this->belongsTo(MarketingRegionalContent::class, 'regional_content_id'); }
}
