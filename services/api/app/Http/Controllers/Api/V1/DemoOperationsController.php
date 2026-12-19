<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DemoOperationsController extends Controller
{
    public function coupons(Request $request): JsonResponse
    {
        return response()->json(['data' => DB::table('coupons')->latest()->limit(100)->get()]);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60'], 'discount_type' => ['required', Rule::in(['fixed', 'percent'])], 'discount_value' => ['required', 'numeric', 'gt:0'], 'minimum_amount' => ['nullable', 'numeric', 'min:0'], 'usage_limit' => ['nullable', 'integer', 'min:1'], 'expires_at' => ['nullable', 'date']]);
        $id = (string) str()->ulid(); $row = [...$data, 'public_id' => $id, 'code' => strtoupper($data['code']), 'minimum_amount' => $data['minimum_amount'] ?? 0, 'created_at' => now(), 'updated_at' => now()];
        DB::table('coupons')->insert($row);
        return response()->json(['data' => DB::table('coupons')->where('public_id', $id)->first()], 201);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string'], 'amount' => ['required', 'numeric', 'gt:0']]);
        $coupon = DB::table('coupons')->where('code', strtoupper($data['code']))->where('active', true)->first();
        abort_unless($coupon && (!$coupon->starts_at || now()->gte($coupon->starts_at)) && (!$coupon->expires_at || now()->lte($coupon->expires_at)) && (!$coupon->usage_limit || $coupon->used_count < $coupon->usage_limit) && $data['amount'] >= $coupon->minimum_amount, 422, 'This coupon is not valid for this checkout.');
        $discount = $coupon->discount_type === 'percent' ? round($data['amount'] * $coupon->discount_value / 100, 2) : min((float) $coupon->discount_value, (float) $data['amount']);
        return response()->json(['data' => ['code' => $coupon->code, 'discount' => $discount, 'total' => round($data['amount'] - $discount, 2)]]);
    }

    public function banners(Request $request): JsonResponse
    {
        return response()->json(['data' => DB::table('home_banners')->orderBy('sort_order')->get()]);
    }

    public function storeBanner(Request $request): JsonResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'body' => ['nullable', 'string', 'max:2000'], 'image_url' => ['nullable', 'url'], 'link_url' => ['nullable', 'url'], 'sort_order' => ['nullable', 'integer', 'min:0'], 'active' => ['nullable', 'boolean']]);
        $id = (string) str()->ulid(); DB::table('home_banners')->insert([...$data, 'public_id' => $id, 'sort_order' => $data['sort_order'] ?? 0, 'active' => $data['active'] ?? true, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => DB::table('home_banners')->where('public_id', $id)->first()], 201);
    }

    public function reviews(Request $request): JsonResponse
    {
        return response()->json(['data' => DB::table('warehouse_reviews')->latest()->limit(100)->get()]);
    }

    public function moderateReview(Request $request, string $review): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['published', 'rejected', 'pending'])]]);
        DB::table('warehouse_reviews')->where('public_id', $review)->update(['status' => $data['status'], 'updated_at' => now()]);
        return response()->json(['data' => ['id' => $review, 'status' => $data['status']]]);
    }

    public function financials(Request $request): JsonResponse
    {
        $invoices = DB::table('invoices')->join('bookings', 'bookings.id', '=', 'invoices.booking_id')->select('invoices.*', 'bookings.reference as booking_reference')->latest('invoices.created_at')->limit(100)->get();
        $payouts = DB::table('supplier_payouts')->latest()->limit(100)->get();
        $contracts = DB::table('booking_contracts')->join('bookings', 'bookings.id', '=', 'booking_contracts.booking_id')->select('booking_contracts.*', 'bookings.reference as booking_reference')->latest('booking_contracts.created_at')->limit(100)->get();
        $billingInvoices = DB::table('billing_invoices')->join('bookings', 'bookings.id', '=', 'billing_invoices.booking_id')->select('billing_invoices.*', 'bookings.reference as booking_reference')->latest('billing_invoices.created_at')->limit(100)->get();
        $ledger = DB::table('finance_ledger_entries')->latest('created_at')->limit(200)->get();
        return response()->json(['data' => ['invoices' => $invoices, 'payouts' => $payouts, 'contracts' => $contracts, 'billing_invoices' => $billingInvoices, 'ledger' => $ledger]]);
    }

    public function generateInvoice(Request $request, string $booking): JsonResponse
    {
        $item = DB::table('bookings')->where('public_id', $booking)->firstOrFail();
        $id = (string) str()->ulid(); $number = 'INV-'.now()->format('Ymd').'-'.str()->upper(str()->random(6));
        DB::table('invoices')->insert(['public_id' => $id, 'booking_id' => $item->id, 'number' => $number, 'subtotal' => $item->subtotal, 'tax_amount' => $item->tax_amount, 'total_amount' => $item->total_amount, 'currency' => $item->currency, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('supplier_payouts')->insert(['public_id' => (string) str()->ulid(), 'booking_id' => $item->id, 'supplier_organization_id' => $item->supplier_organization_id, 'gross_amount' => $item->total_amount, 'commission_amount' => round($item->total_amount * .1, 2), 'net_amount' => round($item->total_amount * .9, 2), 'currency' => $item->currency, 'status' => 'pending', 'reference' => $number, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => ['number' => $number]], 201);
    }

    public function availability(Request $request, string $warehouse): JsonResponse
    {
        $warehouseId = DB::table('warehouses')->where('public_id', $warehouse)->value('id');
        abort_unless($warehouseId, 404);
        $from = $request->query('from', now()->startOfMonth()->toDateString()); $to = $request->query('to', now()->endOfMonth()->toDateString());
        $capacity = (float) DB::table('warehouses')->where('id', $warehouseId)->value('available_capacity_sqm');
        for ($day = now()->parse($from); $day->lte(now()->parse($to)); $day->addDay()) {
            DB::table('warehouse_availability')->updateOrInsert(['warehouse_id' => $warehouseId, 'date' => $day->toDateString()], ['public_id' => (string) str()->ulid(), 'available_capacity_sqm' => $capacity, 'updated_at' => now(), 'created_at' => now()]);
        }
        return response()->json(['data' => DB::table('warehouse_availability')->where('warehouse_id', $warehouseId)->whereBetween('date', [$from, $to])->orderBy('date')->get()]);
    }

    public function documents(Request $request, string $warehouse): JsonResponse
    {
        return response()->json(['data' => DB::table('supplier_documents')->where('warehouse_id', DB::table('warehouses')->where('public_id', $warehouse)->value('id'))->orderBy('expires_at')->get()]);
    }

    public function storeDocument(Request $request, string $warehouse): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'type' => ['required', 'string', 'max:60'], 'url' => ['required', 'url'], 'expires_at' => ['nullable', 'date']]);
        $id = (string) str()->ulid(); DB::table('supplier_documents')->insert([...$data, 'public_id' => $id, 'warehouse_id' => DB::table('warehouses')->where('public_id', $warehouse)->value('id'), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => ['id' => $id]], 201);
    }

    public function updatePayout(Request $request, string $payout): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['pending', 'approved', 'paid', 'reconciled'])], 'reference' => ['nullable', 'string', 'max:80']]);
        $row = DB::table('supplier_payouts')->where('public_id', $payout)->firstOrFail();
        DB::table('supplier_payouts')->where('id', $row->id)->update(['status' => $data['status'], 'reference' => $data['reference'] ?? $row->reference, 'updated_at' => now()]);
        return response()->json(['data' => ['id' => $payout, 'status' => $data['status']]]);
    }
}
