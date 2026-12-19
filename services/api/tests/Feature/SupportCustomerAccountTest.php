<?php
namespace Tests\Feature;
use App\Models\{BillingInvoice,Booking,BookingContract,CustomerRequirement,Quotation,Organization,User,Warehouse};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SupportCustomerAccountTest extends TestCase
{
    use RefreshDatabase;
    public function test_only_verified_customer_organization_bookings_and_invoices_are_returned(): void
    {
        config()->set('services.support.integration_token', 'test-token');
        $user = User::factory()->create(['phone' => '+971500000000', 'phone_verified_at' => now()]);
        $customer = Organization::create(['name'=>'Customer','type'=>'customer','status'=>'active']);
        $other = Organization::create(['name'=>'Other','type'=>'customer','status'=>'active']);
        $supplier = Organization::create(['name'=>'Supplier','type'=>'supplier','status'=>'active']);
        $customer->memberships()->create(['user_id'=>$user->id,'role_key'=>'customer_owner','status'=>'active']);
        $warehouse = Warehouse::create(['supplier_organization_id'=>$supplier->id,'reference'=>'WH-1','name'=>'Warehouse','emirate'=>'Dubai','city'=>'Dubai','storage_type'=>'ambient','total_capacity_sqm'=>1000,'available_capacity_sqm'=>500,'status'=>'published']);
        $base = ['supplier_organization_id'=>$supplier->id,'warehouse_id'=>$warehouse->id,'capacity_sqm'=>100,'rate'=>50,'rate_period'=>'month','start_date'=>'2026-01-01','end_date'=>'2027-01-01','subtotal'=>5000,'total_amount'=>5000,'currency'=>'AED','status'=>'active'];
        $createBooking = function ($owner, $ref) use ($base, $warehouse, $supplier) {
            $requirement = CustomerRequirement::create(['customer_organization_id'=>$owner->id,'reference'=>'REQ-'.$ref,'title'=>'Storage','emirate'=>'Dubai','storage_type'=>'ambient','required_capacity_sqm'=>100,'status'=>'quoted']);
            $quote = Quotation::create(['reference'=>'Q-'.$ref,'customer_requirement_id'=>$requirement->id,'warehouse_id'=>$warehouse->id,'supplier_organization_id'=>$supplier->id,'capacity_sqm'=>100,'rate'=>50,'rate_period'=>'month','subtotal'=>5000,'total_amount'=>5000,'currency'=>'AED','valid_until'=>'2027-01-01','status'=>'accepted']);
            return Booking::create($base + ['customer_organization_id'=>$owner->id,'reference'=>$ref,'quotation_id'=>$quote->id]);
        };
        $mine = $createBooking($customer, 'MINE');
        $createBooking($other, 'OTHER');
        $contract = BookingContract::create(['booking_id'=>$mine->id,'customer_organization_id'=>$customer->id,'supplier_organization_id'=>$supplier->id,'start_date'=>'2026-01-01','status'=>'draft']);
        BillingInvoice::create(['contract_id'=>$contract->id,'period_start'=>'2026-01-01','period_end'=>'2026-01-31','booking_id'=>$mine->id,'number'=>'INV-1','status'=>'issued','due_date'=>'2026-01-01','subtotal'=>5000,'total_amount'=>5000,'amount_paid'=>1000,'currency'=>'AED']);
        $path = '/api/v1/integrations/support/customer-account?phone=%2B971500000000';
        $headers = ['X-Support-Integration-Token'=>'test-token'];
        $this->getJson($path)->assertUnauthorized();
        $this->getJson($path, $headers)->assertOk()->assertJsonPath('meta.verified', true)->assertJsonCount(1, 'data.bookings')->assertJsonPath('data.bookings.0.reference','MINE')->assertJsonPath('data.bookings.0.invoices.0.amount_due',4000);
        $user->update(['phone_verified_at'=>null]);
        $this->getJson($path, $headers)->assertOk()->assertJsonPath('meta.verified', false)->assertJsonPath('data', null);
    }
}
