<?php

namespace App\Models;

class CrmTag extends TenantModel
{
    protected $table = 'crm_tags';

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'color',
        'enabled',
        'sort_order',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(SaasTenant::class, 'tenant_id');
    }
}
