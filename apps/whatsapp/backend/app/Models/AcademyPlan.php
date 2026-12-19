<?php

namespace App\Models;

class AcademyPlan extends TenantModel
{
    protected $table = 'academy_plans';

    protected $fillable = [
        'tenant_id',
        'package_id',
        'name',
        'code',
        'description',
        'sessions_count',
        'validity_days',
        'price',
        'currency',
        'billing_cycle',
        'active',
    ];

    protected $casts = [
        'sessions_count' => 'integer',
        'validity_days' => 'integer',
        'price' => 'decimal:2',
        'active' => 'boolean',
    ];

    public function package()
    {
        return $this->belongsTo(AcademyPackage::class, 'package_id');
    }
}
