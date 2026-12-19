<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MarketingPost extends Model
{
    protected $fillable = ['campaign_id', 'template_id', 'title', 'channel', 'body', 'subject', 'media', 'scheduled_at', 'status', 'created_by'];
    protected function casts(): array { return ['media' => 'array', 'scheduled_at' => 'datetime']; }
    protected static function booted(): void { static::creating(fn (self $model) => $model->public_id ??= (string) Str::ulid()); }
    public function campaign() { return $this->belongsTo(MarketingCampaign::class, 'campaign_id'); }
    public function template() { return $this->belongsTo(MarketingTemplate::class, 'template_id'); }
}
