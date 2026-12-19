<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CustomerRequirement;
use App\Models\Organization;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_intent_is_idempotent_and_separate_from_booking_status(): void
    {
        $admin = User::factory()->create();
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => $admin->id, 'role_key' => 'platform_admin', 'status' => 'active']);
        $customer = Organization::create(['name' => 'Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Supplier', 'type' => 'supplier', 'status' => 'active']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-1', 'name' => 'Warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 500, 'rate_period' => 'month', 'status' => 'published']);
        $requirement = CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-1', 'title' => 'Space', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 100, 'status' => 'quoted']);
        $quote = Quotation::create(['reference' => 'Q-1', 'customer_requirement_id' => $requirement->id, 'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $supplier->id, 'capacity_sqm' => 100, 'rate' => 40, 'rate_period' => 'month', 'subtotal' => 4000, 'tax_amount' => 200, 'total_amount' => 4200, 'currency' => 'AED', 'valid_until' => '2026-12-31', 'status' => 'accepted']);
        $booking = Booking::create(['reference' => 'B-1', 'quotation_id' => $quote->id, 'customer_organization_id' => $customer->id, 'supplier_organization_id' => $supplier->id, 'warehouse_id' => $warehouse->id, 'capacity_sqm' => 100, 'start_date' => '2026-11-01', 'end_date' => '2027-10-31', 'total_amount' => 4200, 'currency' => 'AED', 'status' => 'confirmed']);
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken, 'X-Organization-ID' => $platform->public_id];
        $payload = ['booking_id' => $booking->public_id, 'provider' => 'manual', 'idempotency_key' => 'booking-B-1-payment-1'];
        $created = $this->postJson('/api/v1/admin/payments', $payload, $headers)->assertCreated()->assertJsonPath('data.amount', '4200.00');
        $this->postJson('/api/v1/admin/payments', $payload, $headers)->assertOk()->assertJsonPath('data.id', $created->json('data.id'));
        $this->patchJson('/api/v1/admin/payments/'.$created->json('data.id').'/status', ['status' => 'succeeded', 'provider_reference' => 'manual-001'], $headers)->assertOk()->assertJsonPath('data.status', 'succeeded');
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
        $this->assertDatabaseCount('payment_intents', 1);
    }
}
