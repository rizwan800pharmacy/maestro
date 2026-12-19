<?php

namespace App\Models;

class DemoVehicle extends TenantModel
{
    protected $table = 'demo_vehicles';

    protected $fillable = [
        'tenant_id',
        'phone_e164',
        'plate_number',
        'speed_kmh',
        'location_text',
        'last_signal_at',
        'status',
        'meta',
    ];

    protected $casts = [
        'last_signal_at' => 'datetime',
        'meta' => 'array',
    ];
}
