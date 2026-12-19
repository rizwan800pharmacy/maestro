<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;

class AiSetting extends TenantModel
{
    protected $table = 'ai_settings';
    protected $connection = 'mysql';

    protected $fillable = [
        'tenant_id',
        'enabled',
        'provider',
        'model',
        'endpoint_url',
        'api_key_enc',
        'confidence_threshold',
        'handoff_on_low_confidence',
        'max_auto_replies',
        'system_prompt',
        'business_context',
        'allowed_topics',
        'blocked_topics',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'handoff_on_low_confidence' => 'boolean',
        'confidence_threshold' => 'float',
        'max_auto_replies' => 'integer',
        'allowed_topics' => 'array',
        'blocked_topics' => 'array',
    ];

    protected $hidden = [
        'api_key_enc',
    ];

    public function tenant()
    {
        return $this->belongsTo(SaasTenant::class, 'tenant_id');
    }

    public function apiKey(): ?string
    {
        if (empty($this->api_key_enc)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->api_key_enc);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function provider(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ?: 'internal',
        );
    }
}

