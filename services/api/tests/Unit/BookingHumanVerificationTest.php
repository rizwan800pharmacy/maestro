<?php
namespace Tests\Unit;

use App\Services\BookingHumanVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingHumanVerificationTest extends TestCase
{
    private function enabled():void {config(['rental.turnstile.enabled'=>true,'rental.turnstile.site_key'=>'site-key','rental.turnstile.secret_key'=>'secret-key','rental.public_url'=>'https://maestroren.omniservex.com']);}
    public function test_disabled_does_not_require_a_token():void {config(['rental.turnstile.enabled'=>false]);app(BookingHumanVerification::class)->verify(Request::create('/','POST'));$this->assertTrue(true);}
    public function test_enabled_accepts_only_a_valid_token_for_the_expected_host_and_action():void {
        $this->enabled();Http::fake(['challenges.cloudflare.com/*'=>Http::response(['success'=>true,'hostname'=>'maestroren.omniservex.com','action'=>'rental_booking'])]);
        app(BookingHumanVerification::class)->verify(Request::create('/','POST',['human_token'=>'valid']));
        Http::assertSent(fn($request)=>$request['response']==='valid'&&$request['secret']==='secret-key');
    }
    public function test_enabled_rejects_missing_token():void {$this->enabled();$this->expectException(ValidationException::class);app(BookingHumanVerification::class)->verify(Request::create('/','POST'));}
    public function test_enabled_rejects_wrong_hostname():void {$this->enabled();Http::fake(['challenges.cloudflare.com/*'=>Http::response(['success'=>true,'hostname'=>'other.example','action'=>'rental_booking'])]);$this->expectException(ValidationException::class);app(BookingHumanVerification::class)->verify(Request::create('/','POST',['human_token'=>'valid']));}
    public function test_enabled_rejects_wrong_action():void {$this->enabled();Http::fake(['challenges.cloudflare.com/*'=>Http::response(['success'=>true,'hostname'=>'maestroren.omniservex.com','action'=>'login'])]);$this->expectException(ValidationException::class);app(BookingHumanVerification::class)->verify(Request::create('/','POST',['human_token'=>'valid']));}
    public function test_enabled_fails_closed_when_provider_is_unavailable():void {$this->enabled();Http::fake(['challenges.cloudflare.com/*'=>Http::response([],503)]);$this->expectException(ValidationException::class);app(BookingHumanVerification::class)->verify(Request::create('/','POST',['human_token'=>'valid']));}
}
