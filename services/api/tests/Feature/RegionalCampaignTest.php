<?php
namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionalCampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_regional_content_creates_draft_with_explicit_country_targeting(): void
    {
        $user = User::factory()->create();
        $org = Organization::create(['name'=>'Demo','type'=>'platform','status'=>'active']);
        $org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);
        $headers = ['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
        $campaign = $this->postJson('/api/v1/admin/marketing/campaigns',['name'=>'Campaign','slug'=>'regional-campaign','status'=>'draft','channel'=>'facebook'],$headers)->assertCreated()->json('data.public_id');
        $market = $this->getJson('/api/v1/admin/marketing/markets',$headers)->assertOk()->collect('data')->firstWhere('code','AE');
        config(['rental.public_url'=>'https://maestroren.example']);
        $content = $this->postJson("/api/v1/admin/marketing/campaigns/{$campaign}/regional-content",['market_id'=>$market['id'],'language'=>'ar','caption'=>'نص تجريبي','timezone'=>'Asia/Dubai','currency'=>'AED','scheduled_local'=>'2027-01-05T10:00','landing_url'=>'https://maestroren.example/cars?type=suv#fleet','target_cities'=>[['key'=>'368','name'=>'Dubai','country_code'=>'AE']],'target_locales'=>[['key'=>'28','name'=>'Arabic']]],$headers)->assertCreated()->assertJsonPath('data.scheduled_at','2027-01-05T06:00:00.000000Z')->json('data.id');
        $account = $this->postJson('/api/v1/admin/social/accounts',['provider'=>'facebook','name'=>'Page','provider_account_id'=>'page','credential_reference'=>'env:META_TOKEN'],$headers)->assertCreated()->json('data.public_id');
        $post = $this->postJson("/api/v1/admin/marketing/campaigns/{$campaign}/regional-content/{$content}/social-post",['account_ids'=>[$account],'facebook_audience'=>'restriction'],$headers)->assertCreated()->assertJsonPath('data.status','draft')->assertJsonPath('data.variants.0.regional_targeting.mode','restriction')->assertJsonPath('data.variants.0.regional_targeting.countries.0','AE');
        $this->assertStringContainsString('utm_campaign=regional-campaign', $post->json('data.variants.0.link_url'));
        $this->assertStringEndsWith('#fleet', $post->json('data.variants.0.link_url'));
        $this->getJson('/api/v1/admin/social/posts', $headers)->assertOk()
            ->assertJsonPath('data.0.public_id', $post->json('data.public_id'))
            ->assertJsonPath('data.0.regional_content.language', 'ar')
            ->assertJsonPath('data.0.regional_content.market.code', 'AE')
            ->assertJsonPath('data.0.regional_content.campaign.name', 'Campaign');
        $post->assertJsonPath('data.variants.0.regional_targeting.cities.0','368')->assertJsonPath('data.variants.0.regional_targeting.locales.0','28');
        $this->getJson("/api/v1/admin/marketing/campaigns/{$campaign}",$headers)->assertOk()->assertJsonPath('data.regional_contents.0.caption','نص تجريبي');
    }

    public function test_instagram_confirmation_is_required_for_immediate_and_scheduled_publication(): void
    {
        $user = User::factory()->create();
        $org = Organization::create(['name'=>'Demo','type'=>'platform','status'=>'active']);
        $org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);
        $headers = ['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken,'X-Organization-ID'=>$org->public_id];
        $account = $this->postJson('/api/v1/admin/social/accounts',['provider'=>'instagram','name'=>'Instagram','provider_account_id'=>'ig','credential_reference'=>'env:META_TOKEN'],$headers)->assertCreated()->json('data.public_id');
        $post = $this->postJson('/api/v1/admin/social/posts',['title'=>'Regional','variants'=>[['account_id'=>$account,'body'=>'Hello','regional_targeting'=>['mode'=>'regional','countries'=>['AE']]]]],$headers)->assertCreated()->json('data.public_id');
        $this->postJson("/api/v1/admin/social/posts/{$post}/approve",[],$headers)->assertOk();
        $this->postJson("/api/v1/admin/social/posts/{$post}/publish",[],$headers)->assertUnprocessable()->assertJsonValidationErrors('targeting');
        $this->postJson("/api/v1/admin/social/posts/{$post}/schedule",['scheduled_at'=>now()->addDay()->toIso8601String()],$headers)->assertUnprocessable()->assertJsonValidationErrors('targeting');
        $this->postJson("/api/v1/admin/social/posts/{$post}/schedule",['scheduled_at'=>now()->addDay()->toIso8601String(),'instagram_global_confirmed'=>true],$headers)->assertOk()->assertJsonPath('data.variants.0.instagram_global_acknowledged',true);
    }
}
