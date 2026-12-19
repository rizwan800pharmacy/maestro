<?php

namespace App\Models;

class CrmTimelineEvent extends TenantModel
{
    protected $table = 'crm_timeline_events';

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'type',
        'payload_json',
        'occurred_at',
        'created_by',
    ];

    protected $casts = [
        'payload_json' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
