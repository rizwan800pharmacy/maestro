<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CrmLead extends Model
{
    protected $fillable = ['maestro_customer_account_id', 'integration_key', 'marketing_form_id', 'marketing_form_version_id', 'status', 'name', 'email', 'phone', 'company', 'message', 'data', 'attribution', 'consent_text', 'consented_at', 'ip_hash', 'user_agent_hash'];

    protected $casts = ['data' => 'array', 'attribution' => 'array', 'consented_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->public_id ??= (string) Str::ulid());
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(MarketingForm::class, 'marketing_form_id');
    }
}
