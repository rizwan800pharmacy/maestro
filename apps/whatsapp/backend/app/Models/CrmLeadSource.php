<?php

namespace App\Models;

class CrmLeadSource extends TenantModel
{
    protected $table = 'crm_lead_sources';

    protected $fillable = [
        'tenant_id',
        'name',
        'type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
