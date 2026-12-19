<?php
namespace Tests\Feature;
use App\Models\{MediaAsset,Organization,PlatformSetting,SocialAccount,SocialPost,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,Storage};
use Tests\TestCase;
class LinkedInPublishingTest extends TestCase
{
    use RefreshDatabase;
    public function test_oauth_token_expiry_prevents_live_publish(): void
    {
        $user = User::factory()->create();
        $org = Organization::create(['name'=>'Platform','type'=>'platform','status'=>'active']);
        $org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);
        $headers = ['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID'=>$org->public_id];
        $flags = PlatformSetting::where('group','features')->where('key','flags')->firstOrFail();
        $flags->update(['value'=>[...$flags->value,'demo_mode'=>false]]);
        $account = SocialAccount::create(['name'=>'LinkedIn','provider'=>'linkedin','provider_account_id'=>'12345','credential_reference'=>'oauth:linkedin','oauth_access_token'=>'expired-secret','oauth_token_expires_at'=>now()->subMinute(),'status'=>'active','created_by'=>$user->id]);
        $post = SocialPost::create(['title'=>'Test','status'=>'approved','created_by'=>$user->id]);
        $post->variants()->create(['social_account_id'=>$account->id,'body'=>'Find space','status'=>'draft']);
        Http::fake();
        $this->postJson('/api/v1/admin/social/posts/'.$post->public_id.'/publish',[], $headers)->assertUnprocessable()->assertJsonValidationErrors('provider');
        Http::assertNothingSent();
        $this->assertDatabaseHas('social_posts',['id'=>$post->id,'status'=>'approved']);
    }

    public function test_approved_linkedin_post_uploads_image_and_records_provider_id(): void
    {
        putenv('LOGISTI_LINKEDIN_TEST_TOKEN=testing');
        try {
            $user = User::factory()->create();
            $org = Organization::create(['name'=>'Platform','type'=>'platform','status'=>'active']);
            $org->memberships()->create(['user_id'=>$user->id,'role_key'=>'platform_admin','status'=>'active']);
            $headers = ['Authorization'=>'Bearer '.$user->createToken('test')->plainTextToken, 'X-Organization-ID'=>$org->public_id];
            $flags = PlatformSetting::where('group','features')->where('key','flags')->firstOrFail();
            $flags->update(['value'=>[...$flags->value,'demo_mode'=>false]]);
            Storage::fake('public'); Storage::disk('public')->put('test/image.png', 'image-data');
            $asset = MediaAsset::create(['disk'=>'public','path'=>'test/image.png','original_name'=>'image.png','mime_type'=>'image/png','size_bytes'=>10,'sha256'=>str_repeat('a',64),'uploaded_by'=>$user->id]);
            $account = SocialAccount::create(['name'=>'LinkedIn','provider'=>'linkedin','provider_account_id'=>'12345','credential_reference'=>'env:LOGISTI_LINKEDIN_TEST_TOKEN','status'=>'active','created_by'=>$user->id]);
            $post = SocialPost::create(['title'=>'Test','status'=>'approved','created_by'=>$user->id]);
            $post->variants()->create(['social_account_id'=>$account->id,'body'=>'Find space','link_url'=>'https://example.test/warehouses','media_asset_id'=>$asset->id,'status'=>'draft']);
            Http::fake(['https://api.linkedin.com/rest/images*'=>Http::response(['value'=>['uploadUrl'=>'https://www.linkedin.com/dms-uploads/test','image'=>'urn:li:image:ABC123']],200), 'https://www.linkedin.com/dms-uploads/*'=>Http::response('',201), 'https://api.linkedin.com/rest/posts'=>Http::response('',201,['x-restli-id'=>'urn:li:share:123'])]);
            $this->postJson('/api/v1/admin/social/posts/'.$post->public_id.'/publish',[], $headers)->assertOk()->assertJsonPath('data.status','published');
            $this->assertDatabaseHas('social_post_variants',['social_post_id'=>$post->id,'provider_post_id'=>'urn:li:share:123']);
            Http::assertSent(fn ($r) => $r->url() === 'https://api.linkedin.com/rest/posts' && $r['author'] === 'urn:li:organization:12345' && str_contains($r['commentary'],'https://example.test/warehouses') && $r['content']['media']['id'] === 'urn:li:image:ABC123');
            Http::assertSent(fn ($r) => str_contains($r->url(),'/dms-uploads/') && $r->body() === 'image-data');
        } finally { putenv('LOGISTI_LINKEDIN_TEST_TOKEN'); }
    }
}
