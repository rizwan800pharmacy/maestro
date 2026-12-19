<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasTenant extends Model
{
    protected $table = 'saas_tenants';
    protected $connection = 'mysql';

    protected $fillable = [
        'slug',
        'name',
        'status',
        'is_default',
        'is_inbound_default',
        'inbound_route_priority',
        'inbound_keywords_text',
        'timezone',
        'locale',
        'db_mode',
        'db_host',
        'db_port',
        'db_name',
        'db_user',
        'db_password_enc',
        'db_options',
        'wa_access_token',
        'wa_phone_number_id',
        'wa_app_secret',
        'wa_verify_token',
        'wa_business_account_id',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_inbound_default' => 'boolean',
        'inbound_route_priority' => 'integer',
        'db_options' => 'array',
    ];

    protected $hidden = [
        'wa_access_token',
        'wa_app_secret',
        'wa_verify_token',
        'db_password_enc',
    ];

    public function subscriptions()
    {
        return $this->hasMany(SaasTenantSubscription::class, 'tenant_id');
    }

    public function featureOverrides()
    {
        return $this->hasMany(SaasTenantFeatureOverride::class, 'tenant_id');
    }

    public function aiSetting()
    {
        return $this->hasOne(AiSetting::class, 'tenant_id');
    }

    public function callSetting()
    {
        return $this->hasOne(CallSetting::class, 'tenant_id');
    }
}
