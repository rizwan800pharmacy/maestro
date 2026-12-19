<?php
namespace Tests\Unit;
use App\Models\{Contact,Conversation};
use App\Services\Logisti\CustomerAccountMenu;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class CustomerAccountMenuTest extends TestCase
{
    public function test_overdue_payment_details_and_menu_are_shown_for_verified_account(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test');
        $id = '01M8KSAV4J7W6FHS544VN4V8MG';
        Http::fake(['http://logisti-test/api/v1/integrations/support/customer-account*' => Http::response(['meta'=>['verified'=>true],'data'=>['bookings'=>[['id'=>$id,'reference'=>'DEMO','status'=>'active','warehouse'=>'Warehouse','city'=>'Dubai','capacity_sqm'=>100,'start_date'=>'2026-01-01','end_date'=>'2027-01-01','invoices'=>[['number'=>'INV','status'=>'issued','due_date'=>'2026-01-01','amount_due'=>4000,'currency'=>'AED']]]]]])]);
        $wa = \Mockery::mock(WhatsAppService::class);
        $wa->shouldReceive('sendText')->once()->withArgs(fn ($phone,$text) => str_contains($text,'4,000.00 AED') && str_contains($text,'overdue'));
        $wa->shouldReceive('sendInteractiveList')->once()->andReturn([]);
        $conversation = new Conversation(); $conversation->conversation_language = 'en';
        $contact = new Contact(); $contact->phone_e164 = '+971500000000';
        (new CustomerAccountMenu($wa))->handle($conversation, $contact, '+971500000000', 'account:detail:payments:'.$id);
    }
    public function test_unverified_number_is_not_shown_account_information(): void
    {
        config()->set('services.logisti.identity_url', 'http://logisti-test');
        config()->set('services.logisti.integration_token', 'test');
        Http::fake(['*' => Http::response(['meta'=>['verified'=>false],'data'=>null])]);
        $wa = \Mockery::mock(WhatsAppService::class);
        $wa->shouldReceive('sendText')->once()->withArgs(fn ($phone,$text) => str_contains($text,'could not verify'));
        $wa->shouldNotReceive('sendInteractiveList');
        $conversation = new Conversation(); $conversation->conversation_language = 'en';
        $contact = new Contact(); $contact->phone_e164 = '+971500000000';
        (new CustomerAccountMenu($wa))->handle($conversation, $contact, '+971500000000', 'account:bookings:0');
    }
}
