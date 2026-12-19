<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $booking = DB::table('bookings')->where('reference', 'BKG-20261018-WPUIYL')->first();
        if (! $booking) return;

        $start = '2026-11-01';
        $end = '2027-10-31';
        DB::table('bookings')->where('id', $booking->id)->update([
            'status' => 'active', 'start_date' => $start, 'end_date' => $end,
            'confirmed_at' => now(), 'admin_approved_at' => now(), 'supplier_terms_accepted_at' => now(),
            'customer_terms_accepted_at' => now(), 'updated_at' => now(),
        ]);
        // Keep the central warehouse availability consistent with the active rental.
        DB::table('warehouses')->where('id', $booking->warehouse_id)->update(['available_capacity_sqm' => 4200, 'status' => 'published', 'published_at' => now(), 'updated_at' => now()]);

        $contract = DB::table('booking_contracts')->where('booking_id', $booking->id)->first();
        if (! $contract) {
            $contractId = DB::table('booking_contracts')->insertGetId([
                'public_id' => (string) Str::ulid(), 'booking_id' => $booking->id,
                'customer_organization_id' => $booking->customer_organization_id, 'supplier_organization_id' => $booking->supplier_organization_id,
                'status' => 'active', 'billing_frequency' => 'monthly', 'start_date' => $start, 'end_date' => $end,
                'recurring_amount' => 126000, 'deposit_amount' => 13235.88, 'currency' => 'AED', 'grace_days' => 7,
                'cancellation_notice_days' => 30, 'auto_renew' => true, 'next_invoice_date' => '2026-12-01',
                'terms' => json_encode(['demo' => true, 'note' => 'Active LOGISTI demo rental']), 'created_by' => $booking->created_by,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $contractId = $contract->id;
            DB::table('booking_contracts')->where('id', $contractId)->update(['status' => 'active', 'updated_at' => now()]);
        }
        if (! DB::table('billing_invoices')->where('number', 'INV-DEMO-2026-001')->exists()) {
            DB::table('billing_invoices')->insert([
                'public_id' => (string) Str::ulid(), 'contract_id' => $contractId, 'booking_id' => $booking->id,
                'number' => 'INV-DEMO-2026-001', 'period_start' => $start, 'period_end' => '2026-11-30', 'due_date' => '2026-12-07',
                'status' => 'issued', 'subtotal' => 126000, 'tax_amount' => 6300, 'discount_amount' => 0,
                'total_amount' => 132300, 'amount_paid' => 0, 'currency' => 'AED', 'issued_at' => now(),
                'metadata' => json_encode(['demo' => true]), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $booking = DB::table('bookings')->where('reference', 'BKG-20261018-WPUIYL')->first();
        if (! $booking) return;
        DB::table('billing_invoices')->where('number', 'INV-DEMO-2026-001')->delete();
        DB::table('booking_contracts')->where('booking_id', $booking->id)->delete();
        DB::table('bookings')->where('id', $booking->id)->update(['status' => 'pending_payment', 'confirmed_at' => null, 'admin_approved_at' => null, 'supplier_terms_accepted_at' => null, 'customer_terms_accepted_at' => null]);
    }
};
