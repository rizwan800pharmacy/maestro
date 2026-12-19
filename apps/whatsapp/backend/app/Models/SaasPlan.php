<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasPlan extends Model
{
    protected $table = 'saas_plans';
    protected $connection = 'mysql';

    protected $fillable = [
        'code',
        'name',
        'price_monthly',
        'is_active',
        'limits_json',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'limits_json' => 'array',
        'price_monthly' => 'decimal:2',
    ];

    public function features()
    {
        return $this->hasMany(SaasPlanFeature::class, 'plan_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(SaasTenantSubscription::class, 'plan_id');
    }
}
