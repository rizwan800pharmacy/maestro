<?php

namespace App\Models;

use App\Models\Concerns\HasTenantScope;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

abstract class TenantModel extends Model
{
    use HasTenantScope;

    public function getConnectionName()
    {
        $ctx = app(TenantContext::class);
        if ($ctx->isDedicatedMode()) {
            return 'tenant';
        }

        return parent::getConnectionName();
    }
}
