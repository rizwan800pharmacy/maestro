<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademyBooking;
use App\Models\ClassSessionRosterEntry;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingsController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext)
    {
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
            'lead_id' => ['nullable', 'integer', Rule::exists('crm_leads', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'sale_id' => ['nullable', 'integer', Rule::exists('academy_sales', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'package_id' => ['nullable', 'integer', Rule::exists('academy_packages', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'plan_id' => ['nullable', 'integer', Rule::exists('academy_plans', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'class_session_id' => ['nullable', 'integer', Rule::exists('class_sessions', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'assigned_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'student_name' => 'required|string|max:191',
            'student_phone' => 'nullable|string|max:50',
            'age' => 'nullable|integer|min:0|max:120',
            'guardian_name' => 'nullable|string|max:191',
            'guardian_phone' => 'nullable|string|max:50',
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'attended', 'no_show', 'cancelled'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid', 'refunded'])],
            'booking_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);
    }

    public function index(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        $bookings = AcademyBooking::query()
            ->with([
                'lead:id,title',
                'contact:id,name,phone_e164',
                'sale:id,final_amount,currency,status',
                'package:id,name',
                'plan:id,name',
                'classSession:id,class_title,session_date,start_time,location,emirate',
                'assignedUser:id,name',
            ])
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->orderByRaw("CASE WHEN status IN ('pending', 'confirmed') THEN 0 ELSE 1 END")
            ->orderBy('booking_date')
            ->orderByDesc('created_at')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function store(Request $request)
    {
        [$tenantId] = $this->resolveTenantContext($request);
        $validated = $this->validatePayload($request, $tenantId);

        $booking = AcademyBooking::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'status' => (string) ($validated['status'] ?? 'pending'),
            'payment_status' => (string) ($validated['payment_status'] ?? 'unpaid'),
        ]));

        $this->syncRosterEntry($booking);

        return response()->json(['success' => true, 'data' => $booking], 201);
    }

    public function update(Request $request, AcademyBooking $academyBooking)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyBooking->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $this->validatePayload($request, $tenantId);
        $academyBooking->update($validated);
        $this->syncRosterEntry($academyBooking);

        return response()->json(['success' => true, 'data' => $academyBooking]);
    }

    public function destroy(Request $request, AcademyBooking $academyBooking)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $academyBooking->tenant_id !== $tenantId) {
            abort(404);
        }

        $academyBooking->delete();

        return response()->json(['success' => true, 'data' => ['ok' => true]]);
    }

    private function syncRosterEntry(AcademyBooking $booking): void
    {
        if (empty($booking->class_session_id) || $booking->status === 'cancelled') {
            return;
        }

        ClassSessionRosterEntry::updateOrCreate(
            [
                'tenant_id' => $booking->tenant_id,
                'class_session_id' => $booking->class_session_id,
                'student_name' => $booking->student_name,
            ],
            [
                'student_phone' => $booking->student_phone,
                'age' => $booking->age,
                'guardian_name' => $booking->guardian_name,
                'guardian_phone' => $booking->guardian_phone,
                'payment_status' => $booking->payment_status === 'refunded' ? 'unpaid' : $booking->payment_status,
                'payment_note' => 'Booking #' . $booking->id,
                'remarks' => $booking->notes,
            ]
        );
    }
}
