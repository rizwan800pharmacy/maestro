<?php

namespace App\Models;

class DemoShipment extends TenantModel
{
    protected $table = 'demo_shipments';

    protected $fillable = [
        'tenant_id',
        'phone_e164',
        'tracking_no',
        'status',
        'last_location',
        'last_update_at',
        'eta_at',
        'progress_percent',
        'meta',
    ];

    protected $casts = [
        'last_update_at' => 'datetime',
        'eta_at' => 'datetime',
        'meta' => 'array',
    ];
}
