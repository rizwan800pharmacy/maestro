<?php

namespace App\Http\Middleware;

use App\Models\SaasTenant;
use App\Services\Tenancy\TenantContext;
use App\Services\Tenancy\TenantDatabaseManager;
use Closure;
use Illuminate\Http\Request;

class ResolveTenantContext
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TenantDatabaseManager $tenantDatabaseManager
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $tenant = $this->resolveTenant($request);
        if ($tenant) {
            $this->tenantContext->setTenant($tenant);
            $this->tenantDatabaseManager->configureForTenant($tenant);
        }

        return $next($request);
    }

    private function resolveTenant(Request $request): ?SaasTenant
    {
        $user = $request->user();
        if (!$user) {
            // Best effort fallback in case auth middleware has not populated request user yet.
            $user = auth()->user();
        }
        if ($user && !empty($user->tenant_id)) {
            return SaasTenant::query()->find($user->tenant_id);
        }

        $tenantIdHeader = $request->header('X-Tenant-Id');
        if ($tenantIdHeader && ctype_digit((string) $tenantIdHeader)) {
            $tenant = SaasTenant::query()->find((int) $tenantIdHeader);
            if ($tenant) {
                return $tenant;
            }
        }

        $tenantSlugHeader = trim((string) $request->header('X-Tenant-Slug'));
        if ($tenantSlugHeader !== '') {
            $tenant = SaasTenant::query()->where('slug', $tenantSlugHeader)->first();
            if ($tenant) {
                return $tenant;
            }
        }

        $host = $request->getHost();
        $parts = explode('.', $host);
        if (count($parts) >= 3) {
            $slug = $parts[0];
            $tenant = SaasTenant::query()->where('slug', $slug)->first();
            if ($tenant) {
                return $tenant;
            }
        }

        // For API requests, avoid forcing default tenant when context is unknown.
        // This prevents false tenant scoping and confusing 404s.
        if ($request->is('api/*')) {
            return null;
        }

        return SaasTenant::query()
            ->where('is_default', true)
            ->orWhere('slug', 'default')
            ->orderByDesc('is_default')
            ->first();
    }
}
