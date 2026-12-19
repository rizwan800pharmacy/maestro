<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MarketingPost;
use App\Models\SocialPost;
use App\Models\PlatformSetting;
use App\Services\Social\PostReference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SocialVisitController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['post_id' => ['required', 'string', 'size:26'], 'event_id' => ['required', 'uuid'], 'source' => ['nullable', 'string', 'max:120']]);
        $post = SocialPost::where('public_id', $data['post_id'])->where('status', 'published')->firstOrFail();
        $campaignId = MarketingPost::where('media->social_post_id', $post->public_id)->value('campaign_id');
        if (! $campaignId && $post->regional_content_id) $campaignId = \App\Models\MarketingRegionalContent::whereKey($post->regional_content_id)->value('campaign_id');
        DB::table('social_post_visits')->insertOrIgnore(['event_id' => $data['event_id'], 'social_post_id' => $post->id, 'campaign_id' => $campaignId, 'source' => $data['source'] ?? null, 'visited_at' => now()]);
        $whatsappUrl = null;
        if ($post->whatsapp_cta_enabled) {
            $settings = PlatformSetting::where('group', 'integrations')->where('key', 'channels')->first()?->value ?? [];
            $phone = preg_replace('/\D+/', '', $post->whatsapp_cta_phone ?: ($settings['whatsapp_business_phone'] ?? ''));
            if (preg_match('/^[1-9][0-9]{7,14}$/', $phone)) {
                $message = ($post->whatsapp_cta_message ?: 'Hello, I am interested in your logistics services.')."\n\n[LOGISTI:".app(PostReference::class)->token($post).']';
                $whatsappUrl = 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
            }
        }
        return response()->json(['data' => ['recorded' => true, 'whatsapp_url' => $whatsappUrl]], 202);
    }
}
