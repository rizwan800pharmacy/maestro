<?php

namespace App\Models;

class CrmOrderImportRow extends TenantModel
{
    protected $table = 'crm_order_import_rows';

    protected $fillable = [
        'tenant_id',
        'source_system',
        'idempotency_key',
        'external_order_id',
        'status',
        'error_message',
        'raw_payload',
        'normalized_payload',
        'processed_at',
    ];

    protected $casts = [
        'raw_payload' => 'array',
        'normalized_payload' => 'array',
        'processed_at' => 'datetime',
    ];
}

