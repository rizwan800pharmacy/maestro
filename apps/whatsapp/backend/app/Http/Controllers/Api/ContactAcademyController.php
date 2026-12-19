<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademyBooking;
use App\Models\AcademyCourse;
use App\Models\AcademyPackage;
use App\Models\AcademyPayment;
use App\Models\AcademyPlan;
use App\Models\AcademySale;
use App\Models\AcademyStudent;
use App\Models\ClassSession;
use App\Models\ClassSessionRosterEntry;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactAcademyController extends Controller
{
    public function options(Contact $contact)
    {
        $tenantId = (int) $contact->tenant_id;

        return response()->json([
            'success' => true,
            'data' => [
                'courses' => AcademyCourse::query()
                    ->where('tenant_id', $tenantId)
                    ->where('active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'code', 'category', 'level', 'default_location', 'default_emirate']),
                'packages' => AcademyPackage::query()
                    ->with('course:id,name')
                    ->where('tenant_id', $tenantId)
                    ->where('active', true)
                    ->orderBy('name')
                    ->get(['id', 'course_id', 'name', 'code', 'price', 'currency', 'location', 'emirate']),
                'plans' => AcademyPlan::query()
                    ->with('package:id,name')
                    ->where('tenant_id', $tenantId)
                    ->where('active', true)
                    ->orderBy('name')
                    ->get(['id', 'package_id', 'name', 'code', 'sessions_count', 'price', 'currency']),
                'sessions' => ClassSession::query()
                    ->where('tenant_id', $tenantId)
                    ->where('session_date', '>=', now()->subDay()->toDateString())
                    ->orderBy('session_date')
                    ->orderBy('start_time')
                    ->limit(100)
                    ->get(['id', 'class_title', 'subject', 'session_date', 'start_time', 'end_time', 'location', 'emirate', 'staff_label', 'capacity', 'status']),
                'sales' => AcademySale::query()
                    ->with(['course:id,name', 'package:id,name'])
                    ->where('tenant_id', $tenantId)
                    ->where('contact_id', $contact->id)
                    ->orderByDesc('created_at')
                    ->get(['id', 'student_id', 'course_id', 'package_id', 'final_amount', 'currency', 'stage', 'status']),
                'students' => AcademyStudent::query()
                    ->where('tenant_id', $tenantId)
                    ->where('contact_id', $contact->id)
                    ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                    ->orderBy('display_name')
                    ->get(),
            ],
        ]);
    }

    public function storeBooking(Request $request, Contact $contact)
    {
        $tenantId = (int) $contact->tenant_id;
        $validated = $this->validateBooking($request, $tenantId, false);
        $this->assertStudentBelongsToContact($contact, $validated['student_id'] ?? null);

        $booking = AcademyBooking::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'assigned_user_id' => $request->user()?->id,
            'student_name' => $validated['student_name'] ?? $this->studentName($contact, $validated['student_id'] ?? null),
            'student_phone' => $validated['student_phone'] ?? $this->studentPhone($contact, $validated['student_id'] ?? null),
            'status' => $validated['status'] ?? 'pending',
            'payment_status' => $validated['payment_status'] ?? 'unpaid',
            'booking_date' => $validated['booking_date'] ?? now()->toDateString(),
        ]));

        $this->syncRosterEntry($booking);

        return response()->json(['success' => true, 'data' => $this->loadBooking($booking)], 201);
    }

    public function updateBooking(Request $request, Contact $contact, AcademyBooking $academyBooking)
    {
        $this->abortIfDifferentContact($contact, $academyBooking);
        $validated = $this->validateBooking($request, (int) $contact->tenant_id, true);
        $this->assertStudentBelongsToContact($contact, $validated['student_id'] ?? null);

        $academyBooking->update($validated);
        $this->syncRosterEntry($academyBooking->fresh());

        return response()->json(['success' => true, 'data' => $this->loadBooking($academyBooking->fresh())]);
    }

    public function storePayment(Request $request, Contact $contact)
    {
        $tenantId = (int) $contact->tenant_id;
        $validated = $this->validatePayment($request, $tenantId, false);
        $this->assertStudentBelongsToContact($contact, $validated['student_id'] ?? null);

        $payment = AcademyPayment::create(array_merge($validated, [
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'received_by_user_id' => $request->user()?->id,
            'amount' => (float) ($validated['amount'] ?? 0),
            'currency' => strtoupper((string) ($validated['currency'] ?? 'AED')),
            'status' => $validated['status'] ?? 'pending',
            'method' => $validated['method'] ?? 'manual',
            'reference_no' => $validated['reference_no'] ?? $this->nextReference($contact),
        ]));

        return response()->json(['success' => true, 'data' => $this->loadPayment($payment)], 201);
    }

    public function updatePayment(Request $request, Contact $contact, AcademyPayment $academyPayment)
    {
        $this->abortIfDifferentContact($contact, $academyPayment);
        $validated = $this->validatePayment($request, (int) $contact->tenant_id, true);
        $this->assertStudentBelongsToContact($contact, $validated['student_id'] ?? null);

        if (array_key_exists('currency', $validated)) {
            $validated['currency'] = strtoupper((string) $validated['currency']);
        }

        if (($validated['status'] ?? null) === 'paid' && empty($validated['received_at']) && empty($academyPayment->received_at)) {
            $validated['received_at'] = now();
        }

        $academyPayment->update($validated);

        return response()->json(['success' => true, 'data' => $this->loadPayment($academyPayment->fresh())]);
    }

    private function validateBooking(Request $request, int $tenantId, bool $partial): array
    {
        $required = $partial ? 'sometimes' : 'required_without:student_id';

        return $request->validate([
            'lead_id' => ['nullable', 'integer', Rule::exists('crm_leads', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'student_id' => ['nullable', 'integer', Rule::exists('academy_students', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'sale_id' => ['nullable', 'integer', Rule::exists('academy_sales', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'package_id' => ['nullable', 'integer', Rule::exists('academy_packages', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'plan_id' => ['nullable', 'integer', Rule::exists('academy_plans', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'class_session_id' => ['nullable', 'integer', Rule::exists('class_sessions', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'student_name' => [$required, 'string', 'max:191'],
            'student_phone' => ['nullable', 'string', 'max:50'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'guardian_name' => ['nullable', 'string', 'max:191'],
            'guardian_phone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(['pending', 'confirmed', 'attended', 'no_show', 'cancelled'])],
            'payment_status' => ['nullable', Rule::in(['unpaid', 'partial', 'paid', 'refunded'])],
            'booking_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function validatePayment(Request $request, int $tenantId, bool $partial): array
    {
        return $request->validate([
            'sale_id' => ['nullable', 'integer', Rule::exists('academy_sales', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'lead_id' => ['nullable', 'integer', Rule::exists('crm_leads', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'student_id' => ['nullable', 'integer', Rule::exists('academy_students', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'class_session_id' => ['nullable', 'integer', Rule::exists('class_sessions', 'id')->where(fn ($q) => $q->where('tenant_id', $tenantId))],
            'amount' => [$partial ? 'sometimes' : 'required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['nullable', Rule::in(['pending', 'partial', 'paid', 'failed', 'refunded', 'cancelled'])],
            'method' => ['nullable', Rule::in(['manual', 'cash', 'bank_transfer', 'card', 'payment_link', 'tabby', 'tamara', 'other'])],
            'reference_no' => ['nullable', 'string', 'max:191'],
            'due_date' => ['nullable', 'date'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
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
                'student_id' => $booking->student_id,
                'student_phone' => $booking->student_phone,
                'age' => $booking->age,
                'guardian_name' => $booking->guardian_name,
                'guardian_phone' => $booking->guardian_phone,
                'payment_status' => $booking->payment_status === 'refunded' ? 'unpaid' : $booking->payment_status,
                'payment_note' => 'Contact profile booking #' . $booking->id,
                'remarks' => $booking->notes,
            ]
        );
    }

    private function abortIfDifferentContact(Contact $contact, object $record): void
    {
        if ((int) $record->tenant_id !== (int) $contact->tenant_id || (int) $record->contact_id !== (int) $contact->id) {
            abort(404);
        }
    }

    private function assertStudentBelongsToContact(Contact $contact, ?int $studentId): void
    {
        if (!$studentId) {
            return;
        }

        $exists = AcademyStudent::query()
            ->where('tenant_id', $contact->tenant_id)
            ->where('contact_id', $contact->id)
            ->where('id', $studentId)
            ->exists();

        if (!$exists) {
            abort(422, 'Selected student does not belong to this contact.');
        }
    }

    private function loadBooking(AcademyBooking $booking): AcademyBooking
    {
        return $booking->load([
            'package:id,name,price,currency',
            'plan:id,name,price,currency',
            'student:id,display_name,age,avatar_path,guardian_name,guardian_phone',
            'classSession:id,class_title,session_date,start_time,end_time,location,emirate,staff_label',
            'assignedUser:id,name',
        ]);
    }

    private function loadPayment(AcademyPayment $payment): AcademyPayment
    {
        return $payment->load([
            'sale:id,lead_id,package_id,course_id,final_amount,currency,status',
            'sale.package:id,name',
            'sale.course:id,name',
            'student:id,display_name,age,avatar_path,guardian_name,guardian_phone',
            'classSession:id,class_title,session_date,start_time,location,emirate',
            'receivedBy:id,name',
        ]);
    }

    private function nextReference(Contact $contact): string
    {
        return 'INV-' . preg_replace('/\D+/', '', (string) ($contact->phone_e164 ?: $contact->wa_id)) . '-' . now()->format('YmdHis');
    }

    private function studentName(Contact $contact, ?int $studentId): string
    {
        if ($studentId) {
            $student = AcademyStudent::query()
                ->where('tenant_id', $contact->tenant_id)
                ->where('contact_id', $contact->id)
                ->find($studentId);

            if ($student) {
                return $student->display_name;
            }
        }

        return $contact->name ?: $contact->phone_e164 ?: $contact->wa_id ?: 'Student';
    }

    private function studentPhone(Contact $contact, ?int $studentId): ?string
    {
        if ($studentId) {
            $student = AcademyStudent::query()
                ->where('tenant_id', $contact->tenant_id)
                ->where('contact_id', $contact->id)
                ->find($studentId);

            if ($student) {
                return $student->student_phone ?: $student->guardian_phone ?: $contact->phone_e164 ?: $contact->wa_id;
            }
        }

        return $contact->phone_e164 ?: $contact->wa_id;
    }
}
