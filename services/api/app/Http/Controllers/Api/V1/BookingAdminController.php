<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CapacityHold;
use App\Models\Quotation;
use App\Models\Warehouse;
use App\Models\InAppNotification;
use App\Models\PaymentIntent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Booking::query()->with(['quotation', 'customer', 'supplier', 'warehouse', 'capacityHold'])->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('reference', 'like', "%{$search}%")->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%"))->orWhereHas('warehouse', fn ($warehouse) => $warehouse->where('name', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (Booking $item) => $this->resource($item))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['quotation_id' => ['required', 'string'], 'reference' => ['required', 'string', 'max:40', 'unique:bookings,reference'], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date']]);
        $quotation = Quotation::query()->with('requirement')->where('public_id', $data['quotation_id'])->where('status', 'accepted')->firstOrFail();
        $item = DB::transaction(function () use ($data, $quotation, $request): Booking {
            $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($quotation->warehouse_id);
            CapacityHold::query()->where('warehouse_id', $warehouse->id)->where('status', 'active')->where('expires_at', '<=', now())->update(['status' => 'expired', 'released_at' => now()]);
            $reserved = CapacityHold::query()->where('warehouse_id', $warehouse->id)->whereIn('status', ['active', 'allocated'])->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->sum('capacity_sqm');
            abort_if($reserved + (float) $quotation->capacity_sqm > (float) $warehouse->available_capacity_sqm, 422, 'Warehouse capacity is no longer available for these dates.');
            $booking = Booking::create(['reference' => $data['reference'], 'quotation_id' => $quotation->id, 'customer_organization_id' => $quotation->requirement->customer_organization_id, 'supplier_organization_id' => $quotation->supplier_organization_id, 'warehouse_id' => $quotation->warehouse_id, 'capacity_sqm' => $quotation->capacity_sqm, 'rate' => $quotation->rate, 'rate_period' => $quotation->rate_period, 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'subtotal' => $quotation->subtotal, 'inbound_charge' => $quotation->inbound_charge, 'outbound_charge' => $quotation->outbound_charge, 'service_charges' => $quotation->service_charges, 'other_charges' => $quotation->other_charges, 'discount_amount' => $quotation->discount_amount, 'tax_amount' => $quotation->tax_amount, 'total_amount' => $quotation->total_amount, 'currency' => $quotation->currency, 'status' => 'requested', 'created_by' => $request->user()->id]);
            $booking->capacityHold()->create(['warehouse_id' => $warehouse->id, 'capacity_sqm' => $booking->capacity_sqm, 'start_date' => $booking->start_date, 'end_date' => $booking->end_date, 'status' => 'active', 'expires_at' => now()->addMinutes(30)]);

            return $booking;
        });
        $this->record($request, 'booking.created', $item, ['status' => 'requested']);

        return response()->json(['data' => $this->resource($item->load(['quotation', 'customer', 'supplier', 'warehouse', 'capacityHold']))], 201);
    }

    public function show(Booking $booking): JsonResponse
    {
        $booking->load(['quotation', 'customer', 'supplier', 'warehouse', 'capacityHold']);
        $payments = PaymentIntent::query()->where('booking_id', $booking->id)->latest()->get();
        $paid = (float) $payments->where('status', 'succeeded')->sum('amount');

        return response()->json(['data' => [
            ...$this->resource($booking),
            'customer_email' => $booking->customer->email ?? null,
            'supplier_email' => $booking->supplier->email ?? null,
            'warehouse_reference' => $booking->warehouse->reference,
            'warehouse_address' => $booking->warehouse->address,
            'terms_snapshot' => $booking->terms_snapshot,
            'supplier_terms' => $booking->warehouse->supplier_terms,
            'amount_paid' => round($paid, 2),
            'amount_outstanding' => round(max(0, (float) $booking->total_amount - $paid), 2),
            'payments' => $payments->map(fn (PaymentIntent $payment) => [
                'id' => $payment->public_id, 'provider' => $payment->provider, 'provider_reference' => $payment->provider_reference,
                'amount' => $payment->amount, 'currency' => $payment->currency, 'status' => $payment->status,
                'proof_url' => $payment->proof_url, 'proof_name' => $payment->proof_name, 'proof_note' => $payment->proof_note,
                'metadata' => $payment->metadata, 'completed_at' => $payment->completed_at, 'created_at' => $payment->created_at,
            ])->values(),
        ]]);
    }

    public function updateStatus(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['supplier_review', 'pending_payment', 'payment_review', 'confirmed', 'active', 'completed', 'cancelled', 'expired'])], 'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:2000']]);
        $allowed = ['requested' => ['supplier_review', 'cancelled', 'expired'], 'supplier_review' => ['cancelled'], 'pending_payment' => ['cancelled'], 'payment_review' => ['confirmed', 'cancelled'], 'confirmed' => ['active', 'cancelled'], 'active' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => [], 'expired' => []];
        abort_unless(in_array($data['status'], $allowed[$booking->status] ?? [], true), 422, 'This booking status transition is not allowed.');
        DB::transaction(function () use ($booking, $data, $request): void {
            $hold = $booking->capacityHold()->lockForUpdate()->firstOrFail();
            if ($data['status'] === 'confirmed') {
                abort_unless($booking->supplier_terms_accepted_at && $booking->customer_terms_accepted_at, 422, 'Both parties must accept the booking terms before confirmation.');
                $paid = (float) PaymentIntent::query()->where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
                abort_unless($paid + 0.009 >= (float) $booking->total_amount, 422, 'Approve payments covering the full booking total before confirming this booking.');
                abort_if(! in_array($hold->status, ['active', 'allocated'], true) || ($hold->status === 'active' && (! $hold->expires_at || $hold->expires_at->isPast())), 422, 'The capacity hold has expired. Create a new booking request.');
                if ($hold->status === 'active') $hold->update(['status' => 'allocated', 'allocated_at' => now()]);
            } elseif (in_array($data['status'], ['cancelled', 'expired'], true)) {
                $hold->update(['status' => 'released', 'released_at' => now()]);
            }
            $booking->update(['status' => $data['status'], 'admin_approved_at' => $data['status'] === 'supplier_review' ? now() : $booking->admin_approved_at, 'admin_approved_by' => $data['status'] === 'supplier_review' ? $request->user()->id : $booking->admin_approved_by, 'payment_approved_at' => $data['status'] === 'confirmed' ? now() : $booking->payment_approved_at, 'payment_approved_by' => $data['status'] === 'confirmed' ? $request->user()->id : $booking->payment_approved_by, 'confirmed_at' => $data['status'] === 'confirmed' ? now() : $booking->confirmed_at, 'confirmed_by' => $data['status'] === 'confirmed' ? $request->user()->id : $booking->confirmed_by, 'cancelled_at' => $data['status'] === 'cancelled' ? now() : null, 'cancellation_reason' => $data['cancellation_reason'] ?? null]);
        });
        if ($data['status'] === 'supplier_review') $this->notifyOrganization($booking->supplier_organization_id, 'booking.admin_approved', 'New booking request to review', 'LOGISTI approved '.$booking->reference.' for supplier review.', '/supplier/bookings/'.$booking->public_id, $booking->public_id);
        if ($data['status'] === 'confirmed') {
            $this->notifyOrganization($booking->supplier_organization_id, 'booking.payment_approved', 'Booking payment approved', $booking->reference.' is confirmed and active capacity is allocated.', '/supplier/bookings/'.$booking->public_id, $booking->public_id);
            $this->notifyOrganization($booking->customer_organization_id, 'booking.confirmed', 'Booking confirmed by LOGISTI', $booking->reference.' has been confirmed.', '/account/bookings/'.$booking->public_id, $booking->public_id);
        }
        $this->record($request, 'booking.status.updated', $booking, ['status' => $data['status']]);

        return response()->json(['data' => $this->resource($booking->fresh(['quotation', 'customer', 'supplier', 'warehouse', 'capacityHold']))]);
    }

    private function resource(Booking $item): array
    {
        return ['id' => $item->public_id, 'reference' => $item->reference, 'quotation_reference' => $item->quotation->reference, 'customer_name' => $item->customer->name, 'supplier_name' => $item->supplier->name, 'warehouse_name' => $item->warehouse->name, 'capacity_sqm' => $item->capacity_sqm, 'rate' => $item->rate, 'rate_period' => $item->rate_period, 'start_date' => $item->start_date->toDateString(), 'end_date' => $item->end_date->toDateString(), 'subtotal' => $item->subtotal, 'inbound_charge' => $item->inbound_charge, 'outbound_charge' => $item->outbound_charge, 'service_charges' => $item->service_charges, 'other_charges' => $item->other_charges, 'discount_amount' => $item->discount_amount, 'tax_amount' => $item->tax_amount, 'total_amount' => $item->total_amount, 'currency' => $item->currency, 'status' => $item->status, 'admin_approved_at' => $item->admin_approved_at, 'supplier_terms_accepted_at' => $item->supplier_terms_accepted_at, 'customer_terms_accepted_at' => $item->customer_terms_accepted_at, 'payment_approved_at' => $item->payment_approved_at, 'hold_status' => $item->capacityHold?->status, 'hold_expires_at' => $item->capacityHold?->expires_at, 'confirmed_at' => $item->confirmed_at, 'cancellation_reason' => $item->cancellation_reason, 'installments_requested' => (bool) $item->installments_requested, 'installment_count' => $item->installment_count, 'amount_paid' => $item->amount_paid];
    }

    private function notifyOrganization(int $organizationId, string $event, string $title, string $body, string $link, string $bookingId): void
    {
        $userIds = DB::table('memberships')->where('organization_id', $organizationId)->where('status', 'active')->pluck('user_id');
        foreach ($userIds as $userId) InAppNotification::create(['user_id' => $userId, 'event_name' => $event, 'title' => $title, 'body' => $body, 'deep_link' => $link, 'data' => ['booking_id' => $bookingId]]);
    }

    private function record(Request $request, string $action, Booking $item, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'booking', 'resource_id' => $item->public_id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
        $id = (string) str()->ulid();
        DB::table('event_outbox')->insert(['id' => $id, 'event_name' => $action, 'aggregate_type' => 'booking', 'aggregate_id' => $item->public_id, 'payload' => json_encode([...$after, 'booking_id' => $item->public_id]), 'deduplication_key' => $action.':'.$item->public_id.':'.$id, 'occurred_at' => now(), 'available_at' => now()]);
    }
}
