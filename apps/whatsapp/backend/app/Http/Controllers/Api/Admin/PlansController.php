<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademyPlan;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlansController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
    }

    private function resolveTenantContext(Request $request): array
    {
        $authUser = $request->user();
        $isSuperAdmin = (bool) ($authUser?->is_super_admin ?? false);
        $isAdmin = (bool) ($authUser?->is_admin ?? false);
        $tenantId = (int) ($authUser?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);
        $requestedTenantId = (int) $request->input('tenant_id', $request->query('tenant_id', 0));

        if (($isSuperAdmin || $isAdmin) && $requestedTenantId > 0) {
            $tenantId = $requestedTenantId;
        }

        if ($tenantId <= 0 && !$isSuperAdmin) {
            abort(422, 'Tenant context not found for current user.');
        }

        return [$tenantId, $isSuperAdmin];
    }

    private function validatePayload(Request $request, int $tenantId, ?AcademyPlan $plan = null): array
    {
        return $request->validate([
            'package_id' => [
                'nullable',
                'integer',
                Rule::exists('academy_packages', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => 'required|string|max:191',
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('academy_plans', 'code')->ignore($plan?->id)->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'description' => 'nullable|string',
            'sessions_count' => 'nullable|integer|min:0|max:999',
            'validity_days' => 'nullable|integer|min:0|max:3650',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'billing_cycle' => ['nullable', Rule::in(['one_time', 'weekly', 'monthly', 'term', 'custom'])],
            'active' => 'nullable|boolean',
            'tenant_id' => 'nullable|integer|exists:saas_tenants,id',
        ]);
    }

    public function index(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        return response()->json([
            'success' => true,
            'data' => AcademyPlan::query()
                ->with('package:id,name')
                ->when($tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        if ($tenantId <= 0) {
            abort(422, 'Company is required.');
        }
        $validated = $this->validatePayload($request, $tenantId);
        unset($validated['tenant_id']);

        $plan = AcademyPlan::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'sessions_count' => (int) ($validated['sessions_count'] ?? 0),
            'validity_days' => (int) ($validated['validity_days'] ?? 0),
            'price' => (float) ($validated['price'] ?? 0),
            'currency' => strtoupper((string) ($validated['currency'] ?? 'AED')),
            'billing_cycle' => (string) ($validated['billing_cycle'] ?? 'one_time'),
            'active' => (bool) ($validated['active'] ?? true),
        ]));

        return response()->json(['success' => true, 'data' => $plan], 201);
    }

    public function update(Request $request, AcademyPlan $academyPlan)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyPlan->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $this->validatePayload($request, $tenantId, $academyPlan);
        unset($validated['tenant_id']);
        if (array_key_exists('currency', $validated)) {
            $validated['currency'] = strtoupper((string) $validated['currency']);
        }
        $academyPlan->update($validated);

        return response()->json(['success' => true, 'data' => $academyPlan]);
    }

    public function destroy(Request $request, AcademyPlan $academyPlan)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyPlan->tenant_id !== $tenantId) {
            abort(404);
        }

        $academyPlan->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }
}
