<?php
namespace Tests\Feature;
use App\Models\{LinkedInOAuthSetting,Organization,SocialAccount,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http};
use Tests\TestCase;
class LinkedInOAuthTest extends TestCase
{
    use RefreshDatabase;
    public function test_authorization_requires_state_cookie_and_verified_page_role_and_encrypts_credentials(): void
    {
        config()->set('cache.default','array');
        config()->set('app.url','https://logisti.example');
        $user=User::factory()->create(); $org=Organization::create(['name'=>'Platform','type'=>'platform','status'=>'active']);
        $org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);
        $headers=['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
        $this->putJson('/api/v1/admin/social/linkedin/settings',['client_id'=>'client','client_secret'=>'secret-long-123'],$headers)->assertOk()->assertJsonPath('data.secret_configured',true)->assertJsonMissing(['client_secret'=>'secret-long-123']);
        $this->assertStringNotContainsString('secret-long-123', DB::table('linkedin_oauth_settings')->value('client_secret'));
        $started=$this->postJson('/api/v1/admin/social/linkedin/authorize',['name'=>'Demo page','organization_id'=>'12345'],$headers)->assertOk();
        parse_str((string) parse_url($started->json('data.authorization_url'),PHP_URL_QUERY),$query);
        $this->assertSame('https://logisti.example/backend/api/v1/integrations/linkedin/callback',$query['redirect_uri']);
        $this->get('/api/v1/integrations/linkedin/callback?state='.$query['state'].'&code=test')->assertRedirect('https://logisti.example/admin/social/accounts?linkedin=invalid_state');
        Http::fake(['www.linkedin.com/oauth/v2/accessToken'=>Http::response(['access_token'=>'secret-token-123','expires_in'=>3600]),'api.linkedin.com/rest/organizationAcls*'=>Http::response(['elements'=>[['organization'=>'urn:li:organization:12345','role'=>'ADMINISTRATOR','state'=>'APPROVED']]])]);
        $this->withUnencryptedCookie('logisti_linkedin_state',$query['state'])->get('/api/v1/integrations/linkedin/callback?state='.$query['state'].'&code=test')->assertRedirect('https://logisti.example/admin/social/accounts?linkedin=connected');
        $account=SocialAccount::where('provider','linkedin')->firstOrFail();
        $this->assertSame('secret-token-123',$account->oauth_access_token);
        $this->assertStringNotContainsString('secret-token-123',DB::table('social_accounts')->where('id',$account->id)->value('oauth_access_token'));
        $this->getJson('/api/v1/admin/social/accounts',$headers)->assertOk()->assertJsonMissing(['oauth_access_token'=>'secret-token-123']);
        $this->withUnencryptedCookie('logisti_linkedin_state',$query['state'])->get('/api/v1/integrations/linkedin/callback?state='.$query['state'].'&code=test')->assertRedirect('https://logisti.example/admin/social/accounts?linkedin=cancelled');
    }
    public function test_unauthorized_page_is_not_connected(): void
    {
        config()->set('cache.default','array'); config()->set('app.url','https://logisti.example');
        $user=User::factory()->create(); $org=Organization::create(['name'=>'Platform','type'=>'platform','status'=>'active']);
        $org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);
        LinkedInOAuthSetting::create(['organization_id'=>$org->id,'client_id'=>'client','client_secret'=>'secret-long-123']);
        $headers=['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
        $start=$this->postJson('/api/v1/admin/social/linkedin/authorize',['name'=>'Other','organization_id'=>'999'],$headers)->assertOk();
        parse_str((string) parse_url($start->json('data.authorization_url'),PHP_URL_QUERY),$query);
        Http::fake(['www.linkedin.com/oauth/v2/accessToken'=>Http::response(['access_token'=>'secret-token','expires_in'=>3600]),'api.linkedin.com/rest/organizationAcls*'=>Http::response(['elements'=>[['organization'=>'urn:li:organization:12345','role'=>'ADMINISTRATOR','state'=>'APPROVED']]])]);
        $this->withUnencryptedCookie('logisti_linkedin_state',$query['state'])->get('/api/v1/integrations/linkedin/callback?state='.$query['state'].'&code=test')->assertRedirect('https://logisti.example/admin/social/accounts?linkedin=page_not_authorized');
        $this->assertDatabaseCount('social_accounts',0);
    }
}
