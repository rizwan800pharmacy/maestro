<?php

namespace App\Models;

use App\Services\FeatureGate;
use Illuminate\Database\Eloquent\Model;

class SaasTenantFeatureOverride extends Model
{
    protected $table = 'saas_tenant_feature_overrides';
    protected $connection = 'mysql';

    public const UPDATED_AT = 'updated_at';
    public const CREATED_AT = 'created_at';

    protected $fillable = [
        'tenant_id',
        'feature_key',
        'enabled',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $ownerId = auth('owner')->id();
            if ($ownerId) {
                $model->updated_by = $ownerId;
            }
        });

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

    public function updatedByOwnerUser()
    {
        return $this->belongsTo(OwnerUser::class, 'updated_by');
    }
}
