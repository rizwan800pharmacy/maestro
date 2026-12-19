<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SaasTenant;
use App\Models\SaasTenantSubscription;
use App\Services\Auth\PermissionService;
use App\Services\FeatureGate;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FeatureGate $featureGate,
        private readonly PermissionService $permissionService
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $tenantId = (int) ($user?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);

        $tenant = $this->tenantContext->tenant();
        // Always prefer authenticated user's tenant when available.
        // Middleware may still hold a default tenant in shared-domain flows.
        if ($tenantId > 0 && ((int) ($tenant?->id ?? 0) !== $tenantId)) {
            $tenant = SaasTenant::query()->find($tenantId);
        } elseif (!$tenant && $tenantId > 0) {
            $tenant = SaasTenant::query()->find($tenantId);
        }

        $activeSubscription = null;
        if ($tenantId > 0) {
            $activeSubscription = SaasTenantSubscription::query()
                ->with('plan:id,code,name,price_monthly')
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->orderByDesc('starts_at')
                ->first();
        }

        return response()->json([
            'tenant' => $tenant ? [
                'id' => $tenant->id,
                'slug' => $tenant->slug,
                'name' => $tenant->name,
                'status' => $tenant->status,
                'timezone' => $tenant->timezone,
                'locale' => $tenant->locale,
                'db_mode' => $tenant->db_mode,
            ] : null,
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'tenant_id' => $user->tenant_id,
                'is_admin' => $user->is_admin ?? false,
            ] : null,
            'subscription' => $activeSubscription ? [
                'status' => $activeSubscription->status,
                'starts_at' => optional($activeSubscription->starts_at)?->toIso8601String(),
                'ends_at' => optional($activeSubscription->ends_at)?->toIso8601String(),
                'plan' => $activeSubscription->plan ? [
                    'id' => $activeSubscription->plan->id,
                    'code' => $activeSubscription->plan->code,
                    'name' => $activeSubscription->plan->name,
                    'price_monthly' => $activeSubscription->plan->price_monthly,
                ] : null,
            ] : null,
            'enabled_features' => $tenantId > 0 ? $this->featureGate->enabledFeatures($tenantId) : [],
            'permissions' => $this->permissionService->permissionsForUser($user),
        ]);
    }
}
