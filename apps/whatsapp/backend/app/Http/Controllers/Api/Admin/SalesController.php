<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademyCourse;
use App\Models\AcademyPackage;
use App\Models\AcademySale;
use App\Models\CrmLead;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalesController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext
    ) {
    }

    private function resolveTenantContext(Request $request): array
    {
        $authUser = $request->user();
        $isSuperAdmin = (bool) ($authUser?->is_super_admin ?? false);
        $tenantId = (int) ($authUser?->tenant_id ?: $this->tenantContext->tenantId() ?: 0);

        if ($tenantId <= 0 && !$isSuperAdmin) {
            abort(422, 'Tenant context not found for current user.');
        }

        return [$tenantId, $isSuperAdmin];
    }

    private function validatePayload(Request $request, int $tenantId): array
    {
        return $request->validate([
            'lead_id' => [
                'nullable',
                'integer',
                Rule::exists('crm_leads', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'contact_id' => [
                'nullable',
                'integer',
                Rule::exists('contacts', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'course_id' => [
                'nullable',
                'integer',
                Rule::exists('academy_courses', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'package_id' => [
                'nullable',
                'integer',
                Rule::exists('academy_packages', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'salesperson_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'stage' => ['nullable', Rule::in(['new', 'qualified', 'proposed', 'quoted', 'booked', 'won', 'lost', 'cancelled'])],
            'status' => ['nullable', Rule::in(['open', 'won', 'lost', 'cancelled'])],
            'quoted_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'final_amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'quoted_at' => 'nullable|date',
            'closed_at' => 'nullable|date',
            'close_reason' => 'nullable|string|max:191',
            'notes' => 'nullable|string',
        ]);
    }

    public function index(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        $sales = AcademySale::query()
            ->with(['course:id,name', 'package:id,name', 'salesperson:id,name', 'lead:id,title', 'contact:id,name,phone_e164'])
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->orderByDesc('created_at')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json(['success' => true, 'data' => $sales]);
    }

    public function store(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        $validated = $this->validatePayload($request, $tenantId);

        $sale = AcademySale::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'quoted_amount' => (float) ($validated['quoted_amount'] ?? 0),
            'discount_amount' => (float) ($validated['discount_amount'] ?? 0),
            'final_amount' => (float) ($validated['final_amount'] ?? 0),
            'currency' => strtoupper((string) ($validated['currency'] ?? 'AED')),
            'stage' => (string) ($validated['stage'] ?? 'new'),
            'status' => (string) ($validated['status'] ?? 'open'),
        ]));

        return response()->json(['success' => true, 'data' => $sale], 201);
    }

    public function update(Request $request, AcademySale $academySale)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academySale->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $this->validatePayload($request, $tenantId);
        $academySale->update($validated);

        return response()->json(['success' => true, 'data' => $academySale]);
    }

    public function destroy(Request $request, AcademySale $academySale)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academySale->tenant_id !== $tenantId) {
            abort(404);
        }

        $academySale->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }
}
