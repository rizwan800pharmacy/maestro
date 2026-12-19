<?php

namespace App\Models;

class CrmLeadAttribution extends TenantModel
{
    protected $table = 'crm_lead_attributions';

    protected $fillable = [
        'tenant_id',
        'lead_id',
        'contact_id',
        'tracking_token',
        'source_channel',
        'source_platform',
        'campaign',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content',
        'gclid',
        'fbclid',
        'landing_url',
        'referrer_url',
        'whatsapp_prefill',
        'raw_payload_json',
    ];

    protected $casts = [
        'raw_payload_json' => 'array',
    ];

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }
}
