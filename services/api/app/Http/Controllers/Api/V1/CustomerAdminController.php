<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Models\Booking;
use App\Models\PaymentIntent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Organization::query()->where('type', 'customer')->with(['memberships' => fn ($membership) => $membership->with('user')->orderByRaw("case when role_key = 'customer_owner' then 0 else 1 end")])->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$search}%")->orWhereHas('memberships.user', fn ($user) => $user->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (Organization $organization) => $this->resource($organization))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(['company_name' => ['required', 'string', 'max:180'], 'contact_name' => ['required', 'string', 'max:160'], 'contact_email' => ['required', 'email', 'max:255', 'unique:users,email'], 'contact_phone' => ['nullable', 'string', 'max:40']]);
        [$organization, $user] = DB::transaction(function () use ($request, $validated): array {
            $organization = Organization::create(['name' => $validated['company_name'], 'type' => 'customer', 'status' => 'pending', 'settings' => ['contact_phone' => $validated['contact_phone'] ?? null]]);
            $user = User::create(['name' => $validated['contact_name'], 'email' => strtolower($validated['contact_email']), 'password' => str()->password(32), 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
            $organization->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'invited']);
            $this->audit($request, 'customer.created', $organization, ['contact_email' => $user->email]);

            return [$organization, $user];
        });
        $organization->setRelation('memberships', $organization->memberships()->with('user')->get());

        return response()->json(['data' => $this->resource($organization), 'meta' => ['invitation_required' => true]], 201);
    }

    public function show(Organization $customer): JsonResponse
    {
        abort_unless($customer->type === 'customer', 404);
        $customer->load('memberships.user');
        $bookings = Booking::query()->with(['warehouse', 'supplier'])->where('customer_organization_id', $customer->id)->latest()->limit(100)->get();
        $payments = PaymentIntent::query()->with('booking')->whereIn('booking_id', $bookings->pluck('id'))->latest()->get();

        return response()->json(['data' => [...$this->resource($customer), 'team' => $customer->memberships->map(fn ($membership) => ['name' => $membership->user->name, 'email' => $membership->user->email, 'role' => $membership->role_key, 'status' => $membership->status]), 'bookings' => $bookings->map(fn (Booking $booking) => ['id' => $booking->public_id, 'reference' => $booking->reference, 'warehouse_name' => $booking->warehouse->name, 'supplier_name' => $booking->supplier->name, 'start_date' => $booking->start_date?->toDateString(), 'end_date' => $booking->end_date?->toDateString(), 'total_amount' => $booking->total_amount, 'amount_paid' => $booking->amount_paid, 'currency' => $booking->currency, 'status' => $booking->status]), 'payments' => $payments->map(fn (PaymentIntent $payment) => ['id' => $payment->public_id, 'booking_reference' => $payment->booking->reference, 'amount' => $payment->amount, 'currency' => $payment->currency, 'provider' => $payment->provider, 'status' => $payment->status])]]);
    }

    public function clearWhatsapp(Request $request, Organization $customer): JsonResponse
    {
        abort_unless($customer->type === 'customer', 404);
        $data = $request->validate(['phone' => ['required', 'string', 'max:40'], 'confirmed' => ['accepted']]);
        $customer->load('memberships.user');
        $displayedPhone = $this->resource($customer)['contact_phone'];
        $digits = preg_replace('/\D/', '', (string) $displayedPhone);
        $confirmedDigits = preg_replace('/\D/', '', $data['phone']);
        abort_unless(preg_match('/^[1-9]\d{7,14}$/', $digits) && hash_equals($digits, $confirmedDigits), 422, 'The customer phone is missing, invalid, or changed. Refresh and confirm again.');
        $url = rtrim((string) config('services.support.api_url'), '/');
        $token = (string) config('services.support.integration_token');
        abort_unless($url !== '' && $token !== '', 503, 'The WhatsApp integration is not configured.');
        try {
            $remote = \Illuminate\Support\Facades\Http::timeout(20)->acceptJson()->withHeaders(['X-Support-Integration-Token' => $token])->post($url.'/api/internal/logisti/clear-customer-chat', ['phone' => '+'.$digits])->throw()->json('data');
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Unable to clear WhatsApp history. Please retry.');
        }
        try {
        $result = DB::transaction(function () use ($request, $customer, $digits, $remote) {
            $leads = \App\Models\CrmLead::query()->with('form:id,slug')->whereNotNull('phone')->get()->filter(function ($lead) use ($digits) {
                $wa = $lead->form?->slug === 'whatsapp-inbound' || str_starts_with((string) $lead->integration_key, 'whatsapp:') || (($lead->attribution['source_channel'] ?? null) === 'whatsapp');
                return $wa && preg_replace('/\D/', '', (string) $lead->phone) === $digits;
            });
            $publicIds = $leads->pluck('public_id');
            DB::table('warehouse_share_links')->whereIn('lead_id', $publicIds)->delete();
            DB::table('event_outbox')->where('aggregate_type', 'crm_lead')->whereIn('aggregate_id', $publicIds)->delete();
            \App\Models\CrmLead::whereIn('id', $leads->pluck('id'))->delete();
            foreach (($remote['conversation_ids'] ?? []) as $conversationId) {
                if (! is_numeric($conversationId) || ! is_numeric($remote['tenant_id'] ?? null)) continue;
                DB::table('automation_workflow_runs')->where('external_key', 'like', 'whatsapp:'.(int) $remote['tenant_id'].':'.(int) $conversationId.':%')->delete();
            }
            $counts = ['conversations' => (int) ($remote['conversations'] ?? 0), 'messages' => (int) ($remote['messages'] ?? 0), 'pipeline_leads' => (int) ($remote['pipeline_leads'] ?? 0), 'whatsapp_leads' => $leads->count()];
            $this->audit($request, 'customer.whatsapp_history.cleared', $customer, ['phone_last_four' => substr($digits, -4), ...$counts]);
            return $counts;
        });
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'WhatsApp history was cleared, but LOGISTI lead cleanup failed. Please retry the reset.');
        }
        return response()->json(['data' => $result]);
    }

    public function updateStatus(Request $request, Organization $customer): JsonResponse
    {
        abort_unless($customer->type === 'customer', 404);
        $validated = $request->validate(['status' => ['required', Rule::in(['pending', 'active', 'suspended', 'closed'])]]);
        $customer->update(['status' => $validated['status']]);
        $this->audit($request, 'customer.status.updated', $customer, ['status' => $validated['status']]);

        return response()->json(['data' => $this->resource($customer->load('memberships.user'))]);
    }

    private function resource(Organization $organization): array
    {
        $owner = $organization->memberships->firstWhere('role_key', 'customer_owner') ?? $organization->memberships->first();

        return ['id' => $organization->public_id, 'company_name' => $organization->name, 'status' => $organization->status, 'contact_name' => $owner?->user?->name, 'contact_email' => $owner?->user?->email, 'contact_phone' => ($organization->settings['contact_phone'] ?? null) ?: $owner?->user?->phone, 'membership_status' => $owner?->status, 'team_size' => $organization->memberships->count(), 'created_at' => $organization->created_at];
    }

    private function audit(Request $request, string $action, Organization $organization, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'customer', 'resource_id' => $organization->public_id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
