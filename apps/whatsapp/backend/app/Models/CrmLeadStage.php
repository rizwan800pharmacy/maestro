<?php

namespace App\Models;

class CrmLeadStage extends TenantModel
{
    protected $table = 'crm_lead_stages';

    protected $fillable = [
        'tenant_id',
        'name',
        'position',
        'is_won',
        'is_lost',
    ];

    protected $casts = [
        'position' => 'integer',
        'is_won' => 'boolean',
        'is_lost' => 'boolean',
    ];
}
