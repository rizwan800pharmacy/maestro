<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentIntent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PaymentIntent::query()->with('booking.customer')->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('provider_reference', 'like', "%{$search}%")->orWhereHas('booking', fn ($booking) => $booking->where('reference', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (PaymentIntent $intent) => $this->resource($intent))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['booking_id' => ['required', 'string'], 'provider' => ['required', Rule::in(['manual', 'stripe', 'checkout_com', 'network_international'])], 'idempotency_key' => ['required', 'string', 'max:190']]);
        $booking = Booking::query()->with('customer')->where('public_id', $data['booking_id'])->whereIn('status', ['requested', 'pending_payment', 'confirmed'])->firstOrFail();
        $intent = PaymentIntent::firstOrCreate(['idempotency_key' => $data['idempotency_key']], ['booking_id' => $booking->id, 'provider' => $data['provider'], 'amount' => $booking->total_amount, 'currency' => $booking->currency, 'status' => 'pending', 'metadata' => ['booking_reference' => $booking->reference], 'expires_at' => now()->addDay(), 'created_by' => $request->user()->id]);
        if ($intent->wasRecentlyCreated) {
            DB::table('payment_events')->insert(['payment_intent_id' => $intent->id, 'to_status' => 'pending', 'source' => 'admin', 'payload' => json_encode([]), 'actor_id' => $request->user()->id, 'created_at' => now()]);
            $this->audit($request, 'payment.intent.created', $intent, ['status' => 'pending']);
        }

        return response()->json(['data' => $this->resource($intent->load('booking.customer'))], $intent->wasRecentlyCreated ? 201 : 200);
    }

    public function updateStatus(Request $request, PaymentIntent $payment): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['requires_action', 'processing', 'succeeded', 'failed', 'cancelled', 'expired'])], 'provider_reference' => ['nullable', 'string', 'max:255']]);
        $from = $payment->status;
        $allowed = ['pending' => ['requires_action', 'processing', 'succeeded', 'failed', 'cancelled', 'expired'], 'requires_action' => ['processing', 'succeeded', 'failed', 'cancelled', 'expired'], 'processing' => ['succeeded', 'failed', 'cancelled'], 'succeeded' => [], 'failed' => [], 'cancelled' => [], 'expired' => []];
        abort_unless(in_array($data['status'], $allowed[$from] ?? [], true), 422, 'This payment status transition is not allowed.');
        $payment->update(['status' => $data['status'], 'provider_reference' => $data['provider_reference'] ?? $payment->provider_reference, 'completed_at' => in_array($data['status'], ['succeeded', 'failed', 'cancelled', 'expired'], true) ? now() : null]);
        if ($data['status'] === 'succeeded') {
            $paid = PaymentIntent::query()->where('booking_id', $payment->booking_id)->where('status', 'succeeded')->sum('amount');
            $payment->booking()->update(['amount_paid' => $paid]);
        }
        DB::table('payment_events')->insert(['payment_intent_id' => $payment->id, 'from_status' => $from, 'to_status' => $data['status'], 'source' => 'admin', 'payload' => json_encode([]), 'actor_id' => $request->user()->id, 'created_at' => now()]);
        $this->audit($request, 'payment.status.updated', $payment, ['from' => $from, 'status' => $data['status']]);

        return response()->json(['data' => $this->resource($payment->fresh('booking.customer'))]);
    }

    private function resource(PaymentIntent $intent): array
    {
        return ['id' => $intent->public_id, 'booking_id' => $intent->booking->public_id, 'booking_reference' => $intent->booking->reference, 'customer_name' => $intent->booking->customer->name, 'provider' => $intent->provider, 'provider_reference' => $intent->provider_reference, 'amount' => $intent->amount, 'currency' => $intent->currency, 'status' => $intent->status, 'proof_url' => $intent->proof_url, 'proof_name' => $intent->proof_name, 'proof_type' => $intent->proof_type, 'proof_note' => $intent->proof_note, 'proof_uploaded_at' => $intent->proof_uploaded_at, 'expires_at' => $intent->expires_at, 'completed_at' => $intent->completed_at, 'created_at' => $intent->created_at];
    }

    private function audit(Request $request, string $action, PaymentIntent $intent, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'payment_intent', 'resource_id' => $intent->public_id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
        $id = (string) str()->ulid();
        DB::table('event_outbox')->insert(['id' => $id, 'event_name' => $action, 'aggregate_type' => 'payment_intent', 'aggregate_id' => $intent->public_id, 'payload' => json_encode([...$after, 'payment_intent_id' => $intent->public_id]), 'deduplication_key' => $action.':'.$intent->public_id.':'.$id, 'occurred_at' => now(), 'available_at' => now()]);
    }
}
