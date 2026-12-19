<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registers_and_logs_in_with_phone_otp(): void
    {
        $requested = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'register', 'channel' => 'phone', 'identifier' => '+971 50 123 4567'])->assertCreated();
        $verified = $this->postJson('/api/v1/auth/otp/verify', ['challenge_id' => $requested->json('data.challenge_id'), 'code' => $requested->json('data.development_code')])->assertOk()->assertJsonPath('data.registration_required', true);
        $registered = $this->postJson('/api/v1/auth/otp/complete-registration', ['challenge_id' => $verified->json('data.challenge_id'), 'account_type' => 'buyer', 'name' => 'Sam Operator', 'company_name' => 'Gulf Trading LLC', 'email' => 'sam@example.com', 'phone' => '+971501234567', 'country' => 'AE', 'city' => 'Dubai', 'device_name' => 'iPhone'])->assertCreated()->assertJsonPath('data.user.phone', '+971501234567')->assertJsonPath('data.user.email', 'sam@example.com')->assertJsonPath('data.user.country', 'AE')->assertJsonPath('data.user.city', 'Dubai')->assertJsonPath('data.organization.type', 'customer');
        $this->assertNotEmpty($registered->json('data.access_token'));
        $this->assertDatabaseHas('memberships', ['role_key' => 'customer_owner', 'status' => 'active']);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'iPhone']);

        $loginCode = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'login', 'channel' => 'phone', 'identifier' => '+971501234567'])->assertCreated();
        $this->postJson('/api/v1/auth/otp/verify', ['challenge_id' => $loginCode->json('data.challenge_id'), 'code' => $loginCode->json('data.development_code')])->assertOk()->assertJsonPath('data.user.phone', '+971501234567');
    }

    public function test_continue_flow_discovers_new_seller_and_existing_account(): void
    {
        $requested = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'continue', 'channel' => 'email', 'identifier' => 'seller@example.com'])->assertCreated();
        $verified = $this->postJson('/api/v1/auth/otp/verify', ['challenge_id' => $requested->json('data.challenge_id'), 'code' => $requested->json('data.development_code')])->assertOk()->assertJsonPath('data.registration_required', true);
        $this->postJson('/api/v1/auth/otp/complete-registration', ['challenge_id' => $verified->json('data.challenge_id'), 'account_type' => 'seller', 'name' => 'Warehouse Owner', 'company_name' => 'Available Space LLC', 'email' => 'seller@example.com', 'phone' => '+971551234567', 'country' => 'AE', 'city' => 'Dubai', 'trade_license_number' => 'TL-100'])->assertCreated()->assertJsonPath('data.organization.type', 'supplier');
        $this->assertDatabaseHas('memberships', ['role_key' => 'supplier_owner']);
        $this->assertDatabaseHas('supplier_profiles', ['contact_email' => 'seller@example.com', 'onboarding_status' => 'pending_review']);

        $login = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'continue', 'channel' => 'email', 'identifier' => 'seller@example.com'])->assertCreated();
        $this->postJson('/api/v1/auth/otp/verify', ['challenge_id' => $login->json('data.challenge_id'), 'code' => $login->json('data.development_code')])->assertOk()->assertJsonPath('data.organization.type', 'supplier');
    }

    public function test_demo_mode_shows_code_without_delivery_and_live_mode_sends_email(): void
    {
        Mail::shouldReceive('raw')->once();
        $demo = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'continue', 'channel' => 'email', 'identifier' => 'demo@example.com'])->assertCreated();
        $this->assertNotEmpty($demo->json('data.development_code'));

        $setting = PlatformSetting::query()->where('group', 'features')->where('key', 'flags')->firstOrFail();
        $setting->update(['value' => [...$setting->value, 'demo_mode' => false]]);
        $live = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'continue', 'channel' => 'email', 'identifier' => 'live@example.com'])->assertCreated();
        $this->assertNull($live->json('data.development_code'));
    }

    public function test_live_sms_uses_twilio_and_failed_delivery_removes_the_challenge(): void
    {
        $features = PlatformSetting::query()->where('group', 'features')->where('key', 'flags')->firstOrFail();
        $features->update(['value' => [...$features->value, 'demo_mode' => false]]);
        PlatformSetting::query()->where('group', 'notifications')->where('key', 'channels')->firstOrFail()->update(['value' => ['email' => true, 'sms' => true, 'whatsapp' => false, 'push' => false, 'in_app' => true]]);
        PlatformSetting::query()->where('group', 'notifications')->where('key', 'providers')->firstOrFail()->update(['value' => ['sms' => ['provider' => 'twilio', 'credential_reference' => 'env:TWILIO_*']]]);

        $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'continue', 'channel' => 'phone', 'identifier' => '+971501110000'])->assertStatus(503);
        $this->assertDatabaseMissing('otp_challenges', ['identifier' => '+971501110000']);

        config(['services.twilio.sid' => 'AC-test', 'services.twilio.token' => 'secret', 'services.twilio.from' => '+15005550006']);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM-test'], 201)]);
        $response = $this->postJson('/api/v1/auth/otp/request', ['purpose' => 'continue', 'channel' => 'phone', 'identifier' => '+971501110000'])->assertCreated();
        $this->assertNull($response->json('data.development_code'));
        Http::assertSent(fn ($request) => $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC-test/Messages.json' && $request['To'] === '+971501110000' && $request['From'] === '+15005550006');
    }

    public function test_login_me_and_logout_follow_the_token_lifecycle(): void
    {
        User::factory()->create(['email' => 'owner@example.com', 'password' => 'SecurePass123']);
        $platform = Organization::create(['name' => 'Platform', 'type' => 'platform', 'status' => 'active']);
        $platform->memberships()->create(['user_id' => User::where('email', 'owner@example.com')->value('id'), 'role_key' => 'platform_admin', 'status' => 'active']);
        $login = $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'SecurePass123', 'device_name' => 'Android'])
            ->assertOk();
        $token = $login->json('data.access_token');
        $headers = ['Authorization' => "Bearer {$token}"];
        $this->getJson('/api/v1/me', $headers)->assertOk()->assertJsonPath('data.email', 'owner@example.com');
        $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk()->assertJsonPath('data.revoked', true);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_credentials_do_not_issue_a_token(): void
    {
        User::factory()->create(['email' => 'owner@example.com']);
        $this->postJson('/api/v1/auth/login', ['email' => 'owner@example.com', 'password' => 'WrongPassword'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_public_authentication_configuration_is_client_specific(): void
    {
        $this->getJson('/api/v1/auth/configuration?client=web')->assertOk()->assertJsonPath('data.customer.otp_login', true)->assertJsonPath('data.customer.password_login', false);
        $this->getJson('/api/v1/auth/configuration?client=mobile')->assertOk()->assertJsonPath('data.client', 'mobile')->assertJsonPath('data.customer.otp_phone', true);
    }
}
