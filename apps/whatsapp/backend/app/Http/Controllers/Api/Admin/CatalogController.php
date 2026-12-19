<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademyCourse;
use App\Models\AcademyPackage;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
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

    private function tenantScope(int $tenantId, bool $isSuperAdmin)
    {
        return function ($query) use ($tenantId, $isSuperAdmin) {
            return $query->when(!$isSuperAdmin && $tenantId > 0, fn ($inner) => $inner->where('tenant_id', $tenantId));
        };
    }

    public function courses(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        return response()->json([
            'success' => true,
            'data' => AcademyCourse::query()
                ->when($tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeCourse(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        if ($tenantId <= 0) {
            abort(422, 'Company is required.');
        }
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('academy_courses', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'category' => 'nullable|string|max:100',
            'level' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'capacity' => 'nullable|integer|min:0|max:500',
            'default_location' => 'nullable|string|max:191',
            'default_emirate' => 'nullable|string|max:100',
            'active' => 'nullable|boolean',
            'tenant_id' => 'nullable|integer|exists:saas_tenants,id',
        ]);
        unset($validated['tenant_id']);

        $course = AcademyCourse::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'active' => (bool) ($validated['active'] ?? true),
            'duration_minutes' => (int) ($validated['duration_minutes'] ?? 0),
            'capacity' => (int) ($validated['capacity'] ?? 0),
        ]));

        return response()->json(['success' => true, 'data' => $course], 201);
    }

    public function updateCourse(Request $request, AcademyCourse $academyCourse)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyCourse->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:191',
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('academy_courses', 'code')->ignore($academyCourse->id)->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'category' => 'nullable|string|max:100',
            'level' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'capacity' => 'nullable|integer|min:0|max:500',
            'default_location' => 'nullable|string|max:191',
            'default_emirate' => 'nullable|string|max:100',
            'active' => 'nullable|boolean',
            'tenant_id' => 'nullable|integer|exists:saas_tenants,id',
        ]);
        unset($validated['tenant_id']);

        $academyCourse->update($validated);

        return response()->json(['success' => true, 'data' => $academyCourse]);
    }

    public function destroyCourse(Request $request, AcademyCourse $academyCourse)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyCourse->tenant_id !== $tenantId) {
            abort(404);
        }

        $academyCourse->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }

    public function packages(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        return response()->json([
            'success' => true,
            'data' => AcademyPackage::query()
                ->with('course:id,name')
                ->when($tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storePackage(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        if ($tenantId <= 0) {
            abort(422, 'Company is required.');
        }
        $validated = $request->validate([
            'course_id' => [
                'nullable',
                'integer',
                Rule::exists('academy_courses', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => 'required|string|max:191',
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('academy_packages', 'code')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'capacity' => 'nullable|integer|min:0|max:500',
            'location' => 'nullable|string|max:191',
            'emirate' => 'nullable|string|max:100',
            'venue_type' => 'nullable|string|max:100',
            'meeting_point' => 'nullable|string|max:191',
            'terms_and_conditions' => 'nullable|string',
            'whatsapp_cta_text' => 'nullable|string|max:191',
            'image_path' => 'nullable|string|max:255',
            'active' => 'nullable|boolean',
            'tenant_id' => 'nullable|integer|exists:saas_tenants,id',
        ]);
        unset($validated['tenant_id']);

        $package = AcademyPackage::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'active' => (bool) ($validated['active'] ?? true),
            'price' => (float) ($validated['price'] ?? 0),
            'duration_minutes' => (int) ($validated['duration_minutes'] ?? 0),
            'capacity' => (int) ($validated['capacity'] ?? 0),
            'currency' => strtoupper((string) ($validated['currency'] ?? 'AED')),
        ]));

        return response()->json(['success' => true, 'data' => $package], 201);
    }

    public function updatePackage(Request $request, AcademyPackage $academyPackage)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyPackage->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $request->validate([
            'course_id' => [
                'nullable',
                'integer',
                Rule::exists('academy_courses', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'name' => 'sometimes|required|string|max:191',
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('academy_packages', 'code')->ignore($academyPackage->id)->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'duration_minutes' => 'nullable|integer|min:0|max:1440',
            'capacity' => 'nullable|integer|min:0|max:500',
            'location' => 'nullable|string|max:191',
            'emirate' => 'nullable|string|max:100',
            'venue_type' => 'nullable|string|max:100',
            'meeting_point' => 'nullable|string|max:191',
            'terms_and_conditions' => 'nullable|string',
            'whatsapp_cta_text' => 'nullable|string|max:191',
            'image_path' => 'nullable|string|max:255',
            'active' => 'nullable|boolean',
            'tenant_id' => 'nullable|integer|exists:saas_tenants,id',
        ]);
        unset($validated['tenant_id']);

        if (array_key_exists('currency', $validated)) {
            $validated['currency'] = strtoupper((string) $validated['currency']);
        }

        $academyPackage->update($validated);

        return response()->json(['success' => true, 'data' => $academyPackage]);
    }

    public function destroyPackage(Request $request, AcademyPackage $academyPackage)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyPackage->tenant_id !== $tenantId) {
            abort(404);
        }

        $academyPackage->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }
}
