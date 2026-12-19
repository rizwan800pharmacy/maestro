<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\ClassSessionRosterEntry;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassSessionsController extends Controller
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

    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'class_title' => 'required|string|max:191',
            'subject' => 'nullable|string|max:191',
            'duration_minutes' => 'required|integer|min:0|max:1440',
            'session_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'location' => 'nullable|string|max:191',
            'emirate' => 'nullable|string|max:100',
            'staff_label' => 'nullable|string|max:191',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'recurrence_rule' => 'nullable|string|max:191',
            'recurrence_end_date' => 'nullable|date',
            'capacity' => 'nullable|integer|min:0|max:500',
            'status' => ['nullable', Rule::in(['draft', 'scheduled', 'completed', 'cancelled'])],
            'notes' => 'nullable|string',
            'roster' => 'nullable|array',
            'roster.*.student_name' => 'nullable|string|max:191',
            'roster.*.student_phone' => 'nullable|string|max:50',
            'roster.*.age' => 'nullable|integer|min:0|max:120',
            'roster.*.guardian_name' => 'nullable|string|max:191',
            'roster.*.guardian_phone' => 'nullable|string|max:50',
            'roster.*.social_media_flag' => 'nullable|boolean',
            'roster.*.payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
            'roster.*.payment_note' => 'nullable|string|max:191',
            'roster.*.remarks' => 'nullable|string',
            'roster.*.sort_order' => 'nullable|integer|min:0|max:9999',
        ]);
    }

    private function syncRoster(ClassSession $session, array $roster = []): void
    {
        $session->rosterEntries()->delete();

        foreach (array_values($roster) as $index => $row) {
            if (empty(trim((string) ($row['student_name'] ?? '')))) {
                continue;
            }

            ClassSessionRosterEntry::create([
                'tenant_id' => $session->tenant_id,
                'class_session_id' => $session->id,
                'student_name' => trim((string) $row['student_name']),
                'student_phone' => $row['student_phone'] ?? null,
                'age' => $row['age'] ?? null,
                'guardian_name' => $row['guardian_name'] ?? null,
                'guardian_phone' => $row['guardian_phone'] ?? null,
                'social_media_flag' => (bool) ($row['social_media_flag'] ?? false),
                'payment_status' => $row['payment_status'] ?? 'unpaid',
                'payment_note' => $row['payment_note'] ?? null,
                'remarks' => $row['remarks'] ?? null,
                'sort_order' => (int) ($row['sort_order'] ?? $index),
            ]);
        }
    }

    public function index(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);

        $sessions = ClassSession::query()
            ->with('rosterEntries')
            ->when(!$isSuperAdmin && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->when($request->query('search'), function ($query) use ($request) {
                $search = trim((string) $request->query('search'));
                $query->where(function ($inner) use ($search) {
                    $inner->where('class_title', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('emirate', 'like', "%{$search}%");
                });
            })
            ->when($request->query('emirate'), fn ($query) => $query->where('emirate', $request->query('emirate')))
            ->when($request->query('date_from'), fn ($query) => $query->whereDate('session_date', '>=', $request->query('date_from')))
            ->when($request->query('date_to'), fn ($query) => $query->whereDate('session_date', '<=', $request->query('date_to')))
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $sessions,
        ]);
    }

    public function store(Request $request)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        $validated = $this->validatePayload($request);
        $user = $request->user();

        $session = DB::transaction(function () use ($validated, $tenantId, $user) {
            $session = ClassSession::create(array_merge(Arr::except($validated, ['roster']), [
                'tenant_id' => $tenantId,
                'created_by' => $user?->id,
                'day_of_week' => isset($validated['day_of_week']) ? (int) $validated['day_of_week'] : null,
                'capacity' => (int) ($validated['capacity'] ?? 0),
                'duration_minutes' => (int) $validated['duration_minutes'],
            ]));

            $this->syncRoster($session, $validated['roster'] ?? []);

            return $session->load('rosterEntries');
        });

        return response()->json([
            'success' => true,
            'data' => $session,
        ], 201);
    }

    public function update(Request $request, ClassSession $classSession)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $classSession->tenant_id !== $tenantId) {
            abort(404);
        }

        $validated = $this->validatePayload($request);

        $session = DB::transaction(function () use ($classSession, $validated) {
            $classSession->update(array_merge(Arr::except($validated, ['roster']), [
                'day_of_week' => isset($validated['day_of_week']) ? (int) $validated['day_of_week'] : null,
                'capacity' => (int) ($validated['capacity'] ?? 0),
                'duration_minutes' => (int) $validated['duration_minutes'],
            ]));

            $this->syncRoster($classSession, $validated['roster'] ?? []);

            return $classSession->load('rosterEntries');
        });

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }

    public function destroy(Request $request, ClassSession $classSession)
    {
        [$tenantId, $isSuperAdmin] = $this->resolveTenantContext($request);
        if (!$isSuperAdmin && $tenantId > 0 && (int) $classSession->tenant_id !== $tenantId) {
            abort(404);
        }

        $classSession->delete();

        return response()->json([
            'success' => true,
            'data' => ['ok' => true],
        ]);
    }
}
