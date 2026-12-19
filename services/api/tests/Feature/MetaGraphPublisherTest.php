<?php

namespace Tests\Feature;

use App\Models\MediaAsset;
use App\Models\SocialAccount;
use App\Models\SocialPostVariant;
use App\Services\Social\MetaGraphPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MetaGraphPublisherTest extends TestCase
{
    use RefreshDatabase;

    public function test_facebook_photo_includes_the_selected_link_in_its_message(): void
    {
        putenv('META_TEST_TOKEN=demo-token');
        $_ENV['META_TEST_TOKEN'] = 'demo-token';
        Http::fake(['*me/accounts*' => Http::response(['data' => []]), '*photos' => Http::response(['id' => 'post-123'])]);
        $account = new SocialAccount(['provider' => 'facebook', 'provider_account_id' => 'page-1', 'credential_reference' => 'env:META_TEST_TOKEN']);
        $variant = new SocialPostVariant(['body' => 'Warehouse available', 'link_url' => 'https://example.test/options']);
        $variant->setRelation('account', $account);
        $user = \App\Models\User::factory()->create();
        $asset = MediaAsset::create(['disk' => 'public', 'path' => 'image.jpg', 'original_name' => 'image.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 1, 'sha256' => str_repeat('a', 64), 'source_url' => 'https://example.test/image.jpg', 'uploaded_by' => $user->id]);
        $variant->media_asset_id = $asset->id;
        app(MetaGraphPublisher::class)->publish($variant);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/photos') && str_contains($request['message'], 'https://example.test/options'));
    }
}
