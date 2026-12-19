<?php

namespace Tests\Feature;

use App\Models\IdentityClient;
use App\Models\IdentityClientGrant;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IdentityLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authorization_code_exchanges_once_for_an_application_token(): void
    {
        $user = User::factory()->create(['email' => 'agent@example.com']);
        $organization = Organization::create(['name' => 'LOGISTI Platform', 'type' => 'platform', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'platform_admin']);
        $client = IdentityClient::create(['key' => 'support-panel', 'name' => 'Support panel', 'secret_hash' => Hash::make('client-secret'), 'redirect_uris' => ['https://support.logisti.ae/sso/callback'], 'scopes' => ['identity:read'], 'active' => true]);
        IdentityClientGrant::create(['identity_client_id' => $client->id, 'user_id' => $user->id, 'organization_id' => $organization->id, 'status' => 'active', 'scopes' => ['identity:read']]);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('browser', ['account:read'])->plainTextToken];

        $authorization = $this->getJson('/api/v1/identity/authorize?client_id=support-panel&redirect_uri=https%3A%2F%2Fsupport.logisti.ae%2Fsso%2Fcallback&organization_id='.$organization->public_id, $headers)
            ->assertOk()->assertJsonPath('data.client_id', 'support-panel');
        $code = $authorization->json('data.code');

        $token = $this->postJson('/api/v1/identity/token', ['grant_type' => 'authorization_code', 'client_id' => 'support-panel', 'client_secret' => 'client-secret', 'code' => $code, 'redirect_uri' => 'https://support.logisti.ae/sso/callback', 'device_name' => 'support-panel'])
            ->assertOk()->assertJsonPath('data.client_id', 'support-panel');
        $this->assertNotEmpty($token->json('data.access_token'));

        $this->postJson('/api/v1/identity/token', ['grant_type' => 'authorization_code', 'client_id' => 'support-panel', 'client_secret' => 'client-secret', 'code' => $code, 'redirect_uri' => 'https://support.logisti.ae/sso/callback'])->assertStatus(400);
        $this->getJson('/api/v1/identity/me', ['Authorization' => 'Bearer '.$token->json('data.access_token')])->assertOk()->assertJsonPath('data.user.email', 'agent@example.com');
    }

    public function test_identity_authorization_requires_a_grant_and_registered_redirect_uri(): void
    {
        $user = User::factory()->create();
        $organization = Organization::create(['name' => 'Partner', 'type' => 'supplier', 'status' => 'active']);
        $organization->memberships()->create(['user_id' => $user->id, 'status' => 'active', 'role_key' => 'supplier_owner']);
        IdentityClient::create(['key' => 'partner-panel', 'name' => 'Partner panel', 'secret_hash' => Hash::make('secret'), 'redirect_uris' => ['https://partner.example/callback'], 'scopes' => ['identity:read'], 'active' => true]);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('browser', ['account:read'])->plainTextToken];

        $this->getJson('/api/v1/identity/authorize?client_id=partner-panel&redirect_uri=https%3A%2F%2Fpartner.example%2Fcallback&organization_id='.$organization->public_id, $headers)->assertForbidden();
        IdentityClientGrant::create(['identity_client_id' => IdentityClient::where('key', 'partner-panel')->value('id'), 'user_id' => $user->id, 'organization_id' => $organization->id, 'status' => 'active', 'scopes' => ['identity:read']]);
        $this->getJson('/api/v1/identity/authorize?client_id=partner-panel&redirect_uri=https%3A%2F%2Fevil.example%2Fcallback&organization_id='.$organization->public_id, $headers)->assertStatus(400);
    }
}
