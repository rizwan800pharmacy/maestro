<?php

namespace App\Models;

class CrmOrder extends TenantModel
{
    protected $table = 'crm_orders';

    protected $fillable = [
        'tenant_id',
        'contact_id',
        'source_system',
        'external_order_id',
        'order_no',
        'status',
        'currency',
        'total_amount',
        'placed_at',
        'payload_json',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'placed_at' => 'datetime',
        'payload_json' => 'array',
    ];

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }
}

