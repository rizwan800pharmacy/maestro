<?php

namespace App\Models;

class CallRecord extends TenantModel
{
    protected $table = 'call_records';
    protected $connection = 'mysql';

    protected $fillable = [
        'tenant_id',
        'conversation_id',
        'contact_id',
        'agent_id',
        'provider',
        'provider_call_id',
        'direction',
        'status',
        'from_number',
        'to_number',
        'started_at',
        'answered_at',
        'ended_at',
        'duration_seconds',
        'hangup_reason',
        'disposition',
        'recording_id',
        'recording_url',
        'recording_status',
        'recording_duration_seconds',
        'meta_json',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'answered_at' => 'datetime',
        'ended_at' => 'datetime',
        'duration_seconds' => 'integer',
        'recording_duration_seconds' => 'integer',
        'meta_json' => 'array',
    ];
}

