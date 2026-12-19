<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\SocialPostVariant;
use App\Services\Social\MetaGraphPublisher;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionalTargetingTest extends TestCase
{
    use RefreshDatabase;
    private function variant(string $provider, array $targeting, ?int $media = null): SocialPostVariant
    {
        $v = new SocialPostVariant(['body' => 'Offer', 'regional_targeting' => $targeting, 'media_asset_id' => $media]);
        $v->setRelation('account', new SocialAccount(['provider' => $provider, 'provider_account_id' => 'page', 'credential_reference' => 'env:REGIONAL_TEST_TOKEN']));
        $v->setRelation('post', null);
        return $v;
    }

    public function test_facebook_country_restriction_is_sent_to_feed(): void
    {
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/me/accounts*' => Http::response(['data' => []]), '*/page/feed' => Http::response(['id' => 'post-1'])]);
        $variant = $this->variant('facebook', ['mode' => 'restriction', 'countries' => ['AE', 'SA']]);
        app(MetaGraphPublisher::class)->publish($variant);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/page/feed') && json_decode($request['targeting'], true) === ['geo_locations' => ['countries' => ['AE', 'SA']]]);
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_image_targeting_is_sent_to_the_page_photos_endpoint(): void
    {
        $user = \App\Models\User::factory()->create();
        $asset = \App\Models\MediaAsset::create(['disk'=>'public','path'=>'car.jpg','original_name'=>'car.jpg','mime_type'=>'image/jpeg','size_bytes'=>1,'sha256'=>str_repeat('a',64),'source_url'=>'https://example.test/car.jpg','uploaded_by'=>$user->id]);
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/me/accounts*' => Http::response(['data' => []]), '*/page/photos' => Http::response(['id' => 'photo-1'])]);
        app(MetaGraphPublisher::class)->publish($this->variant('facebook', ['mode' => 'restriction', 'countries' => ['AE']], $asset->id));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/page/photos') && $request['url'] === 'https://example.test/car.jpg' && json_decode($request['targeting'], true) === ['geo_locations' => ['countries' => ['AE']]]);
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_preference_is_not_sent_as_an_audience_restriction(): void
    {
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/me/accounts*'=>Http::response(['data'=>[]]), '*/page/feed'=>Http::response(['id'=>'post-2'])]);
        app(MetaGraphPublisher::class)->publish($this->variant('facebook', ['mode'=>'preference','countries'=>['QA']]));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/page/feed') && isset($request['feed_targeting']) && ! isset($request['targeting']));
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_city_restriction_does_not_also_target_the_whole_country(): void
    {
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/me/accounts*'=>Http::response(['data'=>[]]), '*/page/feed'=>Http::response(['id'=>'post-3'])]);
        app(MetaGraphPublisher::class)->publish($this->variant('facebook',['mode'=>'restriction','countries'=>['AE'],'cities'=>['368'],'locales'=>['28']]));
        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), '/page/feed')) return false;
            $restricted = json_decode($request['targeting'],true);
            return $restricted === ['geo_locations'=>['cities'=>[['key'=>'368']]]] && json_decode($request['feed_targeting'],true) === ['locales'=>[28]];
        });
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_facebook_video_uses_video_endpoint_with_restriction(): void
    {
        $user = \App\Models\User::factory()->create();
        $asset = \App\Models\MediaAsset::create(['disk'=>'public','path'=>'car.mp4','original_name'=>'car.mp4','mime_type'=>'video/mp4','size_bytes'=>1,'sha256'=>str_repeat('b',64),'source_url'=>'https://example.test/car.mp4','uploaded_by'=>$user->id]);
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/me/accounts*'=>Http::response(['data'=>[]]), '*/page/videos'=>Http::response(['id'=>'video-1'])]);
        app(MetaGraphPublisher::class)->publish($this->variant('facebook',['mode'=>'restriction','countries'=>['AE']],$asset->id));
        Http::assertSent(fn ($request)=>str_ends_with($request->url(),'/page/videos') && $request['file_url']==='https://example.test/car.mp4' && json_decode($request['targeting'],true)===['geo_locations'=>['countries'=>['AE']]]);
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_instagram_video_uses_reel_container_and_confirms_status(): void
    {
        $user = \App\Models\User::factory()->create();
        $asset = \App\Models\MediaAsset::create(['disk'=>'public','path'=>'car.mp4','original_name'=>'car.mp4','mime_type'=>'video/mp4','size_bytes'=>1,'sha256'=>str_repeat('c',64),'source_url'=>'https://example.test/car.mp4','uploaded_by'=>$user->id]);
        $v=$this->variant('instagram',['mode'=>'regional','countries'=>['AE']],$asset->id);$v->instagram_global_acknowledged=true;
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/page/media'=>Http::response(['id'=>'container-1']), '*/container-1*'=>Http::response(['status_code'=>'FINISHED']), '*/page/media_publish'=>Http::response(['id'=>'reel-1'])]);
        $this->assertSame('reel-1',app(MetaGraphPublisher::class)->publish($v)['id']);
        Http::assertSent(fn ($r)=>str_ends_with($r->url(),'/page/media') && $r['media_type']==='REELS' && $r['video_url']==='https://example.test/car.mp4');
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_instagram_container_is_reused_after_processing_error(): void
    {
        $u=\App\Models\User::factory()->create();
        $asset=\App\Models\MediaAsset::create(['disk'=>'public','path'=>'v.mp4','original_name'=>'v.mp4','mime_type'=>'video/mp4','size_bytes'=>1,'sha256'=>str_repeat('d',64),'source_url'=>'https://example.test/v.mp4','uploaded_by'=>$u->id]);
        $a=SocialAccount::create(['provider'=>'instagram','name'=>'IG','provider_account_id'=>'page','credential_reference'=>'env:REGIONAL_TEST_TOKEN','status'=>'active','created_by'=>$u->id]);
        $post=\App\Models\SocialPost::create(['title'=>'Test','created_by'=>$u->id,'status'=>'approved']);
        $v=$post->variants()->create(['social_account_id'=>$a->id,'body'=>'Video','media_asset_id'=>$asset->id,'regional_targeting'=>['mode'=>'regional','countries'=>['AE']],'instagram_global_acknowledged'=>true]);
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/page/media'=>Http::response(['id'=>'container-2']),'*/container-2*'=>Http::sequence()->push(['error'=>['message'=>'temporary']],500)->push(['status_code'=>'FINISHED'],200),'*/page/media_publish'=>Http::response(['id'=>'reel-2'])]);
        try { app(MetaGraphPublisher::class)->publish($v); $this->fail('Expected provider processing error.'); } catch (\RuntimeException $e) { $this->assertStringContainsString('temporary', $e->getMessage()); }
        $this->assertSame('container-2',$v->fresh()->instagram_container_id);
        $this->assertSame('reel-2',app(MetaGraphPublisher::class)->publish($v->fresh())['id']);
        $this->assertCount(1,Http::recorded(fn($r)=>str_ends_with($r->url(),'/page/media')));
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_already_published_instagram_container_is_not_published_again(): void
    {
        $u=\App\Models\User::factory()->create();
        $asset=\App\Models\MediaAsset::create(['disk'=>'public','path'=>'v.mp4','original_name'=>'v.mp4','mime_type'=>'video/mp4','size_bytes'=>1,'sha256'=>str_repeat('f',64),'source_url'=>'https://example.test/v.mp4','uploaded_by'=>$u->id]);
        $v=$this->variant('instagram',['mode'=>'regional','countries'=>['AE']],$asset->id); $v->instagram_global_acknowledged=true; $v->instagram_container_id='container-3';
        putenv('REGIONAL_TEST_TOKEN=test-token');
        Http::fake(['*/container-3*'=>Http::response(['status_code'=>'PUBLISHED'])]);
        try { app(MetaGraphPublisher::class)->publish($v); $this->fail('Expected an already-published warning.'); } catch (\RuntimeException $e) { $this->assertStringContainsString('already published',$e->getMessage()); }
        Http::assertNotSent(fn($r)=>str_ends_with($r->url(),'/page/media_publish'));
        putenv('REGIONAL_TEST_TOKEN');
    }

    public function test_instagram_requires_worldwide_confirmation(): void
    {
        $v = $this->variant('instagram', ['mode' => 'regional', 'countries' => ['AE']]);
        try {
            app(MetaGraphPublisher::class)->validateRegionalTargeting($v);
            $this->fail('Expected a confirmation requirement.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('worldwide', $e->getMessage());
        }
        $v->instagram_global_acknowledged = true;
        app(MetaGraphPublisher::class)->validateRegionalTargeting($v);
        $this->assertTrue($v->instagram_global_acknowledged);
    }
}
