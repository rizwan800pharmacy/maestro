<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;

class CallSetting extends TenantModel
{
    protected $table = 'call_settings';
    protected $connection = 'mysql';

    protected $fillable = [
        'tenant_id',
        'enabled',
        'provider',
        'aircall_account_id',
        'aircall_number_id',
        'api_base_url',
        'api_token_enc',
        'webhook_secret_enc',
        'settings_json',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'settings_json' => 'array',
    ];

    protected $hidden = [
        'api_token_enc',
        'webhook_secret_enc',
    ];

    public function tenant()
    {
        return $this->belongsTo(SaasTenant::class, 'tenant_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function apiToken(): ?string
    {
        if (empty($this->api_token_enc)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->api_token_enc);
        } catch (\Throwable) {
            return null;
        }
    }

    public function webhookSecret(): ?string
    {
        if (empty($this->webhook_secret_enc)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->webhook_secret_enc);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function provider(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ?: 'aircall',
        );
    }
}
