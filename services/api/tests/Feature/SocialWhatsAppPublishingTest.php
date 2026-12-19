<?php

namespace Tests\Feature;

use App\Models\MediaAsset;
use App\Models\SocialAccount;
use App\Models\SocialPost;
use App\Models\SocialPostVariant;
use App\Models\User;
use App\Services\Social\MetaGraphPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialWhatsAppPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_facebook_publishes_the_website_link_and_prefilled_whatsapp_link(): void
    {
        putenv('META_TEST_CTA_TOKEN=token'); $_ENV['META_TEST_CTA_TOKEN'] = 'token';
        Http::fake(['*me/accounts*' => Http::response(['data' => []]), '*feed' => Http::response(['id' => 'post'])]);
        $variant = $this->variant('facebook');
        app(MetaGraphPublisher::class)->publish($variant);
        $reference = app(\App\Services\Social\PostReference::class)->token($variant->post);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/feed')
            && $request['link'] === 'https://example.test/warehouses/1'
            && str_contains($request['message'], 'https://wa.me/971501234567?text=Hello%20warehouse')
            && str_contains($request['message'], rawurlencode('[LOGISTI:'.$reference.']')));
    }

    public function test_instagram_caption_explains_the_profile_options(): void
    {
        putenv('META_TEST_CTA_TOKEN=token'); $_ENV['META_TEST_CTA_TOKEN'] = 'token';
        Http::fake(['*/media' => Http::response(['id' => 'container']), '*container*' => Http::response(['status_code' => 'FINISHED']), '*media_publish' => Http::response(['id' => 'published'])]);
        $variant = $this->variant('instagram');
        $asset = MediaAsset::create(['disk' => 'public', 'path' => 'image.jpg', 'original_name' => 'image.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1, 'sha256' => str_repeat('a', 64), 'source_url' => 'https://example.test/image.jpg', 'uploaded_by' => User::first()->id]);
        $variant->media_asset_id = $asset->id;
        app(MetaGraphPublisher::class)->publish($variant);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/media') && str_contains($request['caption'], 'WhatsApp button on our profile'));
    }

    private function variant(string $provider): SocialPostVariant
    {
        $user = User::factory()->create();
        $post = SocialPost::create(['title' => 'Warehouse', 'created_by' => $user->id, 'whatsapp_cta_enabled' => true, 'whatsapp_cta_phone' => '+971501234567', 'whatsapp_cta_message' => 'Hello warehouse']);
        $account = SocialAccount::create(['name' => 'Social', 'provider' => $provider, 'provider_account_id' => 'page', 'credential_reference' => 'env:META_TEST_CTA_TOKEN', 'created_by' => $user->id]);
        return $post->variants()->create(['social_account_id' => $account->id, 'body' => 'Warehouse available', 'link_url' => 'https://example.test/warehouses/1']);
    }
}
