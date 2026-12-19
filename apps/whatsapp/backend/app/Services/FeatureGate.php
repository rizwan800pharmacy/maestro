<?php

namespace App\Services;

use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FeatureGate
{
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    public function isEnabled(string $featureKey, ?int $tenantId = null): bool
    {
        $resolvedTenantId = $this->resolveTenantId($tenantId);
        if (!$resolvedTenantId) {
            return false;
        }

        return in_array($featureKey, $this->enabledFeatures($resolvedTenantId), true);
    }

    public function enabledFeatures(?int $tenantId = null): array
    {
        $resolvedTenantId = $this->resolveTenantId($tenantId);
        if (!$resolvedTenantId) {
            return [];
        }

        return Cache::remember(
            $this->cacheKey($resolvedTenantId),
            now()->addSeconds(self::CACHE_TTL_SECONDS),
            function () use ($resolvedTenantId): array {
                $subscription = $this->activeSubscription($resolvedTenantId);
                $enabled = [];

                if ($subscription) {
                    $enabled = DB::connection('mysql')
                        ->table('saas_plan_features')
                        ->where('plan_id', $subscription->plan_id)
                        ->where('enabled', true)
                        ->pluck('feature_key')
                        ->all();
                }

                $overrides = DB::connection('mysql')
                    ->table('saas_tenant_feature_overrides')
                    ->where('tenant_id', $resolvedTenantId)
                    ->pluck('enabled', 'feature_key')
                    ->all();

                $enabledMap = array_fill_keys($enabled, true);
                foreach ($overrides as $featureKey => $isEnabled) {
                    if ($isEnabled) {
                        $enabledMap[$featureKey] = true;
                    } else {
                        unset($enabledMap[$featureKey]);
                    }
                }

                $features = array_keys($enabledMap);
                sort($features);

                return $features;
            }
        );
    }

    public function invalidateTenantCache(int $tenantId): void
    {
        Cache::forget($this->cacheKey($tenantId));
    }

    private function resolveTenantId(?int $tenantId = null): ?int
    {
        $resolvedTenantId = $tenantId ?: $this->tenantContext->tenantId();
        if (!$resolvedTenantId) {
            return null;
        }

        return (int) $resolvedTenantId;
    }

    private function activeSubscription(int $tenantId): ?object
    {
        $now = now();

        return DB::connection('mysql')
            ->table('saas_tenant_subscriptions')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->where(function ($query) use ($now) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->first();
    }

    private function cacheKey(int $tenantId): string
    {
        return "feature_gate:tenant:{$tenantId}:enabled_features";
    }
}
