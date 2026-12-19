<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademyPayment;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentsController extends Controller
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
            'sale_id' => [
                'nullable',
                'integer',
                Rule::exists('academy_sales', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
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
            'class_session_id' => [
                'nullable',
                'integer',
                Rule::exists('class_sessions', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'received_by_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId)),
            ],
            'amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'status' => ['nullable', Rule::in(['pending', 'partial', 'paid', 'failed', 'refunded', 'cancelled'])],
            'method' => ['nullable', Rule::in(['manual', 'cash', 'bank_transfer', 'card', 'payment_link', 'tabby', 'tamara', 'other'])],
            'reference_no' => 'nullable|string|max:191',
            'due_date' => 'nullable|date',
            'received_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
    }

    public function index(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        $payments = AcademyPayment::query()
            ->with([
                'sale:id,lead_id,package_id,course_id,final_amount,currency,status',
                'sale.package:id,name',
                'sale.course:id,name',
                'lead:id,title',
                'contact:id,name,phone_e164',
                'classSession:id,class_title,session_date,location,emirate',
                'receivedBy:id,name',
            ])
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->orderByRaw("CASE WHEN status IN ('pending', 'partial') THEN 0 ELSE 1 END")
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json(['success' => true, 'data' => $payments]);
    }

    public function store(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        $validated = $this->validatePayload($request, $tenantId);

        $payment = AcademyPayment::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'amount' => (float) ($validated['amount'] ?? 0),
            'currency' => strtoupper((string) ($validated['currency'] ?? 'AED')),
            'status' => (string) ($validated['status'] ?? 'pending'),
            'method' => (string) ($validated['method'] ?? 'manual'),
        ]));

        return response()->json(['success' => true, 'data' => $payment], 201);
    }

    public function update(Request $request, AcademyPayment $academyPayment)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyPayment->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $this->validatePayload($request, $tenantId);
        if (array_key_exists('currency', $validated)) {
            $validated['currency'] = strtoupper((string) $validated['currency']);
        }

        $academyPayment->update($validated);

        return response()->json(['success' => true, 'data' => $academyPayment]);
    }

    public function destroy(Request $request, AcademyPayment $academyPayment)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyPayment->tenant_id !== $tenantId) {
            abort(404);
        }

        $academyPayment->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }
}
