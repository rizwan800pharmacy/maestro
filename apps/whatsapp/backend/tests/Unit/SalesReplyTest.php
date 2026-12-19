<?php
namespace Tests\Unit;
use App\Services\Logisti\SalesReply;
use Tests\TestCase;
class SalesReplyTest extends TestCase
{
    public function test_reply_uses_only_known_requirements_and_does_not_invent_warehouse_availability(): void
    {
        $reply = new SalesReply();
        $this->assertStringContainsString('city', $reply->compose(['quantity_sqm'=>100], 'en'));
        $this->assertStringContainsString('How much space', $reply->compose(['location'=>'Dubai'], 'en'));
        $matched = $reply->compose(['location'=>'Dubai','quantity_sqm'=>100,'warehouses'=>[['name'=>'Dubai South Logistics Hub']]], 'en');
        $this->assertStringContainsString('confirmation', $matched);
        $this->assertStringNotContainsString('not available', $matched);
        $this->assertStringNotContainsString('UAE Logistics Center', $matched);
        $this->assertStringContainsString('could not find', $reply->compose(['location'=>'Dubai','quantity_sqm'=>100,'warehouses'=>[]], 'en'));
        $this->assertStringContainsString('المتر المربع', $reply->compose(['location'=>'Dubai'], 'ar'));
    }
}
