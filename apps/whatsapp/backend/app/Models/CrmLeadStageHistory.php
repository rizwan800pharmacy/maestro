<?php

namespace App\Models;

class CrmLeadStageHistory extends TenantModel
{
    protected $table = 'crm_lead_stage_history';

    protected $fillable = [
        'tenant_id',
        'lead_id',
        'from_stage_id',
        'to_stage_id',
        'changed_by',
        'changed_at',
        'reason',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];
}
