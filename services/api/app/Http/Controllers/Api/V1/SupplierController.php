<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SupplierProfile;
use App\Models\Warehouse;
use App\Models\Booking;
use App\Models\PaymentIntent;
use App\Models\InAppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SupplierProfile::query()->with('organization')->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('contact_name', 'like', "%{$search}%")->orWhere('contact_email', 'like', "%{$search}%")->orWhereHas('organization', fn ($organization) => $organization->where('name', 'like', "%{$search}%")));
        }

        return response()->json(['data' => $query->limit(100)->get()->map(fn (SupplierProfile $profile) => $this->resource($profile))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:180'], 'contact_name' => ['required', 'string', 'max:160'],
            'contact_email' => ['required', 'email', 'max:255'], 'contact_phone' => ['nullable', 'string', 'max:40'],
            'trade_license_number' => ['nullable', 'string', 'max:100'], 'tax_registration_number' => ['nullable', 'string', 'max:100'],
        ]);
        $profile = DB::transaction(function () use ($request, $validated): SupplierProfile {
            $organization = Organization::create(['name' => $validated['company_name'], 'type' => 'supplier', 'status' => 'pending']);
            $profile = SupplierProfile::create([...$validated, 'organization_id' => $organization->id, 'onboarding_status' => 'draft']);
            $this->audit($request, 'supplier.created', $organization->public_id, ['company_name' => $organization->name]);

            return $profile;
        });

        return response()->json(['data' => $this->resource($profile->load('organization'))], 201);
    }

    public function show(string $supplier): JsonResponse
    {
        $profile = SupplierProfile::query()->with('organization')->whereHas('organization', fn ($query) => $query->where('public_id', $supplier))->firstOrFail();
        $warehouses = Warehouse::query()->where('supplier_organization_id', $profile->organization_id)->latest()->get();
        $bookings = Booking::query()->with(['warehouse', 'customer'])->where('supplier_organization_id', $profile->organization_id)->latest()->limit(100)->get();
        $payments = PaymentIntent::query()->with('booking')->whereIn('booking_id', $bookings->pluck('id'))->latest()->get();

        return response()->json(['data' => [
            ...$this->resource($profile),
            'warehouses' => $warehouses->map(fn (Warehouse $warehouse) => ['id' => $warehouse->public_id, 'reference' => $warehouse->reference, 'name' => $warehouse->name, 'city' => $warehouse->city, 'emirate' => $warehouse->emirate, 'storage_type' => $warehouse->storage_type, 'status' => $warehouse->status, 'total_capacity_sqm' => $warehouse->total_capacity_sqm, 'available_capacity_sqm' => $warehouse->available_capacity_sqm]),
            'bookings' => $bookings->map(fn (Booking $booking) => ['id' => $booking->public_id, 'reference' => $booking->reference, 'warehouse_name' => $booking->warehouse->name, 'customer_name' => $booking->customer->name, 'start_date' => $booking->start_date?->toDateString(), 'end_date' => $booking->end_date?->toDateString(), 'total_amount' => $booking->total_amount, 'amount_paid' => $booking->amount_paid, 'currency' => $booking->currency, 'status' => $booking->status]),
            'payments' => $payments->map(fn (PaymentIntent $payment) => ['id' => $payment->public_id, 'booking_reference' => $payment->booking->reference, 'amount' => $payment->amount, 'currency' => $payment->currency, 'provider' => $payment->provider, 'status' => $payment->status, 'proof_url' => $payment->proof_url]),
            'documents' => DB::table('supplier_documents')->whereIn('warehouse_id', $warehouses->pluck('id'))->orderBy('expires_at')->get(['public_id', 'warehouse_id', 'name', 'type', 'status', 'visibility', 'expires_at', 'url']),
        ]]);
    }

    public function updateStatus(Request $request, string $supplier): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['draft', 'pending_review', 'approved', 'rejected', 'suspended'])]]);
        $profile = SupplierProfile::query()->with('organization')->whereHas('organization', fn ($query) => $query->where('public_id', $supplier))->firstOrFail();
        DB::transaction(function () use ($request, $validated, $profile): void {
            $approved = $validated['status'] === 'approved';
            $profile->update(['onboarding_status' => $validated['status'], 'approved_at' => $approved ? now() : null, 'approved_by' => $approved ? $request->user()->id : null]);
            $profile->organization->update(['status' => $approved ? 'active' : ($validated['status'] === 'suspended' ? 'suspended' : 'pending')]);
            $this->audit($request, 'supplier.status.updated', $profile->organization->public_id, ['status' => $validated['status']]);
        });

        return response()->json(['data' => $this->resource($profile->fresh('organization'))]);
    }

    public function updateDocumentStatus(Request $request, string $supplier, string $document): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['pending', 'verified', 'rejected'])], 'notes' => ['nullable', 'string', 'max:2000']]);
        $profile = SupplierProfile::query()->with('organization')->whereHas('organization', fn ($query) => $query->where('public_id', $supplier))->firstOrFail();
        $record = DB::table('supplier_documents')->join('warehouses', 'warehouses.id', '=', 'supplier_documents.warehouse_id')
            ->where('supplier_documents.public_id', $document)->where('warehouses.supplier_organization_id', $profile->organization_id)
            ->select('supplier_documents.*', 'warehouses.name as warehouse_name')->first();
        abort_unless($record, 404);
        DB::table('supplier_documents')->where('id', $record->id)->update(['status' => $validated['status'], 'notes' => $validated['notes'] ?? $record->notes, 'updated_at' => now()]);
        $title = $validated['status'] === 'verified' ? 'Supplier document verified' : ($validated['status'] === 'rejected' ? 'Supplier document needs attention' : 'Supplier document review updated');
        $body = $validated['status'] === 'verified' ? "{$record->name} for {$record->warehouse_name} has been verified." : "{$record->name} for {$record->warehouse_name} is marked {$validated['status']}.".($validated['notes'] ? " Note: {$validated['notes']}" : '');
        $userIds = DB::table('memberships')->where('organization_id', $profile->organization_id)->where('status', 'active')->pluck('user_id');
        foreach ($userIds as $userId) {
            InAppNotification::create(['user_id' => $userId, 'event_name' => 'supplier.document.status', 'title' => $title, 'body' => $body, 'deep_link' => '/supplier/warehouses/'.$record->warehouse_id, 'data' => ['document_public_id' => $record->public_id, 'status' => $validated['status']]]);
        }
        $this->audit($request, 'supplier.document.status.updated', $record->public_id, ['status' => $validated['status'], 'supplier' => $supplier]);

        return response()->json(['data' => DB::table('supplier_documents')->where('id', $record->id)->first()]);
    }

    private function resource(SupplierProfile $profile): array
    {
        $warehouses = Warehouse::query()->where('supplier_organization_id', $profile->organization_id);

        return ['id' => $profile->organization->public_id, 'company_name' => $profile->organization->name, 'organization_status' => $profile->organization->status, 'contact_name' => $profile->contact_name, 'contact_email' => $profile->contact_email, 'contact_phone' => $profile->contact_phone, 'trade_license_number' => $profile->trade_license_number, 'tax_registration_number' => $profile->tax_registration_number, 'onboarding_status' => $profile->onboarding_status, 'pending_warehouses' => (clone $warehouses)->whereIn('status', ['submitted', 'under_review'])->count(), 'approved_warehouses' => (clone $warehouses)->whereIn('status', ['approved', 'published'])->count(), 'total_warehouses' => $warehouses->count(), 'created_at' => $profile->created_at];
    }

    private function audit(Request $request, string $action, string $resourceId, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => 'supplier', 'resource_id' => $resourceId, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
