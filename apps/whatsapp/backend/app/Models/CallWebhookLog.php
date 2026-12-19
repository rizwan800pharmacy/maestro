<?php

namespace App\Models;

class CallWebhookLog extends TenantModel
{
    protected $table = 'call_webhook_logs';
    protected $connection = 'mysql';

    protected $fillable = [
        'tenant_id',
        'provider',
        'event_key',
        'headers_json',
        'payload_json',
        'payload_hash',
        'received_at',
        'processed_at',
        'process_status',
        'process_error',
    ];

    protected $casts = [
        'headers_json' => 'array',
        'payload_json' => 'array',
        'received_at' => 'datetime',
        'processed_at' => 'datetime',
    ];
}

