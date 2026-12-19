<?php

namespace Tests\Feature;

use App\Models\CustomerRequirement;
use App\Models\Booking;
use App\Models\InAppNotification;
use App\Models\Organization;
use App\Models\Quotation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_dashboard_only_returns_customers_own_records(): void
    {
        $user = User::factory()->create();
        $customer = Organization::create(['name' => 'Gulf Trading', 'type' => 'customer', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $other = Organization::create(['name' => 'Other Customer', 'type' => 'customer', 'status' => 'active']);
        CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-OWN', 'title' => 'Owned requirement', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 100, 'status' => 'qualified']);
        CustomerRequirement::create(['customer_organization_id' => $other->id, 'reference' => 'REQ-OTHER', 'title' => 'Other requirement', 'emirate' => 'Sharjah', 'storage_type' => 'cold', 'required_capacity_sqm' => 200, 'status' => 'qualified']);

        $this->getJson('/api/v1/account/dashboard', ['Authorization' => 'Bearer '.$user->createToken('web')->plainTextToken])
            ->assertOk()->assertJsonPath('data.organization.name', 'Gulf Trading')->assertJsonCount(1, 'data.requirements')->assertJsonPath('data.requirements.0.reference', 'REQ-OWN')->assertJsonStructure(['data' => ['finance' => ['invoices', 'billing_invoices', 'contracts']]]);
    }

    public function test_customer_can_submit_a_requirement_for_their_organization(): void
    {
        $user = User::factory()->create();
        $customer = Organization::create(['name' => 'New Customer', 'type' => 'customer', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);

        $this->postJson('/api/v1/account/requirements', ['title' => 'Dubai warehouse request', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 500, 'required_from' => '2026-11-01', 'required_until' => '2027-10-31'], ['Authorization' => 'Bearer '.$user->createToken('web')->plainTextToken])
            ->assertCreated()->assertJsonPath('data.status', 'received');

        $this->assertDatabaseHas('customer_requirements', ['customer_organization_id' => $customer->id, 'required_capacity_sqm' => 500, 'status' => 'received']);
    }

    public function test_customer_owner_can_invite_and_suspend_a_team_member(): void
    {
        $owner = User::factory()->create(['email' => 'owner-team@test.local']);
        $customer = Organization::create(['name' => 'Team Customer', 'type' => 'customer', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $owner->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $headers = ['Authorization' => 'Bearer '.$owner->createToken('web')->plainTextToken];
        $invite = $this->postJson('/api/v1/organization/team', ['name' => 'Operations User', 'email' => 'ops-team@test.local'], $headers)->assertCreated()->assertJsonPath('data.role', 'customer_member');
        $this->patchJson('/api/v1/organization/team/'.$invite->json('data.user_id'), ['status' => 'inactive'], $headers)->assertOk()->assertJsonPath('data.status', 'inactive');
    }

    public function test_customer_can_only_mark_their_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $customer = Organization::create(['name' => 'Notification Customer', 'type' => 'customer', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $own = InAppNotification::create(['user_id' => $user->id, 'event_name' => 'booking.updated', 'title' => 'Booking updated', 'body' => 'Your booking is confirmed.']);
        $foreign = InAppNotification::create(['user_id' => $other->id, 'event_name' => 'booking.updated', 'title' => 'Private update', 'body' => 'Another account notification.']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('web')->plainTextToken];

        $this->patchJson("/api/v1/account/notifications/{$own->id}/read", [], $headers)->assertOk()->assertJsonPath('data.id', $own->id);
        $this->patchJson("/api/v1/account/notifications/{$foreign->id}/read", [], $headers)->assertNotFound();

        $this->assertNotNull($own->fresh()->read_at);
        $this->assertNull($foreign->fresh()->read_at);
    }

    public function test_customer_saved_warehouses_are_synchronized_and_private(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $customer = Organization::create(['name' => 'Saving Customer', 'type' => 'customer', 'status' => 'active']);
        $otherCustomer = Organization::create(['name' => 'Other Saving Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Published Supplier', 'type' => 'supplier', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $otherCustomer->memberships()->create(['user_id' => $otherUser->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-SAVED', 'name' => 'Saved warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 800, 'rate_period' => 'month', 'status' => 'published']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('web')->plainTextToken];

        $this->postJson("/api/v1/account/saved-warehouses/{$warehouse->reference}", [], $headers)->assertCreated()->assertJsonPath('data.saved', true);
        $this->getJson('/api/v1/account/saved-warehouses', $headers)->assertOk()->assertJsonPath('data.0', 'WH-SAVED');
        Sanctum::actingAs($otherUser);
        $this->getJson('/api/v1/account/saved-warehouses')->assertOk()->assertJsonCount(0, 'data');
        Sanctum::actingAs($user);
        $this->deleteJson("/api/v1/account/saved-warehouses/{$warehouse->reference}", [], $headers)->assertOk()->assertJsonPath('data.saved', false);
        $this->assertDatabaseCount('saved_warehouses', 0);
    }

    public function test_customer_accepts_a_quote_and_creates_and_cancels_own_booking(): void
    {
        $user = User::factory()->create();
        $customer = Organization::create(['name' => 'Booking Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Booking Supplier', 'type' => 'supplier', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $requirement = CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-PORTAL', 'title' => 'Portal booking', 'emirate' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 100, 'status' => 'quoted']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-PORTAL', 'name' => 'Portal warehouse', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 800, 'rate_period' => 'month', 'status' => 'published']);
        $quote = Quotation::create(['reference' => 'Q-PORTAL', 'customer_requirement_id' => $requirement->id, 'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $supplier->id, 'capacity_sqm' => 100, 'rate' => 20, 'rate_period' => 'month', 'subtotal' => 2000, 'tax_amount' => 100, 'total_amount' => 2100, 'currency' => 'AED', 'valid_until' => now()->addMonth(), 'status' => 'submitted']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('web')->plainTextToken];

        $this->patchJson("/api/v1/account/quotations/{$quote->public_id}", ['status' => 'accepted'], $headers)->assertOk()->assertJsonPath('data.status', 'accepted');
        $booking = $this->postJson("/api/v1/account/quotations/{$quote->public_id}/bookings", ['start_date' => now()->addWeek()->toDateString(), 'end_date' => now()->addMonths(6)->toDateString()], $headers)->assertCreated()->assertJsonPath('data.status', 'requested');
        $this->patchJson('/api/v1/account/bookings/'.$booking->json('data.id').'/cancel', ['reason' => 'Plans changed'], $headers)->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('capacity_holds', ['status' => 'released']);
    }

    public function test_customer_negotiates_reorders_and_reviews_with_price_snapshot(): void
    {
        $user = User::factory()->create();
        $customer = Organization::create(['name' => 'Repeat Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Snapshot Supplier', 'type' => 'supplier', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $requirement = CustomerRequirement::create(['customer_organization_id' => $customer->id, 'reference' => 'REQ-SNAPSHOT', 'title' => 'Snapshot booking', 'country' => 'AE', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'required_capacity_sqm' => 50, 'goods_description' => 'Cartons', 'status' => 'quoted']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-SNAPSHOT', 'name' => 'Snapshot warehouse', 'country' => 'AE', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 800, 'rate_period' => 'month', 'status' => 'published']);
        $quote = Quotation::create(['reference' => 'Q-SNAPSHOT', 'customer_requirement_id' => $requirement->id, 'warehouse_id' => $warehouse->id, 'supplier_organization_id' => $supplier->id, 'capacity_sqm' => 50, 'rate' => 20, 'rate_period' => 'month', 'subtotal' => 1000, 'inbound_charge' => 75, 'outbound_charge' => 80, 'service_charges' => 30, 'other_charges' => 15, 'tax_amount' => 60, 'total_amount' => 1260, 'currency' => 'AED', 'valid_until' => now()->addMonth(), 'status' => 'submitted']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('web')->plainTextToken];

        $this->postJson("/api/v1/account/quotations/{$quote->public_id}/counter-offers", ['proposed_amount' => 1150, 'message' => 'Please review'], $headers)->assertCreated()->assertJsonPath('data.status', 'countered');
        $this->assertDatabaseHas('quotation_negotiations', ['quotation_id' => $quote->id, 'proposed_amount' => 1150, 'party' => 'customer']);
        $quote->update(['status' => 'accepted']);
        $response = $this->postJson("/api/v1/account/quotations/{$quote->public_id}/bookings", ['start_date' => now()->addWeek()->toDateString(), 'end_date' => now()->addMonth()->toDateString()], $headers)->assertCreated();
        $booking = Booking::query()->where('public_id', $response->json('data.id'))->firstOrFail();
        $this->assertSame('75.00', $booking->inbound_charge);
        $this->assertSame('80.00', $booking->outbound_charge);
        $booking->update(['status' => 'completed']);
        $this->postJson("/api/v1/account/bookings/{$booking->public_id}/review", ['rating' => 5, 'comment' => 'Reliable facility'], $headers)->assertCreated()->assertJsonPath('data.rating', 5);
        $this->postJson("/api/v1/account/bookings/{$booking->public_id}/reorder", ['required_from' => now()->addMonths(2)->toDateString(), 'required_until' => now()->addMonths(3)->toDateString()], $headers)->assertCreated()->assertJsonPath('data.status', 'received');
        $this->assertDatabaseHas('warehouse_reviews', ['booking_id' => $booking->id, 'rating' => 5]);
        $this->assertDatabaseHas('customer_requirements', ['title' => 'Repeat: Snapshot booking', 'required_capacity_sqm' => 50]);
    }

    public function test_customer_can_counter_offer_or_request_booking_from_a_published_warehouse(): void
    {
        $user = User::factory()->create();
        $customer = Organization::create(['name' => 'Direct Customer', 'type' => 'customer', 'status' => 'active']);
        $supplier = Organization::create(['name' => 'Direct Supplier', 'type' => 'supplier', 'status' => 'active']);
        $customer->memberships()->create(['user_id' => $user->id, 'role_key' => 'customer_owner', 'status' => 'active']);
        $warehouse = Warehouse::create(['supplier_organization_id' => $supplier->id, 'reference' => 'WH-DIRECT', 'name' => 'Direct warehouse', 'country' => 'AE', 'emirate' => 'Dubai', 'city' => 'Dubai', 'storage_type' => 'ambient', 'total_capacity_sqm' => 1000, 'available_capacity_sqm' => 800, 'indicative_rate' => 20, 'rate_period' => 'month', 'inbound_handling_fee' => 50, 'outbound_handling_fee' => 60, 'status' => 'published']);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('mobile')->plainTextToken];
        $dates = ['capacity_sqm' => 100, 'start_date' => now()->addWeek()->toDateString(), 'end_date' => now()->addMonth()->toDateString(), 'goods_description' => 'Retail cartons'];

        $this->postJson("/api/v1/account/warehouses/{$warehouse->public_id}/counter-offers", [...$dates, 'proposed_amount' => 1800, 'message' => 'Please review this total'], $headers)
            ->assertCreated()->assertJsonPath('data.status', 'countered');
        $this->assertDatabaseHas('quotation_negotiations', ['proposed_amount' => 1800, 'party' => 'customer', 'status' => 'pending']);

        $bookingResponse = $this->postJson("/api/v1/account/warehouses/{$warehouse->public_id}/bookings", [...$dates, 'capacity_sqm' => 120, 'message' => 'Need two loading slots'], $headers)
            ->assertCreated()->assertJsonPath('data.status', 'requested');
        $this->assertDatabaseHas('bookings', ['public_id' => $bookingResponse->json('data.id'), 'warehouse_id' => $warehouse->id, 'capacity_sqm' => 120, 'status' => 'requested']);
        $this->assertDatabaseHas('capacity_holds', ['warehouse_id' => $warehouse->id, 'capacity_sqm' => 120, 'status' => 'active']);
    }
}
