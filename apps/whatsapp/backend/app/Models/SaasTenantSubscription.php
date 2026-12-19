<?php

namespace App\Models;

use App\Services\FeatureGate;
use Illuminate\Database\Eloquent\Model;

class SaasTenantSubscription extends Model
{
    protected $table = 'saas_tenant_subscriptions';
    protected $connection = 'mysql';

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'starts_at',
        'ends_at',
        'billing_meta_json',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'billing_meta_json' => 'array',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $model): void {
            app(FeatureGate::class)->invalidateTenantCache((int) $model->tenant_id);
        });

        static::deleted(function (self $model): void {
            app(FeatureGate::class)->invalidateTenantCache((int) $model->tenant_id);
        });
    }

    public function tenant()
    {
        return $this->belongsTo(SaasTenant::class, 'tenant_id');
    }

    public function plan()
    {
        return $this->belongsTo(SaasPlan::class, 'plan_id');
    }
}
