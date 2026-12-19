<?php

namespace App\Services\Tenancy;

use App\Models\SaasTenant;

class TenantContext
{
    private ?SaasTenant $tenant = null;
    private ?int $tenantId = null;
    private bool $dedicatedMode = false;

    public function setTenant(?SaasTenant $tenant): void
    {
        $this->tenant = $tenant;
        $this->tenantId = $tenant?->id;
        $this->dedicatedMode = (bool) ($tenant && $tenant->db_mode === 'dedicated');
    }

    public function tenant(): ?SaasTenant
    {
        return $this->tenant;
    }

    public function tenantId(): ?int
    {
        return $this->tenantId;
    }

    public function hasTenant(): bool
    {
        return $this->tenantId !== null;
    }

    public function isDedicatedMode(): bool
    {
        return $this->dedicatedMode;
    }
}
