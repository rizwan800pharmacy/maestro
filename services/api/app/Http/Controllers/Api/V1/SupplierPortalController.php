<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\InAppNotification;
use App\Models\Organization;
use App\Models\PaymentIntent;
use App\Models\Quotation;
use App\Models\SupplierProfile;
use App\Models\QuotationNegotiation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierPortalController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'confirmed', 'min:10'], 'company_name' => ['required', 'string', 'max:180'], 'contact_phone' => ['nullable', 'string', 'max:40'], 'trade_license_number' => ['nullable', 'string', 'max:100']]);
        [$user, $organization] = DB::transaction(function () use ($data): array {
            $user = User::create(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => $data['password'], 'locale' => 'en', 'timezone' => 'Asia/Dubai']);
            $organization = Organization::create(['name' => $data['company_name'], 'type' => 'supplier', 'status' => 'pending']);
            $organization->memberships()->create(['user_id' => $user->id, 'role_key' => 'supplier_owner', 'status' => 'active']);
            SupplierProfile::create(['organization_id' => $organization->id, 'contact_name' => $data['name'], 'contact_email' => strtolower($data['email']), 'contact_phone' => $data['contact_phone'] ?? null, 'trade_license_number' => $data['trade_license_number'] ?? null, 'onboarding_status' => 'pending_review']);

            return [$user, $organization];
        });

        return response()->json(['data' => ['user' => ['id' => $user->public_id, 'name' => $user->name, 'email' => $user->email], 'organization' => ['id' => $organization->public_id, 'name' => $organization->name, 'type' => 'supplier'], 'access_token' => $user->createToken('supplier-web', ['account:read'])->plainTextToken, 'token_type' => 'Bearer']], 201);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $organization = $this->supplier($request);
        $profile = SupplierProfile::query()->where('organization_id', $organization->id)->firstOrFail();
        $warehouses = Warehouse::query()->where('supplier_organization_id', $organization->id)->latest()->get();
        $bookings = Booking::query()->where('supplier_organization_id', $organization->id)->whereNotNull('admin_approved_at')->with(['customer', 'warehouse'])->latest()->limit(20)->get();
        $warehouseBookings = Booking::query()->where('supplier_organization_id', $organization->id)->get(['warehouse_id', 'status']);
        $bookingCounts = $warehouseBookings->groupBy('warehouse_id')->map(fn ($items) => ['total' => $items->count(), 'active' => $items->whereIn('status', ['requested', 'pending_payment', 'confirmed', 'active'])->count()]);
        $quotations = Quotation::query()->where('supplier_organization_id', $organization->id)->with(['requirement.customer', 'warehouse'])->latest()->limit(20)->get();
        $payments = PaymentIntent::query()->whereIn('booking_id', $bookings->pluck('id'))->with('booking')->latest()->limit(20)->get();
        $supplierBookingIds = $bookings->pluck('id');
        $supplierInvoices = DB::table('invoices')->whereIn('booking_id', $supplierBookingIds)->latest('created_at')->limit(50)->get();
        $supplierPayouts = DB::table('supplier_payouts')->whereIn('booking_id', $supplierBookingIds)->latest('created_at')->limit(50)->get();
        $supplierContracts = DB::table('booking_contracts')->whereIn('booking_id', $supplierBookingIds)->latest('created_at')->limit(50)->get();
        $notifications = InAppNotification::query()->where('user_id', $request->user()->id)->latest()->limit(20)->get();
        $members = $organization->memberships()->with('user')->orderBy('created_at')->get();
        $totalCapacity = (float) $warehouses->sum('total_capacity_sqm');
        $availableCapacity = (float) $warehouses->sum('available_capacity_sqm');
        $profileFields = [$profile->contact_name, $profile->contact_email, $profile->contact_phone, $profile->country, $profile->city, $profile->trade_license_number, $profile->tax_registration_number];
        $profileCompletion = (int) round(collect($profileFields)->filter()->count() / count($profileFields) * 100);

        return response()->json(['data' => [
            'organization' => ['id' => $organization->public_id, 'name' => $organization->name, 'status' => $organization->status],
            'profile' => ['contact_name' => $profile->contact_name, 'contact_email' => $profile->contact_email, 'contact_phone' => $profile->contact_phone, 'country' => $profile->country, 'city' => $profile->city, 'address' => $profile->address, 'trade_license_number' => $profile->trade_license_number, 'tax_registration_number' => $profile->tax_registration_number, 'onboarding_status' => $profile->onboarding_status, 'completion' => $profileCompletion],
            'summary' => ['warehouses' => $warehouses->count(), 'published' => $warehouses->where('status', 'published')->count(), 'pending_review' => $warehouses->whereIn('status', ['submitted', 'under_review'])->count(), 'open_quotations' => $quotations->whereIn('status', ['draft', 'submitted'])->count(), 'active_bookings' => $bookings->whereIn('status', ['confirmed', 'active'])->count(), 'unread_notifications' => $notifications->whereNull('read_at')->count(), 'total_capacity_sqm' => $totalCapacity, 'available_capacity_sqm' => $availableCapacity, 'occupancy_percent' => $totalCapacity > 0 ? (int) round((1 - $availableCapacity / $totalCapacity) * 100) : 0],
            'warehouses' => $warehouses->map(function ($item) use ($bookingCounts) { $counts = $bookingCounts->get($item->id, ['total' => 0, 'active' => 0]); return ['id' => $item->public_id, 'reference' => $item->reference, 'name' => $item->name, 'country' => $item->country, 'emirate' => $item->emirate, 'city' => $item->city, 'storage_type' => $item->storage_type, 'total_capacity_sqm' => $item->total_capacity_sqm, 'available_capacity_sqm' => $item->available_capacity_sqm, 'indicative_rate' => $item->indicative_rate, 'rate_period' => $item->rate_period, 'status' => $item->status, 'total_bookings' => $counts['total'], 'active_bookings' => $counts['active'], 'description' => $item->description, 'supplier_terms' => $item->supplier_terms, 'clear_height' => $item->clear_height, 'clear_height_unit' => $item->clear_height_unit, 'warehouse_area' => $item->warehouse_area, 'warehouse_area_unit' => $item->warehouse_area_unit, 'open_storage_area' => $item->open_storage_area, 'open_storage_area_unit' => $item->open_storage_area_unit, 'operation_type' => $item->operation_type, 'price_unit' => $item->price_unit, 'handling_fee' => $item->handling_fee, 'inbound_handling_fee' => $item->inbound_handling_fee, 'outbound_handling_fee' => $item->outbound_handling_fee, 'other_charges' => $item->other_charges, 'air_conditioned' => $item->air_conditioned, 'address' => $item->address, 'latitude' => $item->latitude, 'longitude' => $item->longitude, 'contact_phone' => $item->contact_phone, 'pallet_positions' => $item->pallet_positions, 'loading_docks' => $item->loading_docks, 'operating_hours' => $item->operating_hours, 'fire_safety_system' => $item->fire_safety_system, 'security_24_7' => $item->security_24_7, 'backup_power' => $item->backup_power, 'storage_categories' => $item->storage_categories, 'carrier_types' => $item->carrier_types, 'services' => $item->services, 'security_features' => $item->security_features, 'certifications' => $item->certifications, 'image_urls' => $item->image_urls, 'video_urls' => $item->video_urls, 'installments_enabled' => $item->installments_enabled, 'max_installments' => $item->max_installments, 'minimum_deposit_percent' => $item->minimum_deposit_percent, 'documents' => DB::table('supplier_documents')->where('warehouse_id', $item->id)->orderBy('expires_at')->get()]; }),
            'quotations' => $quotations->map(fn ($item) => [...$this->commercial($item), 'id' => $item->public_id, 'reference' => $item->reference, 'requirement_reference' => $item->requirement->reference, 'requirement_title' => $item->requirement->title, 'customer_name' => $item->requirement->customer->name, 'warehouse_name' => $item->warehouse->name, 'capacity_sqm' => $item->capacity_sqm, 'rate' => $item->rate, 'rate_period' => $item->rate_period, 'valid_until' => $item->valid_until, 'status' => $item->status, 'terms' => $item->terms, 'negotiations' => $item->negotiations->map(fn ($offer) => ['id' => $offer->public_id, 'party' => $offer->party, 'proposed_amount' => $offer->proposed_amount, 'currency' => $offer->currency, 'message' => $offer->message, 'status' => $offer->status, 'created_at' => $offer->created_at])]),
            'bookings' => $bookings->map(fn ($item) => [...$this->commercial($item), 'id' => $item->public_id, 'reference' => $item->reference, 'customer_name' => $item->customer->name, 'warehouse_name' => $item->warehouse->name, 'capacity_sqm' => $item->capacity_sqm, 'rate' => $item->rate, 'rate_period' => $item->rate_period, 'start_date' => $item->start_date, 'end_date' => $item->end_date, 'status' => $item->status]),
            'payments' => $payments->map(fn ($item) => ['id' => $item->public_id, 'booking_reference' => $item->booking->reference, 'amount' => $item->amount, 'currency' => $item->currency, 'provider' => $item->provider, 'status' => $item->status, 'completed_at' => $item->completed_at]),
            'finance' => ['invoices' => $supplierInvoices, 'payouts' => $supplierPayouts, 'contracts' => $supplierContracts],
            'notifications' => $notifications->map(fn ($item) => ['id' => $item->id, 'event_name' => $item->event_name, 'title' => $item->title, 'body' => $item->body, 'deep_link' => $item->deep_link, 'data' => $item->data, 'read_at' => $item->read_at, 'created_at' => $item->created_at]),
            'team' => $members->map(fn ($item) => ['id' => $item->user->public_id, 'name' => $item->user->name, 'email' => $item->user->email, 'role' => $item->role_key, 'status' => $item->status]),
        ]]);
    }

    public function storeWarehouse(Request $request): JsonResponse
    {
        $organization = $this->supplier($request);
        $data = $request->validate($this->warehouseRules(true));
        $warehouse = Warehouse::create([...$data, 'supplier_organization_id' => $organization->id, 'status' => ($data['submit_for_review'] ?? false) ? 'submitted' : 'draft', 'submitted_at' => ($data['submit_for_review'] ?? false) ? now() : null]);

        return response()->json(['data' => ['id' => $warehouse->public_id, 'reference' => $warehouse->reference, 'status' => $warehouse->status]], 201);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $organization = $this->supplier($request);
        $profile = SupplierProfile::query()->where('organization_id', $organization->id)->firstOrFail();
        $data = $request->validate([
            'contact_name' => ['required', 'string', 'max:160'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'country' => ['nullable', 'string', 'size:2'],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'trade_license_number' => ['nullable', 'string', 'max:100'],
            'tax_registration_number' => ['nullable', 'string', 'max:100'],
        ]);
        $profile->update($data);

        return response()->json(['data' => $data]);
    }

    public function updateWarehouse(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($warehouse->supplier_organization_id === $organization->id, 404);
        abort_unless(in_array($warehouse->status, ['draft', 'changes_requested'], true), 422, 'Only draft or returned warehouses can be edited.');
        $data = $request->validate($this->warehouseRules(false));
        $warehouse->update($data);

        return response()->json(['data' => ['id' => $warehouse->public_id, 'status' => $warehouse->status]]);
    }

    public function submitWarehouse(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($warehouse->supplier_organization_id === $organization->id, 404);
        abort_unless(in_array($warehouse->status, ['draft', 'changes_requested'], true), 422, 'This warehouse cannot be submitted from its current status.');
        $warehouse->update(['status' => 'submitted', 'submitted_at' => now(), 'review_notes' => null]);

        return response()->json(['data' => ['id' => $warehouse->public_id, 'status' => 'submitted']]);
    }

    public function updateQuotation(Request $request, Quotation $quotation): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($quotation->supplier_organization_id === $organization->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['submitted', 'withdrawn'])]]);
        $allowed = ['draft' => ['submitted', 'withdrawn'], 'supplier_response' => ['submitted', 'withdrawn'], 'countered' => ['submitted', 'withdrawn']];
        abort_unless(in_array($data['status'], $allowed[$quotation->status] ?? [], true), 422, 'This quotation transition is not allowed.');
        $quotation->update(['status' => $data['status']]);
        if ($data['status'] === 'submitted') {
            $quotation->requirement()->update(['status' => 'quoted']);
        }

        return response()->json(['data' => ['id' => $quotation->public_id, 'status' => $quotation->status]]);
    }

    public function counterOffer(Request $request, Quotation $quotation): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($quotation->supplier_organization_id === $organization->id, 404);
        abort_unless(in_array($quotation->status, ['submitted', 'under_review', 'supplier_response', 'countered'], true), 422, 'This quotation is not open for negotiation.');
        $data = $request->validate(['proposed_amount' => ['required', 'numeric', 'gt:0'], 'message' => ['nullable', 'string', 'max:1500']]);
        $offer = DB::transaction(function () use ($quotation, $request, $data): QuotationNegotiation {
            $quotation->negotiations()->where('status', 'pending')->update(['status' => 'superseded']);
            $offer = QuotationNegotiation::create(['quotation_id' => $quotation->id, 'submitted_by' => $request->user()->id, 'party' => 'supplier', 'proposed_amount' => $data['proposed_amount'], 'currency' => $quotation->currency, 'message' => $data['message'] ?? null, 'status' => 'pending']);
            $quotation->update(['status' => 'countered']);
            return $offer;
        });
        return response()->json(['data' => ['id' => $offer->public_id, 'quotation_id' => $quotation->public_id, 'status' => 'countered', 'proposed_amount' => $offer->proposed_amount]], 201);
    }

    public function warehouseAvailability(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($warehouse->supplier_organization_id === $organization->id, 404);
        $range = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = now()->parse($range['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = now()->parse($range['to'] ?? now()->endOfMonth()->toDateString())->startOfDay();
        abort_unless($from->diffInDays($to) <= 366, 422, 'Calendar range cannot exceed one year.');
        $rows = DB::table('warehouse_availability')->where('warehouse_id', $warehouse->id)->whereBetween('date', [$from->toDateString(), $to->toDateString()])->get()->keyBy('date');
        $holds = DB::table('capacity_holds')->where('warehouse_id', $warehouse->id)->where(function ($query): void { $query->where('status', 'allocated')->orWhere(fn ($active) => $active->where('status', 'active')->where('expires_at', '>', now())); })->whereDate('start_date', '<=', $to->toDateString())->whereDate('end_date', '>=', $from->toDateString())->get();
        $days = [];
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString(); $row = $rows->get($key); $reserved = (float) $holds->filter(fn ($hold) => (string) $hold->start_date <= $key && (string) $hold->end_date >= $key)->sum('capacity_sqm');
            $base = (float) ($row->available_capacity_sqm ?? $warehouse->available_capacity_sqm);
            $days[] = ['date' => $key, 'capacity_sqm' => (float) $warehouse->total_capacity_sqm, 'base_available_capacity_sqm' => $base, 'reserved_capacity_sqm' => $reserved, 'available_capacity_sqm' => max(0, $base - $reserved), 'rate' => $row?->rate_override ?? $warehouse->indicative_rate, 'rate_period' => $row?->rate_period_override ?? $warehouse->rate_period, 'is_blocked' => (bool) ($row?->is_blocked ?? false), 'notes' => $row?->notes];
        }
        $bookingMapper = fn ($booking) => ['id' => $booking->public_id, 'reference' => $booking->reference, 'customer' => $booking->customer->name, 'start_date' => $booking->start_date, 'end_date' => $booking->end_date, 'capacity_sqm' => $booking->capacity_sqm, 'status' => $booking->status];
        $bookings = Booking::query()->where('warehouse_id', $warehouse->id)->whereNotIn('status', ['cancelled', 'completed'])->whereDate('start_date', '<=', $to->toDateString())->whereDate('end_date', '>=', $from->toDateString())->with('customer')->orderBy('start_date')->get()->map($bookingMapper);
        $activeBookings = Booking::query()->where('warehouse_id', $warehouse->id)->whereIn('status', ['requested', 'pending_payment', 'confirmed', 'active'])->with('customer')->orderBy('start_date')->get()->map($bookingMapper);
        $pastBookings = Booking::query()->where('warehouse_id', $warehouse->id)->whereIn('status', ['completed', 'cancelled'])->with('customer')->latest('end_date')->limit(100)->get()->map($bookingMapper);
        $warehouseData = collect($warehouse->toArray())->except(['id', 'supplier_organization_id', 'deleted_at'])->all();
        $warehouseData['id'] = $warehouse->public_id;
        $warehouseData['documents'] = DB::table('supplier_documents')->where('warehouse_id', $warehouse->id)->orderBy('expires_at')->get();
        return response()->json(['data' => ['warehouse' => $warehouseData, 'days' => $days, 'bookings' => $bookings, 'active_bookings' => $activeBookings, 'past_bookings' => $pastBookings]]);
    }

    public function updateWarehouseAvailability(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($warehouse->supplier_organization_id === $organization->id, 404);
        $data = $request->validate(['date' => ['required', 'date'], 'available_capacity_sqm' => ['nullable', 'numeric', 'min:0', 'lte:'.$warehouse->total_capacity_sqm], 'rate_override' => ['nullable', 'numeric', 'min:0'], 'rate_period_override' => ['nullable', 'string', 'max:30'], 'is_blocked' => ['sometimes', 'boolean'], 'notes' => ['nullable', 'string', 'max:500']]);
        $reserved = (float) DB::table('capacity_holds')->where('warehouse_id', $warehouse->id)->whereIn('status', ['active', 'allocated'])->whereDate('start_date', '<=', $data['date'])->whereDate('end_date', '>=', $data['date'])->sum('capacity_sqm');
        $base = (float) ($data['available_capacity_sqm'] ?? $warehouse->available_capacity_sqm);
        abort_unless($base >= $reserved, 422, 'Available capacity cannot be lower than already reserved capacity for this date.');
        $id = DB::table('warehouse_availability')->where(['warehouse_id' => $warehouse->id, 'date' => $data['date']])->value('public_id') ?: (string) str()->ulid();
        DB::table('warehouse_availability')->updateOrInsert(['warehouse_id' => $warehouse->id, 'date' => $data['date']], ['public_id' => $id, 'available_capacity_sqm' => $base, 'rate_override' => $data['rate_override'] ?? null, 'rate_period_override' => $data['rate_period_override'] ?? null, 'is_blocked' => $data['is_blocked'] ?? false, 'notes' => $data['notes'] ?? null, 'updated_at' => now(), 'created_at' => now()]);
        return response()->json(['data' => ['date' => $data['date'], 'available_capacity_sqm' => max(0, $base - $reserved), 'reserved_capacity_sqm' => $reserved]]);
    }

    public function warehouseDocuments(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($warehouse->supplier_organization_id === $organization->id, 404);
        return response()->json(['data' => DB::table('supplier_documents')->where('warehouse_id', $warehouse->id)->orderBy('expires_at')->get()]);
    }

    public function storeWarehouseDocument(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($warehouse->supplier_organization_id === $organization->id, 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'type' => ['required', 'string', 'max:60'], 'url' => ['required', 'url'], 'expires_at' => ['nullable', 'date'], 'visibility' => ['nullable', Rule::in(['public', 'private'])], 'notes' => ['nullable', 'string', 'max:2000']]);
        $id = (string) str()->ulid();
        DB::table('supplier_documents')->insert([...$data, 'public_id' => $id, 'warehouse_id' => $warehouse->id, 'visibility' => $data['visibility'] ?? 'public', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('supplier_documents')->where('public_id', $id)->first()], 201);
    }

    public function updateBooking(Request $request, Booking $booking): JsonResponse
    {
        $organization = $this->supplier($request);
        abort_unless($booking->supplier_organization_id === $organization->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['pending_payment', 'confirmed', 'active', 'completed', 'cancelled'])], 'terms_accepted' => ['required_if:status,pending_payment', 'boolean'], 'cancellation_reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:1000']]);
        $allowed = ['supplier_review' => ['pending_payment', 'cancelled'], 'pending_payment' => ['cancelled'], 'confirmed' => ['active', 'cancelled'], 'active' => ['completed', 'cancelled']];
        abort_unless(in_array($data['status'], $allowed[$booking->status] ?? [], true), 422, 'This booking transition is not allowed.');
        DB::transaction(function () use ($booking, $data, $request): void {
            if ($data['status'] === 'pending_payment') {
                abort_unless(($data['terms_accepted'] ?? false) === true, 422, 'Supplier terms must be accepted before requesting payment.');
                $booking->update(['supplier_terms_accepted_at' => now(), 'supplier_terms_accepted_by' => $request->user()->id]);
            }
            $hold = $booking->capacityHold()->lockForUpdate()->first();
            if (in_array($data['status'], ['cancelled'], true) && $hold) $hold->update(['status' => 'released', 'released_at' => now()]);
            if ($data['status'] === 'confirmed' && $hold) $hold->update(['status' => 'allocated', 'allocated_at' => now()]);
            $booking->update(['status' => $data['status'], 'confirmed_at' => $data['status'] === 'confirmed' ? now() : $booking->confirmed_at, 'confirmed_by' => $data['status'] === 'confirmed' ? $request->user()->id : $booking->confirmed_by, 'cancelled_at' => $data['status'] === 'cancelled' ? now() : null, 'cancellation_reason' => $data['cancellation_reason'] ?? $booking->cancellation_reason]);
        });

        if ($data['status'] === 'pending_payment') {
            $this->notifyOrganization($booking->customer_organization_id, 'booking.supplier_approved', 'Supplier approved your booking', 'Review the terms and submit payment for '.$booking->reference.'.', '/account/bookings/'.$booking->public_id, $booking->public_id);
        }

        return response()->json(['data' => ['id' => $booking->public_id, 'status' => $booking->status]]);
    }

    private function supplier(Request $request): Organization
    {
        return $request->user()->memberships()->where('status', 'active')->whereHas('organization', fn ($query) => $query->where('type', 'supplier'))->with('organization')->firstOrFail()->organization;
    }

    private function notifyOrganization(int $organizationId, string $event, string $title, string $body, string $link, string $bookingId): void
    {
        $userIds = DB::table('memberships')->where('organization_id', $organizationId)->where('status', 'active')->pluck('user_id');
        foreach ($userIds as $userId) InAppNotification::create(['user_id' => $userId, 'event_name' => $event, 'title' => $title, 'body' => $body, 'deep_link' => $link, 'data' => ['booking_id' => $bookingId]]);
    }

    private function warehouseRules(bool $creating): array
    {
        return [
            'reference' => $creating ? ['required', 'string', 'max:40', 'unique:warehouses,reference'] : ['sometimes', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:180'], 'description' => ['nullable', 'string', 'max:5000'], 'country' => ['sometimes', 'string', 'size:2'], 'emirate' => ['required', 'string', 'max:80'], 'city' => ['required', 'string', 'max:120'], 'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'], 'longitude' => ['nullable', 'numeric', 'between:-180,180'], 'contact_phone' => ['nullable', 'string', 'max:40'],
            'storage_type' => ['required', Rule::exists('warehouse_options', 'key')->where('group', 'storage_type')], 'operation_type' => ['nullable', Rule::exists('warehouse_options', 'key')->where('group', 'operation_type')],
            'total_capacity_sqm' => ['required', 'numeric', 'gt:0'], 'available_capacity_sqm' => ['required', 'numeric', 'min:0', 'lte:total_capacity_sqm'],
            'warehouse_area' => ['nullable', 'numeric', 'min:0'], 'warehouse_area_unit' => ['nullable', Rule::exists('warehouse_options', 'key')->where('group', 'area_unit')], 'open_storage_area' => ['nullable', 'numeric', 'min:0'], 'open_storage_area_unit' => ['nullable', Rule::exists('warehouse_options', 'key')->where('group', 'area_unit')],
            'clear_height' => ['nullable', 'numeric', 'min:0'], 'clear_height_unit' => ['nullable', Rule::exists('warehouse_options', 'key')->where('group', 'height_unit')], 'pallet_positions' => ['nullable', 'integer', 'min:0'], 'loading_docks' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'indicative_rate' => ['nullable', 'numeric', 'min:0'], 'rate_period' => ['required', Rule::exists('warehouse_options', 'key')->where('group', 'rate_period')], 'price_unit' => ['sometimes', Rule::exists('warehouse_options', 'key')->where('group', 'price_unit')], 'handling_fee' => ['nullable', 'numeric', 'min:0'], 'inbound_handling_fee' => ['nullable', 'numeric', 'min:0'], 'outbound_handling_fee' => ['nullable', 'numeric', 'min:0'], 'other_charges' => ['nullable', 'numeric', 'min:0'],
            'air_conditioned' => ['sometimes', 'boolean'], 'fire_safety_system' => ['sometimes', 'boolean'], 'security_24_7' => ['sometimes', 'boolean'], 'backup_power' => ['sometimes', 'boolean'], 'operating_hours' => ['nullable', 'string', 'max:120'],
            'storage_categories' => ['array'], 'storage_categories.*' => [Rule::exists('warehouse_options', 'key')->where('group', 'storage_category')],
            'carrier_types' => ['array'], 'carrier_types.*' => [Rule::exists('warehouse_options', 'key')->where('group', 'carrier_type')],
            'services' => ['array'], 'services.*' => [Rule::exists('warehouse_options', 'key')->where('group', 'service')],
            'security_features' => ['array'], 'security_features.*' => [Rule::exists('warehouse_options', 'key')->where('group', 'security_feature')],
            'certifications' => ['array'], 'certifications.*' => [Rule::exists('warehouse_options', 'key')->where('group', 'certification')], 'supplier_terms' => ['nullable', 'string', 'max:10000'],
            'image_urls' => ['array', 'max:12'], 'image_urls.*' => ['url', 'max:2048'],
            'video_urls' => ['array', 'max:4'], 'video_urls.*' => ['url', 'max:2048'], 'installments_enabled' => ['sometimes', 'boolean'], 'max_installments' => ['sometimes', 'integer', 'min:1', 'max:24'], 'minimum_deposit_percent' => ['sometimes', 'numeric', 'min:1', 'max:100'],
            'submit_for_review' => ['sometimes', 'boolean'],
        ];
    }

    private function commercial($item): array
    {
        return collect(['subtotal', 'inbound_charge', 'outbound_charge', 'service_charges', 'other_charges', 'discount_amount', 'tax_amount', 'total_amount', 'currency'])->mapWithKeys(fn ($key) => [$key => $item->{$key}])->all();
    }
}
