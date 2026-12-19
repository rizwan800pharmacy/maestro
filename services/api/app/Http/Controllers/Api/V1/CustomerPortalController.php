<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CapacityHold;
use App\Models\CustomerRequirement;
use App\Models\InAppNotification;
use App\Models\Organization;
use App\Models\PaymentIntent;
use App\Models\PlatformSetting;
use App\Models\Quotation;
use App\Models\QuotationNegotiation;
use App\Models\Warehouse;
use App\Models\WarehouseReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomerPortalController extends Controller
{
    public function savedWarehouses(Request $request): JsonResponse
    {
        $this->customer($request);
        $warehouseIds = DB::table('saved_warehouses')->where('user_id', $request->user()->id)->pluck('warehouse_id');

        return response()->json(['data' => Warehouse::query()->whereIn('id', $warehouseIds)->where('status', 'published')->pluck('reference')]);
    }

    public function saveWarehouse(Request $request, string $warehouse): JsonResponse
    {
        $this->customer($request);
        $item = Warehouse::query()->where('status', 'published')->where(fn ($query) => $query->where('public_id', $warehouse)->orWhere('reference', $warehouse))->firstOrFail();
        DB::table('saved_warehouses')->insertOrIgnore(['user_id' => $request->user()->id, 'warehouse_id' => $item->id, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => ['reference' => $item->reference, 'saved' => true]], 201);
    }

    public function removeSavedWarehouse(Request $request, string $warehouse): JsonResponse
    {
        $this->customer($request);
        $item = Warehouse::query()->where(fn ($query) => $query->where('public_id', $warehouse)->orWhere('reference', $warehouse))->firstOrFail();
        DB::table('saved_warehouses')->where('user_id', $request->user()->id)->where('warehouse_id', $item->id)->delete();

        return response()->json(['data' => ['reference' => $item->reference, 'saved' => false]]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $membership = $request->user()->memberships()->where('status', 'active')->whereHas('organization', fn ($query) => $query->where('type', 'customer')->where('status', 'active'))->with('organization')->firstOrFail();
        $organization = $membership->organization;
        $requirements = CustomerRequirement::query()->where('customer_organization_id', $organization->id)->latest()->limit(20)->get();
        $bookings = Booking::query()->where('customer_organization_id', $organization->id)->with(['warehouse.supplier', 'quotation', 'review'])->latest()->limit(20)->get();
        $requirementIds = CustomerRequirement::query()->where('customer_organization_id', $organization->id)->pluck('id');
        $quotations = Quotation::query()->whereIn('customer_requirement_id', $requirementIds)->with(['warehouse', 'requirement', 'negotiations'])->latest()->limit(20)->get();
        $notifications = InAppNotification::query()->where('user_id', $request->user()->id)->latest()->limit(20)->get();
        $payments = PaymentIntent::query()->whereIn('booking_id', $bookings->pluck('id'))->with('booking')->latest()->limit(20)->get();
        $customerBookingIds = $bookings->pluck('id');
        $customerInvoices = DB::table('invoices')->whereIn('booking_id', $customerBookingIds)->latest('created_at')->limit(50)->get();
        $customerBillingInvoices = DB::table('billing_invoices')->whereIn('booking_id', $customerBookingIds)->latest('created_at')->limit(50)->get();
        $customerContracts = DB::table('booking_contracts')->whereIn('booking_id', $customerBookingIds)->latest('created_at')->limit(50)->get();
        $members = $organization->memberships()->with('user')->orderBy('created_at')->get();
        $user = $request->user();
        $profileFields = [$user->name, $user->email, $user->phone, $user->country, $user->city];
        $profileCompletion = (int) round(collect($profileFields)->filter()->count() / count($profileFields) * 100);

        return response()->json(['data' => [
            'organization' => ['id' => $organization->public_id, 'name' => $organization->name, 'status' => $organization->status],
            'profile' => ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'country' => $user->country, 'city' => $user->city, 'email_verified' => (bool) $user->email_verified_at, 'phone_verified' => (bool) $user->phone_verified_at, 'completion' => $profileCompletion],
            'summary' => ['active_requirements' => $requirements->whereIn('status', ['received', 'qualified', 'matching', 'quoted'])->count(), 'open_quotations' => $quotations->whereIn('status', ['draft', 'submitted'])->count(), 'active_bookings' => $bookings->whereIn('status', ['confirmed', 'active'])->count(), 'unread_notifications' => $notifications->whereNull('read_at')->count(), 'booked_capacity_sqm' => $bookings->whereIn('status', ['confirmed', 'active'])->sum('capacity_sqm'), 'pending_payments' => $payments->whereIn('status', ['pending', 'processing'])->count()],
            'requirements' => $requirements->map(fn ($item) => ['id' => $item->public_id, 'reference' => $item->reference, 'title' => $item->title, 'emirate' => $item->emirate, 'city' => $item->city, 'storage_type' => $item->storage_type, 'required_capacity_sqm' => $item->required_capacity_sqm, 'required_from' => $item->required_from, 'required_until' => $item->required_until, 'status' => $item->status]),
            'quotations' => $quotations->map(fn ($item) => [...$this->commercial($item), 'id' => $item->public_id, 'reference' => $item->reference, 'requirement_title' => $item->requirement->title, 'warehouse_name' => $item->warehouse->name, 'capacity_sqm' => $item->capacity_sqm, 'rate' => $item->rate, 'rate_period' => $item->rate_period, 'valid_until' => $item->valid_until, 'status' => $item->status, 'negotiations' => $item->negotiations->map(fn ($offer) => ['id' => $offer->public_id, 'party' => $offer->party, 'proposed_amount' => $offer->proposed_amount, 'currency' => $offer->currency, 'message' => $offer->message, 'status' => $offer->status, 'created_at' => $offer->created_at])]),
            'bookings' => $bookings->map(fn ($item) => [...$this->commercial($item), 'id' => $item->public_id, 'reference' => $item->reference, 'quotation_id' => $item->quotation->public_id, 'warehouse_name' => $item->warehouse->name, 'warehouse_id' => $item->warehouse->public_id, 'supplier_name' => $item->warehouse->supplier->name, 'supplier_terms' => $item->warehouse->supplier_terms, 'terms_snapshot' => $item->terms_snapshot ?: $item->quotation->terms, 'supplier_terms_accepted_at' => $item->supplier_terms_accepted_at, 'customer_terms_accepted_at' => $item->customer_terms_accepted_at, 'installments_requested' => $item->installments_requested, 'installment_count' => $item->installment_count, 'amount_paid' => $item->amount_paid, 'warehouse_installments_enabled' => $item->warehouse->installments_enabled, 'warehouse_max_installments' => $item->warehouse->max_installments, 'warehouse_minimum_deposit_percent' => $item->warehouse->minimum_deposit_percent, 'warehouse_image_urls' => $item->warehouse->image_urls, 'warehouse_video_urls' => $item->warehouse->video_urls, 'warehouse_documents' => DB::table('supplier_documents')->where('warehouse_id', $item->warehouse_id)->where('visibility', 'public')->where('status', '!=', 'rejected')->get(['public_id', 'name', 'type', 'url', 'expires_at', 'status']), 'capacity_sqm' => $item->capacity_sqm, 'rate' => $item->rate, 'rate_period' => $item->rate_period, 'start_date' => $item->start_date, 'end_date' => $item->end_date, 'status' => $item->status, 'review' => $item->review ? ['rating' => $item->review->rating, 'title' => $item->review->title, 'comment' => $item->review->comment] : null]),
            'payments' => $payments->map(fn ($item) => ['id' => $item->public_id, 'booking_id' => $item->booking->public_id, 'booking_reference' => $item->booking->reference, 'amount' => $item->amount, 'currency' => $item->currency, 'provider' => $item->provider, 'provider_reference' => $item->provider_reference, 'status' => $item->status, 'completed_at' => $item->completed_at]),
            'finance' => ['invoices' => $customerInvoices, 'billing_invoices' => $customerBillingInvoices, 'contracts' => $customerContracts],
            'notifications' => $notifications->map(fn ($item) => ['id' => $item->id, 'event_name' => $item->event_name, 'title' => $item->title, 'body' => $item->body, 'deep_link' => $item->deep_link, 'data' => $item->data, 'read_at' => $item->read_at, 'created_at' => $item->created_at]),
            'team' => $members->map(fn ($item) => ['id' => $item->user->public_id, 'name' => $item->user->name, 'email' => $item->user->email, 'role' => $item->role_key, 'status' => $item->status]),
        ]]);
    }

    public function readNotification(Request $request, InAppNotification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return response()->json(['data' => ['id' => $notification->id, 'read_at' => $notification->read_at]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->ignore($user->id)],
            'country' => ['nullable', 'string', 'size:2'],
            'city' => ['nullable', 'string', 'max:120'],
        ]);
        $user->update($data);

        return response()->json(['data' => ['id' => $user->public_id, ...$data]]);
    }

    public function updateQuotation(Request $request, Quotation $quotation): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($quotation->requirement()->where('customer_organization_id', $organization->id)->exists(), 404);
        $data = $request->validate(['status' => ['required', Rule::in(['accepted', 'rejected'])]]);
        abort_unless(in_array($quotation->status, ['submitted', 'under_review', 'countered'], true), 422, 'This quotation can no longer be changed.');
        $quotation->update(['status' => $data['status']]);

        return response()->json(['data' => ['id' => $quotation->public_id, 'status' => $quotation->status]]);
    }

    public function counterOffer(Request $request, Quotation $quotation): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($quotation->requirement()->where('customer_organization_id', $organization->id)->exists(), 404);
        abort_unless(in_array($quotation->status, ['submitted', 'under_review', 'countered'], true), 422, 'This quotation can no longer be negotiated.');
        $data = $request->validate(['proposed_amount' => ['required', 'numeric', 'gt:0'], 'message' => ['nullable', 'string', 'max:1500']]);
        $offer = DB::transaction(function () use ($quotation, $request, $data) {
            $quotation->negotiations()->where('status', 'pending')->update(['status' => 'superseded']);
            $item = QuotationNegotiation::create(['quotation_id' => $quotation->id, 'submitted_by' => $request->user()->id, 'party' => 'customer', 'proposed_amount' => $data['proposed_amount'], 'currency' => $quotation->currency, 'message' => $data['message'] ?? null, 'status' => 'pending']);
            $quotation->update(['status' => 'countered']);
            return $item;
        });

        return response()->json(['data' => ['id' => $offer->public_id, 'quotation_id' => $quotation->public_id, 'status' => 'countered']], 201);
    }

    public function warehouseCounterOffer(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($warehouse->status === 'published', 404);
        $data = $request->validate([
            'capacity_sqm' => ['required', 'numeric', 'gt:0', 'lte:'.$warehouse->available_capacity_sqm],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'proposed_amount' => ['required', 'numeric', 'gt:0'],
            'message' => ['nullable', 'string', 'max:1500'],
            'goods_description' => ['nullable', 'string', 'max:2000'],
        ]);
        [$requirement, $quotation, $offer] = DB::transaction(function () use ($request, $organization, $warehouse, $data) {
            $requirement = $this->warehouseRequirement($request, $organization, $warehouse, $data, 'Counter offer');
            $commercial = $this->warehouseCommercial($warehouse, (float) $data['capacity_sqm']);
            $quotation = Quotation::create([
                'reference' => 'QUO-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)), 'customer_requirement_id' => $requirement->id,
                'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $warehouse->supplier_organization_id, 'revision' => 1,
                'capacity_sqm' => $data['capacity_sqm'], 'rate' => $warehouse->indicative_rate ?? 0, 'rate_period' => $warehouse->rate_period,
                ...$commercial, 'valid_until' => now()->addDays(14), 'terms' => $data['message'] ?? null, 'status' => 'countered', 'created_by' => $request->user()->id,
            ]);
            $offer = QuotationNegotiation::create(['quotation_id' => $quotation->id, 'submitted_by' => $request->user()->id, 'party' => 'customer', 'proposed_amount' => $data['proposed_amount'], 'currency' => 'AED', 'message' => $data['message'] ?? null, 'status' => 'pending']);
            $this->customerEvent('quotation.countered', 'quotation', $quotation->public_id, ['quotation_id' => $quotation->public_id, 'warehouse_id' => $warehouse->public_id, 'proposed_amount' => $data['proposed_amount']]);

            return [$requirement, $quotation, $offer];
        });

        return response()->json(['data' => ['id' => $offer->public_id, 'quotation_id' => $quotation->public_id, 'requirement_id' => $requirement->public_id, 'reference' => $quotation->reference, 'status' => 'countered']], 201);
    }

    public function warehouseBooking(Request $request, Warehouse $warehouse): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($warehouse->status === 'published', 404);
        $data = $request->validate([
            'capacity_sqm' => ['required', 'numeric', 'gt:0', 'lte:'.$warehouse->available_capacity_sqm],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'message' => ['nullable', 'string', 'max:1500'],
            'goods_description' => ['nullable', 'string', 'max:2000'],
            'coupon_code' => ['nullable', 'string', 'max:60'], 'installments_requested' => ['sometimes', 'boolean'], 'installment_count' => ['nullable', 'integer', 'min:2', 'max:24'],
        ]);
        if (($data['installments_requested'] ?? false) && ! $warehouse->installments_enabled) abort(422, 'This supplier does not accept installment requests for this warehouse.');
        if (($data['installments_requested'] ?? false) && (int) ($data['installment_count'] ?? 1) > (int) $warehouse->max_installments) abort(422, 'The requested installment count exceeds the supplier limit.');
        $booking = DB::transaction(function () use ($request, $organization, $warehouse, $data) {
            $locked = Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);
            CapacityHold::query()->where('warehouse_id', $locked->id)->where('status', 'active')->where('expires_at', '<=', now())->update(['status' => 'expired', 'released_at' => now()]);
            $reserved = CapacityHold::query()->where('warehouse_id', $locked->id)->whereIn('status', ['active', 'allocated'])->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->sum('capacity_sqm');
            abort_if($reserved + (float) $data['capacity_sqm'] > (float) $locked->available_capacity_sqm, 422, 'Warehouse capacity is no longer available for these dates.');
            $this->assertDateAvailability($locked, $data['start_date'], $data['end_date'], (float) $data['capacity_sqm']);
            $requirement = $this->warehouseRequirement($request, $organization, $locked, $data, 'Booking request');
            $commercial = $this->warehouseCommercial($locked, (float) $data['capacity_sqm'], $data['start_date']);
            $commercial = $this->applyCoupon($commercial, $data['coupon_code'] ?? null);
            $couponId = $commercial['coupon_id'] ?? null;
            unset($commercial['coupon_id']);
            $quotation = Quotation::create([
                'reference' => 'QUO-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)), 'customer_requirement_id' => $requirement->id,
                'warehouse_id' => $locked->id, 'supplier_organization_id' => $locked->supplier_organization_id, 'revision' => 1,
                'capacity_sqm' => $data['capacity_sqm'], 'rate' => $this->warehouseRate($locked, $data['start_date']), 'rate_period' => $locked->rate_period,
                ...$commercial, 'valid_until' => now()->addDays(14), 'terms' => $data['message'] ?? null, 'status' => 'accepted', 'created_by' => $request->user()->id,
            ]);
            $booking = Booking::create([
                'reference' => 'BKG-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)), 'quotation_id' => $quotation->id,
                'customer_organization_id' => $organization->id, 'supplier_organization_id' => $locked->supplier_organization_id, 'warehouse_id' => $locked->id,
                'capacity_sqm' => $data['capacity_sqm'], 'rate' => $locked->indicative_rate ?? 0, 'rate_period' => $locked->rate_period,
                'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'terms_snapshot' => $locked->supplier_terms ?: $quotation->terms, 'installments_requested' => (bool) ($data['installments_requested'] ?? false), 'installment_count' => (int) ($data['installment_count'] ?? 1), ...$commercial, 'status' => 'requested', 'created_by' => $request->user()->id,
            ]);
            if (!empty($data['coupon_code']) && $couponId) {
                DB::table('coupons')->where('id', $couponId)->increment('used_count');
                DB::table('coupon_redemptions')->insert(['coupon_id' => $couponId, 'booking_id' => $booking->id, 'customer_organization_id' => $organization->id, 'amount' => $commercial['discount_amount'], 'created_at' => now(), 'updated_at' => now()]);
            }
            $booking->capacityHold()->create(['warehouse_id' => $locked->id, 'capacity_sqm' => $data['capacity_sqm'], 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'status' => 'active', 'expires_at' => now()->addMinutes(30)]);
            $this->customerEvent('booking.requested', 'booking', $booking->public_id, ['booking_id' => $booking->public_id, 'warehouse_id' => $locked->public_id]);

            return $booking;
        });

        return response()->json(['data' => ['id' => $booking->public_id, 'reference' => $booking->reference, 'status' => $booking->status]], 201);
    }

    public function createBooking(Request $request, Quotation $quotation): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($quotation->requirement()->where('customer_organization_id', $organization->id)->exists(), 404);
        abort_unless($quotation->status === 'accepted', 422, 'Accept the quotation before booking.');
        abort_if(Booking::query()->where('quotation_id', $quotation->id)->exists(), 422, 'This quotation already has a booking.');
        $data = $request->validate(['start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'installments_requested' => ['sometimes', 'boolean'], 'installment_count' => ['nullable', 'integer', 'min:2', 'max:24']]);
        $booking = DB::transaction(function () use ($quotation, $organization, $request, $data): Booking {
            $warehouse = $quotation->warehouse()->lockForUpdate()->firstOrFail();
            if (($data['installments_requested'] ?? false) && ! $warehouse->installments_enabled) abort(422, 'This supplier does not accept installment requests for this warehouse.');
            if (($data['installments_requested'] ?? false) && (int) ($data['installment_count'] ?? 1) > (int) $warehouse->max_installments) abort(422, 'The requested installment count exceeds the supplier limit.');
            CapacityHold::query()->where('warehouse_id', $warehouse->id)->where('status', 'active')->where('expires_at', '<=', now())->update(['status' => 'expired', 'released_at' => now()]);
            $reserved = CapacityHold::query()->where('warehouse_id', $warehouse->id)->whereIn('status', ['active', 'allocated'])->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->sum('capacity_sqm');
            abort_if($reserved + (float) $quotation->capacity_sqm > (float) $warehouse->available_capacity_sqm, 422, 'Warehouse capacity is no longer available for these dates.');
            $this->assertDateAvailability($warehouse, $data['start_date'], $data['end_date'], (float) $quotation->capacity_sqm);
            $item = Booking::create(['reference' => 'BKG-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)), 'quotation_id' => $quotation->id, 'customer_organization_id' => $organization->id, 'supplier_organization_id' => $quotation->supplier_organization_id, 'warehouse_id' => $warehouse->id, 'capacity_sqm' => $quotation->capacity_sqm, 'rate' => $quotation->rate, 'rate_period' => $quotation->rate_period, 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'terms_snapshot' => $warehouse->supplier_terms ?: $quotation->terms, 'installments_requested' => (bool) ($data['installments_requested'] ?? false), 'installment_count' => (int) ($data['installment_count'] ?? 1), ...$this->commercial($quotation), 'status' => 'requested', 'created_by' => $request->user()->id]);
            $item->capacityHold()->create(['warehouse_id' => $warehouse->id, 'capacity_sqm' => $item->capacity_sqm, 'start_date' => $item->start_date, 'end_date' => $item->end_date, 'status' => 'active', 'expires_at' => now()->addMinutes(30)]);

            return $item;
        });

        return response()->json(['data' => ['id' => $booking->public_id, 'reference' => $booking->reference, 'status' => $booking->status]], 201);
    }

    public function reviewBooking(Request $request, Booking $booking): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($booking->customer_organization_id === $organization->id, 404);
        abort_unless($booking->status === 'completed', 422, 'A review can be added after the booking is completed.');
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'title' => ['nullable', 'string', 'max:160'], 'comment' => ['nullable', 'string', 'max:2000']]);
        $review = WarehouseReview::updateOrCreate(['booking_id' => $booking->id], [...$data, 'warehouse_id' => $booking->warehouse_id, 'customer_organization_id' => $organization->id, 'created_by' => $request->user()->id, 'status' => 'published']);

        return response()->json(['data' => ['id' => $review->public_id, 'rating' => $review->rating]], 201);
    }

    public function reorderBooking(Request $request, Booking $booking): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($booking->customer_organization_id === $organization->id, 404);
        $data = $request->validate(['required_from' => ['required', 'date', 'after_or_equal:today'], 'required_until' => ['required', 'date', 'after_or_equal:required_from']]);
        $source = $booking->quotation()->with('requirement')->firstOrFail()->requirement;
        $requirement = CustomerRequirement::create(['customer_organization_id' => $organization->id, 'reference' => 'REQ-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)), 'title' => 'Repeat: '.$source->title, 'country' => $source->country, 'emirate' => $source->emirate, 'city' => $source->city, 'storage_type' => $source->storage_type, 'required_capacity_sqm' => $booking->capacity_sqm, 'required_from' => $data['required_from'], 'required_until' => $data['required_until'], 'goods_description' => $source->goods_description, 'handling_requirements' => $source->handling_requirements, 'status' => 'received', 'created_by' => $request->user()->id]);

        return response()->json(['data' => ['id' => $requirement->public_id, 'reference' => $requirement->reference, 'status' => $requirement->status]], 201);
    }

    private function commercial($item): array
    {
        return collect(['subtotal', 'inbound_charge', 'outbound_charge', 'service_charges', 'other_charges', 'discount_amount', 'tax_amount', 'total_amount', 'currency'])->mapWithKeys(fn ($key) => [$key => $item->{$key}])->all();
    }

    public function cancelBooking(Request $request, Booking $booking): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($booking->customer_organization_id === $organization->id, 404);
        abort_unless(in_array($booking->status, ['requested', 'pending_payment', 'confirmed'], true), 422, 'This booking can no longer be cancelled online.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        DB::transaction(function () use ($booking, $data): void {
            $booking->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancellation_reason' => $data['reason']]);
            $booking->capacityHold()->whereIn('status', ['active', 'allocated'])->update(['status' => 'released', 'released_at' => now()]);
        });

        return response()->json(['data' => ['id' => $booking->public_id, 'status' => 'cancelled']]);
    }

    public function payBooking(Request $request, Booking $booking): JsonResponse
    {
        $organization = $this->customer($request);
        abort_unless($booking->customer_organization_id === $organization->id, 404);
        abort_unless($booking->status === 'pending_payment', 422, 'This booking is not awaiting payment.');
        $data = $request->validate(['provider' => ['required', 'string', 'max:40'], 'terms_accepted' => ['required', 'accepted'], 'payment_amount' => ['nullable', 'numeric', 'gt:0'], 'request_installments' => ['sometimes', 'boolean'], 'installment_number' => ['nullable', 'integer', 'min:1', 'max:24'], 'installment_count' => ['nullable', 'integer', 'min:2', 'max:24'], 'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'], 'proof_url' => ['nullable', 'url', 'max:2048'], 'proof_note' => ['nullable', 'string', 'max:2000']]);
        $warehouse = $booking->warehouse()->firstOrFail();
        if (($data['request_installments'] ?? false) && ! $booking->installments_requested) {
            abort_unless($warehouse->installments_enabled, 422, 'This supplier does not accept installment requests for this warehouse.');
            $count = (int) ($data['installment_count'] ?? $warehouse->max_installments);
            abort_if($count > (int) $warehouse->max_installments, 422, 'The requested installment count exceeds the supplier limit.');
            $booking->update(['installments_requested' => true, 'installment_count' => $count]);
        }
        $paid = (float) PaymentIntent::query()->where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount');
        $outstanding = round(max(0, (float) $booking->total_amount - $paid), 2);
        abort_if($outstanding <= 0, 422, 'This booking has already been paid in full.');
        $installmentNumber = (int) ($data['installment_number'] ?? ($booking->installments_requested ? max(1, (int) $booking->installment_count - (int) PaymentIntent::query()->where('booking_id', $booking->id)->count() + 1) : 1));
        if ($booking->installments_requested) {
            abort_unless($warehouse->installments_enabled, 422, 'Installments are not enabled for this warehouse.');
            abort_if($installmentNumber > (int) $booking->installment_count, 422, 'The installment number is outside the agreed plan.');
        }
        $amount = round((float) ($data['payment_amount'] ?? $outstanding), 2);
        abort_if(! $booking->installments_requested && abs($amount - $outstanding) > 0.009, 422, 'This warehouse requires payment of the full outstanding balance.');
        $minimum = $installmentNumber === 1 && $booking->installments_requested ? round((float) $booking->total_amount * ((float) $warehouse->minimum_deposit_percent / 100), 2) : 0;
        abort_if($amount < $minimum, 422, 'The first payment must be at least '.$minimum.' '.$booking->currency.'.');
        abort_if($amount > $outstanding, 422, 'The payment cannot exceed the outstanding balance of '.$outstanding.' '.$booking->currency.'.');
        $paymentSetting = PlatformSetting::query()->where('group', 'payments')->where('key', 'methods')->first()?->value ?? [];
        $method = collect($paymentSetting['methods'] ?? [])->firstWhere('key', $data['provider']);
        $proofRequired = (bool) ($method['proof_required'] ?? in_array($data['provider'], ['manual', 'bank_transfer', 'cash'], true));
        abort_if($proofRequired && ! $request->hasFile('proof') && empty($data['proof_url']) && empty($data['proof_note']), 422, 'Upload a payment proof or enter a payment reference for this payment method.');
        abort_unless($booking->supplier_terms_accepted_at, 422, 'The supplier must approve the booking terms before payment.');
        $proofUrl = $data['proof_url'] ?? null;
        $proofName = null;
        $proofType = null;
        if ($request->hasFile('proof')) {
            $file = $request->file('proof');
            $proofUrl = Storage::disk('public')->url($file->store('payment-proofs', 'public'));
            $proofName = $file->getClientOriginalName();
            $proofType = $file->getMimeType();
        }
        $isDemo = $data['provider'] === 'demo_gateway';
        $payment = PaymentIntent::firstOrCreate(['idempotency_key' => 'booking-payment-'.$booking->public_id.'-'.$installmentNumber], ['booking_id' => $booking->id, 'provider' => $data['provider'], 'amount' => $amount, 'currency' => $booking->currency, 'status' => $isDemo ? 'succeeded' : 'pending', 'provider_reference' => $isDemo ? 'DEMO-PAY-'.str()->upper(str()->random(8)) : null, 'metadata' => ['booking_reference' => $booking->reference, 'installment_number' => $installmentNumber, 'outstanding_before' => $outstanding], 'proof_url' => $proofUrl, 'proof_name' => $proofName, 'proof_type' => $proofType, 'proof_uploaded_at' => $proofUrl ? now() : null, 'proof_note' => $data['proof_note'] ?? null, 'completed_at' => $isDemo ? now() : null, 'created_by' => $request->user()->id]);
        DB::transaction(function () use ($booking, $payment, $request): void {
            $hold = $booking->capacityHold()->lockForUpdate()->firstOrFail();
            abort_if($hold->status !== 'active' || $hold->expires_at->isPast(), 422, 'The payment window has expired. Please request the booking again.');
            $hold->update(['status' => 'allocated', 'allocated_at' => now()]);
            $booking->update(['customer_terms_accepted_at' => now(), 'customer_terms_accepted_by' => $request->user()->id, 'status' => 'payment_review']);
            if ($payment->status === 'succeeded') {
                $booking->update(['amount_paid' => PaymentIntent::query()->where('booking_id', $booking->id)->where('status', 'succeeded')->sum('amount')]);
            }
        });
        $this->customerEvent('booking.payment_submitted', 'booking', $booking->public_id, ['booking_id' => $booking->public_id, 'status' => 'payment_review']);
        return response()->json(['data' => ['booking_id' => $booking->public_id, 'payment_id' => $payment->public_id, 'status' => 'payment_review']]);
    }

    private function warehouseRequirement(Request $request, Organization $organization, Warehouse $warehouse, array $data, string $prefix): CustomerRequirement
    {
        return CustomerRequirement::create([
            'customer_organization_id' => $organization->id, 'reference' => 'REQ-'.now()->format('Ymd').'-'.str()->upper(str()->random(6)),
            'title' => $prefix.': '.$warehouse->name, 'country' => $warehouse->country, 'emirate' => $warehouse->emirate, 'city' => $warehouse->city,
            'storage_type' => $warehouse->storage_type, 'required_capacity_sqm' => $data['capacity_sqm'], 'required_from' => $data['start_date'],
            'required_until' => $data['end_date'], 'goods_description' => $data['goods_description'] ?? null,
            'handling_requirements' => $data['message'] ?? null, 'status' => 'converted', 'created_by' => $request->user()->id,
        ]);
    }

    private function assertDateAvailability(Warehouse $warehouse, string $start, string $end, float $requested): void
    {
        $overrides = DB::table('warehouse_availability')->where('warehouse_id', $warehouse->id)->whereBetween('date', [$start, $end])->get()->keyBy('date');
        $holds = DB::table('capacity_holds')->where('warehouse_id', $warehouse->id)->where(function ($query): void { $query->where('status', 'allocated')->orWhere(fn ($active) => $active->where('status', 'active')->where('expires_at', '>', now())); })->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->get();
        for ($day = now()->parse($start); $day->lte(now()->parse($end)); $day->addDay()) {
            $date = $day->toDateString(); $override = $overrides->get($date);
            abort_if($override?->is_blocked, 422, "Warehouse is blocked on {$date}.");
            $reserved = (float) $holds->filter(fn ($hold) => (string) $hold->start_date <= $date && (string) $hold->end_date >= $date)->sum('capacity_sqm');
            $available = (float) ($override?->available_capacity_sqm ?? $warehouse->available_capacity_sqm);
            abort_if($reserved + $requested > $available, 422, "Warehouse capacity is no longer available on {$date}.");
        }
    }

    private function warehouseCommercial(Warehouse $warehouse, float $capacity, ?string $date = null): array
    {
        $rate = $this->warehouseRate($warehouse, $date);
        $subtotal = round($rate * $capacity, 2);
        $inbound = (float) ($warehouse->inbound_handling_fee ?? $warehouse->handling_fee ?? 0);
        $outbound = (float) ($warehouse->outbound_handling_fee ?? $warehouse->handling_fee ?? 0);
        $other = (float) ($warehouse->other_charges ?? 0);
        $beforeTax = $subtotal + $inbound + $outbound + $other;
        $tax = round($beforeTax * 0.05, 2);

        return ['subtotal' => $subtotal, 'inbound_charge' => $inbound, 'outbound_charge' => $outbound, 'service_charges' => 0, 'other_charges' => $other, 'discount_amount' => 0, 'tax_amount' => $tax, 'total_amount' => $beforeTax + $tax, 'currency' => 'AED'];
    }

    private function warehouseRate(Warehouse $warehouse, ?string $date = null): float
    {
        if ($date) {
            $override = DB::table('warehouse_availability')->where('warehouse_id', $warehouse->id)->where('date', $date)->value('rate_override');
            if ($override !== null) return (float) $override;
        }
        return (float) ($warehouse->indicative_rate ?? 0);
    }

    private function applyCoupon(array $commercial, ?string $code): array
    {
        if (!$code) return $commercial;
        $coupon = DB::table('coupons')->where('code', strtoupper($code))->where('active', true)->lockForUpdate()->first();
        abort_unless($coupon && (!$coupon->starts_at || now()->gte($coupon->starts_at)) && (!$coupon->expires_at || now()->lte($coupon->expires_at)) && (!$coupon->usage_limit || $coupon->used_count < $coupon->usage_limit) && $commercial['subtotal'] >= $coupon->minimum_amount, 422, 'This coupon is not valid for this checkout.');
        $discount = $coupon->discount_type === 'percent' ? round($commercial['subtotal'] * $coupon->discount_value / 100, 2) : min((float) $coupon->discount_value, (float) $commercial['subtotal']);
        $taxable = $commercial['subtotal'] + $commercial['inbound_charge'] + $commercial['outbound_charge'] + $commercial['other_charges'] - $discount;
        $commercial['discount_amount'] = $discount; $commercial['tax_amount'] = round(max(0, $taxable) * .05, 2); $commercial['total_amount'] = round(max(0, $taxable) + $commercial['tax_amount'], 2); $commercial['coupon_id'] = $coupon->id;
        return $commercial;
    }

    private function customerEvent(string $name, string $type, string $id, array $payload): void
    {
        $eventId = (string) str()->ulid();
        DB::table('event_outbox')->insert(['id' => $eventId, 'event_name' => $name, 'aggregate_type' => $type, 'aggregate_id' => $id, 'payload' => json_encode($payload), 'deduplication_key' => $name.':'.$id.':'.$eventId, 'occurred_at' => now(), 'available_at' => now()]);
    }

    private function customer(Request $request): Organization
    {
        return $request->user()->memberships()->where('status', 'active')->whereHas('organization', fn ($query) => $query->where('type', 'customer')->where('status', 'active'))->with('organization')->firstOrFail()->organization;
    }
}
