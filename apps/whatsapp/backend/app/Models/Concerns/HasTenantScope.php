<?php

namespace App\Models\Concerns;

use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;

trait HasTenantScope
{
    protected static function bootHasTenantScope(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $ctx = app(TenantContext::class);
            $tenantId = $ctx->tenantId();

            if (!$tenantId) {
                return;
            }

            $user = auth()->user();
            if ($user && !empty($user->is_super_admin)) {
                return;
            }

            $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            $tenantId = $ctx->tenantId();

            if ($tenantId && empty($model->tenant_id)) {
                $model->tenant_id = $tenantId;
            }
        });
    }
}
