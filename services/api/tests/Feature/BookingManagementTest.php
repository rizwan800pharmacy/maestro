<?php

namespace Tests\Feature;

use App\Models\CustomerRequirement;
use App\Models\Booking;
use App\Models\Organization;
use App\Models\PaymentIntent;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepted_quotation_creates_separately_confirmed_booking(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customer = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        $requirement = CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-1', 'title' => 'Space', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 100, 'status' => 'quoted']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-1', 'name' => 'Warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 500, 'rate_period' => 'month', 'status' => 'published']);
        $quote = Quotation::create(['reference' => 'Q-1', 'customer_requirement_id' => $requirement->id, 'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $supplier->id, 'capacity_sqm' => 100, 'rate' => 40, 'rate_period' => 'month', 'subtotal' => 4000, 'tax_amount' => 200, 'total_amount' => 4200, 'currency' => 'AED', 'valid_until' => '2026-12-31', 'status' => 'accepted']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];
        $created = $this->postJson('/api/v1/admin/bookings', ['quotation_id' => $quote->public_id, 'reference' => 'B-2026-001', 'start_date' => '2026-11-01', 'end_date' => '2027-10-31'], $headers)->assertCreated()->assertJsonPath('data.status', 'requested')->assertJsonPath('data.hold_status', 'active');
        $id = $created->json('data.id');
        Booking::where('public_id', $id)->update(['status' => 'payment_review', 'supplier_terms_accepted_at' => now(), 'customer_terms_accepted_at' => now()]);
        $booking = Booking::where('public_id', $id)->firstOrFail();
        PaymentIntent::create(['booking_id' => $booking->id, 'idempotency_key' => 'test-payment-'.$id, 'provider' => 'manual', 'amount' => $booking->total_amount, 'currency' => $booking->currency, 'status' => 'succeeded', 'completed_at' => now(), 'created_by' => $admin->id]);
        // The customer payment flow allocates the hold before admin confirmation.
        $booking->capacityHold()->update(['status' => 'allocated', 'allocated_at' => now()]);
        $this->patchJson("/api/v1/admin/bookings/{$id}/status", ['status' => 'confirmed'], $headers)->assertOk()->assertJsonPath('data.status', 'confirmed')->assertJsonPath('data.hold_status', 'allocated');
        $this->patchJson("/api/v1/admin/bookings/{$id}/status", ['status' => 'requested'], $headers)->assertUnprocessable();
        $this->assertDatabaseHas('event_outbox', ['aggregate_id' => $id, 'event_name' => 'booking.status.updated']);
    }
}
