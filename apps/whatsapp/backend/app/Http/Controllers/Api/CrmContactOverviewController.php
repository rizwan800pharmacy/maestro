<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\AcademyBooking;
use App\Models\AcademyPayment;
use App\Models\AcademySale;
use App\Models\AcademyStudent;
use App\Models\CrmActivity;
use App\Models\CrmLead;
use App\Models\CrmTimelineEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CrmContactOverviewController extends Controller
{
    public function show(Request $request, string $contactId)
    {
        $this->authorize('viewAny', Contact::class);

        $contact = Contact::query()->findOrFail($contactId);

        $activeLead = CrmLead::query()
            ->with(['stage:id,name,position,is_won,is_lost', 'owner:id,name', 'source:id,name,type'])
            ->where('contact_id', $contact->id)
            ->whereNotIn('status', ['won', 'lost', 'closed'])
            ->orderByDesc('updated_at')
            ->first();

        $pipelineSummary = CrmLead::query()
            ->where('contact_id', $contact->id)
            ->selectRaw('stage_id, status, COUNT(*) as total')
            ->groupBy('stage_id', 'status')
            ->get();

        $pendingActivities = CrmActivity::query()
            ->with(['assignee:id,name', 'lead:id,title,stage_id,status'])
            ->where('contact_id', $contact->id)
            ->whereIn('status', ['open', 'pending'])
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        $recentTimeline = CrmTimelineEvent::query()
            ->with('creator:id,name')
            ->where('contact_id', $contact->id)
            ->orderByDesc('occurred_at')
            ->limit(15)
            ->get();

        $academyStudents = AcademyStudent::query()
            ->where('contact_id', $contact->id)
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('display_name')
            ->get();

        $academyBookings = AcademyBooking::query()
            ->with([
                'student:id,display_name,age,avatar_path,guardian_name,guardian_phone,status',
                'package:id,name,price,currency',
                'plan:id,name,price,currency,sessions_count,validity_days',
                'classSession:id,class_title,subject,session_date,start_time,end_time,location,emirate,staff_label,status',
                'assignedUser:id,name',
            ])
            ->where('contact_id', $contact->id)
            ->orderByDesc('booking_date')
            ->limit(10)
            ->get();

        $academyPayments = AcademyPayment::query()
            ->with([
                'student:id,display_name,age,avatar_path,guardian_name,guardian_phone,status',
                'sale:id,course_id,package_id,final_amount,currency,status',
                'sale.course:id,name',
                'sale.package:id,name',
                'classSession:id,class_title,session_date,start_time,location,emirate',
                'receivedBy:id,name',
            ])
            ->where('contact_id', $contact->id)
            ->orderByRaw("CASE WHEN status IN ('pending', 'partial') THEN 0 ELSE 1 END")
            ->orderByDesc('due_date')
            ->limit(10)
            ->get();

        $academySales = AcademySale::query()
            ->with([
                'student:id,display_name,age,avatar_path,guardian_name,guardian_phone,status',
                'course:id,name',
                'package:id,name',
                'salesperson:id,name',
            ])
            ->where('contact_id', $contact->id)
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        $lastOrderAt = null;
        $lifetimeValue = 0;
        $orders = [];

        $lastMessageAt = Conversation::query()
            ->where('contact_id', $contact->id)
            ->max('last_message_at');

        return response()->json([
            'contact' => [
                'id' => $contact->id,
                'name' => $contact->name,
                'lastname' => $contact->lastname,
                'phone_e164' => $contact->phone_e164,
                'wa_id' => $contact->wa_id,
                'status' => $contact->status,
                'labels' => $contact->labels,
                'blocked' => $contact->blocked,
                'created_at' => $contact->created_at,
                'updated_at' => $contact->updated_at,
            ],
            'active_lead' => $activeLead,
            'pipeline_summary' => $pipelineSummary,
            'pending_activities' => $pendingActivities,
            'recent_orders' => $orders,
            'academy' => [
                'students' => $academyStudents,
                'bookings' => $academyBookings,
                'payments' => $academyPayments,
                'sales' => $academySales,
                'by_student' => $academyStudents->map(function ($student) use ($academyBookings, $academyPayments, $academySales) {
                    $studentBookings = $academyBookings->where('student_id', $student->id)->values();
                    $studentPayments = $academyPayments->where('student_id', $student->id)->values();

                    return [
                        'student' => $student,
                        'bookings' => $studentBookings,
                        'payments' => $studentPayments,
                        'sales' => $academySales->where('student_id', $student->id)->values(),
                        'kpis' => [
                            'total_bookings' => $studentBookings->count(),
                            'pending_payments' => $studentPayments->whereIn('status', ['pending', 'partial'])->count(),
                            'paid_payments' => $studentPayments->where('status', 'paid')->count(),
                            'outstanding_amount' => (float) $studentPayments
                                ->whereIn('status', ['pending', 'partial'])
                                ->sum(fn ($payment) => (float) $payment->amount),
                        ],
                    ];
                })->values(),
                'kpis' => [
                    'total_bookings' => (int) $academyBookings->count(),
                    'pending_payments' => (int) $academyPayments->whereIn('status', ['pending', 'partial'])->count(),
                    'paid_payments' => (int) $academyPayments->where('status', 'paid')->count(),
                    'outstanding_amount' => (float) $academyPayments
                        ->whereIn('status', ['pending', 'partial'])
                        ->sum(fn ($payment) => (float) $payment->amount),
                ],
            ],
            'recent_timeline' => $recentTimeline,
            'kpis' => [
                'lifetime_value' => (float) $lifetimeValue,
                'last_order_date' => $lastOrderAt ? Carbon::parse($lastOrderAt)->toISOString() : null,
                'open_tasks' => (int) $pendingActivities->count(),
                'last_message_at' => $lastMessageAt ? Carbon::parse($lastMessageAt)->toISOString() : null,
            ],
        ]);
    }
}
