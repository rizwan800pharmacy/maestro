<?php

namespace App\Services\Social;

use App\Models\MediaAsset;
use App\Models\SocialPostVariant;
use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Publishes approved variants through Meta's Graph API. Tokens are resolved server-side only. */
class MetaGraphPublisher
{
    private string $version;

    public function __construct()
    {
        $this->version = (string) (env('META_GRAPH_API_VERSION') ?: 'v27.0');
    }

    public function publish(SocialPostVariant $variant): array
    {
        $account = $variant->account;
        $this->validateRegionalTargeting($variant);
        if ($account->status && $account->status !== 'active') throw new RuntimeException('This social account is inactive.');
        if ($account->provider === 'linkedin') return app(LinkedInPublisher::class)->publish($variant);
        $token = $this->token($account->credential_reference);
        $id = $account->provider_account_id ?: $this->defaultAccountId($account->provider);
        if (! $id || ! $token) {
            throw new RuntimeException('Meta account ID or server-side access token is not configured.');
        }

        return match ($account->provider) {
            'facebook' => $this->facebook($id, $token, $variant),
            'instagram' => $this->instagram($id, $token, $variant),
            default => throw new RuntimeException("Live publishing is not implemented for {$account->provider}.")
        };
    }

    private function facebook(string $pageId, string $token, SocialPostVariant $variant): array
    {
        // System-user/user tokens can read the Page but Meta requires the
        // Page access token for publishing. Resolve it from /me/accounts when
        // available, while retaining a fallback for already-issued Page tokens.
        $token = $this->pageToken($pageId, $token);
        $asset = $variant->media_asset_id ? MediaAsset::findOrFail($variant->media_asset_id) : null;
        $mediaUrl = $this->mediaUrl($variant->media_asset_id);
        $payload = ['message' => $this->postText($variant, false), 'access_token' => $token];
        $targeting = $variant->regional_targeting;
        if ($targeting) {
            $key = $targeting['mode'] === 'restriction' ? 'targeting' : 'feed_targeting';
            $geo = ! empty($targeting['cities'])
                ? ['cities' => array_map(fn ($id) => ['key'=>(string) $id], $targeting['cities'])]
                : ['countries' => array_values($targeting['countries'])];
            $payload[$key] = json_encode(['geo_locations' => $geo], JSON_THROW_ON_ERROR);
            if (! empty($targeting['locales'])) {
                $preference = $key === 'feed_targeting' ? json_decode($payload[$key], true, 512, JSON_THROW_ON_ERROR) : [];
                $preference['locales'] = array_map('intval', $targeting['locales']);
                $payload['feed_targeting'] = json_encode($preference, JSON_THROW_ON_ERROR);
            }
        }
        $endpoint = "https://graph.facebook.com/{$this->version}/{$pageId}/feed";
        if ($mediaUrl) {
            if ($variant->link_url && ! str_contains($payload['message'], $variant->link_url)) {
                $payload['message'] .= "\n\n".$variant->link_url;
            }
            if ($asset?->mime_type === 'video/mp4') {
                $endpoint = "https://graph.facebook.com/{$this->version}/{$pageId}/videos";
                $payload['description'] = $payload['message']; unset($payload['message']);
                $payload['file_url'] = $mediaUrl;
            } else {
                $endpoint = "https://graph.facebook.com/{$this->version}/{$pageId}/photos";
                $payload['url'] = $mediaUrl;
            }
        } elseif ($variant->link_url) {
            $payload['link'] = $variant->link_url;
        }
        return $this->request($endpoint, $payload);
    }

    public function validateRegionalTargeting(SocialPostVariant $variant): void
    {
        $targeting = $variant->regional_targeting;
        if ($targeting === null) return;
        if (! is_array($targeting) || array_diff(array_keys($targeting), ['mode', 'countries', 'cities', 'locales'])) {
            throw new RuntimeException('Invalid regional targeting configuration.');
        }
        $countries = $targeting['countries'] ?? null;
        if (! is_array($countries) || count($countries) < 1 || count($countries) > 25 || count(array_unique($countries)) !== count($countries)) {
            throw new RuntimeException('Select between 1 and 25 distinct countries for regional publishing.');
        }
        foreach ($countries as $country) {
            if (! is_string($country) || ! preg_match('/^[A-Z]{2}$/', $country)) throw new RuntimeException('A valid two-letter country code is required.');
        }
        foreach (['cities','locales'] as $field) {
            $items = $targeting[$field] ?? [];
            if (! is_array($items) || count($items) > 25) throw new RuntimeException('Invalid targeting options.');
            foreach ($items as $item) if (! is_string($item) || ! ctype_digit($item)) throw new RuntimeException('Invalid Meta targeting identifier.');
        }
        if ($variant->account->provider === 'instagram') {
            if (($targeting['mode'] ?? null) !== 'regional' || ! $variant->instagram_global_acknowledged) {
                throw new RuntimeException('Instagram organic posts cannot be restricted to a specific country. This post may be visible to audiences worldwide. Confirm before publishing.');
            }
            return;
        }
        if ($variant->account->provider !== 'facebook' || ! in_array($targeting['mode'] ?? null, ['restriction', 'preference'], true)) {
            throw new RuntimeException('The requested regional targeting is not supported for this account.');
        }
    }

    public function searchTargetingOptions(SocialAccount $account, string $type, string $query): array
    {
        if ($account->provider !== 'facebook' || $account->status !== 'active') throw new RuntimeException('Select an active Facebook account to find audience options.');
        $token = $this->token($account->credential_reference);
        if (! $token) throw new RuntimeException('The Facebook account token is not configured.');
        $params = ['type'=>$type === 'city' ? 'adgeolocation' : 'adlocale', 'q'=>$query, 'limit'=>25];
        if ($type === 'city') $params['location_types'] = json_encode(['city']);
        $response = Http::withToken($token)->timeout(15)->get("https://graph.facebook.com/{$this->version}/search", $params);
        if ($response->failed()) throw new RuntimeException('Meta could not load audience options: '.($response->json('error.message') ?: 'Please check account permissions.'));
        return collect($response->json('data') ?? [])->filter(fn ($row) => isset($row['key'],$row['name']) && ($type !== 'city' || ($row['type'] ?? '') === 'city'))->map(fn ($row) => ['key'=>(string)$row['key'],'name'=>(string)$row['name'],'country_code'=>$row['country_code'] ?? null,'region'=>$row['region'] ?? null])->values()->all();
    }

    private function pageToken(string $pageId, string $token): string
    {
        $response = Http::withToken($token)
            ->timeout(15)
            ->get("https://graph.facebook.com/{$this->version}/me/accounts", [
                'fields' => 'id,access_token,tasks',
            ]);

        if ($response->successful()) {
            foreach (($response->json('data') ?? []) as $page) {
                if ((string) ($page['id'] ?? '') === $pageId && ! empty($page['access_token'])) {
                    return (string) $page['access_token'];
                }
            }
        }

        return $token;
    }

    private function instagram(string $igUserId, string $token, SocialPostVariant $variant): array
    {
        $mediaUrl = $this->mediaUrl($variant->media_asset_id);
        if (! $mediaUrl) {
            throw new RuntimeException('Instagram publishing requires a media asset with a public HTTPS URL.');
        }
        $caption = $this->postText($variant, true);
        if ($variant->post?->regional_content_id && $variant->link_url && ! str_contains($caption, $variant->link_url)) $caption .= "\n\n".$variant->link_url;
        $asset = MediaAsset::findOrFail($variant->media_asset_id);
        $isVideo = $asset->mime_type === 'video/mp4';
        $creationId = $variant->instagram_container_id;
        if (! $creationId) {
            $params = ['media_type'=>$isVideo ? 'REELS' : 'IMAGE', $isVideo ? 'video_url' : 'image_url'=>$mediaUrl, 'caption'=>$caption, 'access_token'=>$token];
            if ($isVideo) $params['share_to_feed'] = 'true';
            $container = $this->request("https://graph.facebook.com/{$this->version}/{$igUserId}/media", $params);
            $creationId = $container['id'] ?? null;
            if ($creationId && $variant->exists) $variant->update(['instagram_container_id'=>(string) $creationId]);
        }
        if (! $creationId) {
            throw new RuntimeException('Meta did not return an Instagram media container ID.');
        }

        // Instagram creates the container asynchronously. Publishing it
        // immediately can produce the misleading "Media ID is not available"
        // error even though the create request succeeded. Wait until Meta has
        // finished processing the media before calling media_publish.
        $this->waitForInstagramContainer($creationId, $token);

        return $this->request("https://graph.facebook.com/{$this->version}/{$igUserId}/media_publish", [
            'creation_id' => $creationId,
            'access_token' => $token,
        ]);
    }

    private function postText(SocialPostVariant $variant, bool $instagram): string
    {
        $text = $variant->body;
        $post = $variant->post;
        if (! $post || ! $post->whatsapp_cta_enabled) return $text;

        $settings = PlatformSetting::query()->where('group', 'integrations')->where('key', 'channels')->first()?->value ?? [];
        $phone = preg_replace('/\D+/', '', $post->whatsapp_cta_phone ?: ($settings['whatsapp_business_phone'] ?? ''));
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $phone)) {
            throw new RuntimeException('Configure a valid WhatsApp business phone with country code before publishing.');
        }
        if ($instagram) {
            // Instagram captions are plain text; direct people to the profile contact button.
            return $text."\n\nContact us using the WhatsApp button on our profile. Visit the link in our bio for our website.";
        }
        $message = $post->whatsapp_cta_message ?: 'Hello, I am interested in your logistics services.';
        $message .= "\n\n[LOGISTI:".app(PostReference::class)->token($post).']';
        $link = 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
        return $text."\n\n".($post->whatsapp_cta_label ?: 'Connect on WhatsApp').': '.$link;
    }

    private function waitForInstagramContainer(string $creationId, string $token): void
    {
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $response = Http::withToken($token)
                ->timeout(15)
                ->get("https://graph.facebook.com/{$this->version}/{$creationId}", [
                    'fields' => 'status_code,status',
                ]);

            if ($response->failed()) {
                $message = (string) ($response->json('error.message') ?: $response->body());
                throw new RuntimeException("Meta API error while checking Instagram media: {$message}");
            }

            $status = strtoupper((string) ($response->json('status_code') ?: $response->json('status')));
            if ($status === 'PUBLISHED') throw new RuntimeException('This Instagram upload is already published. Check the account before taking further action.');
            if ($status === 'FINISHED') {
                return;
            }
            if (in_array($status, ['ERROR', 'EXPIRED'], true)) {
                throw new RuntimeException("Instagram media processing failed ({$status}). Check the public media URL and Meta's format requirements, then create a new draft.");
            }

            usleep(1000000);
        }

        throw new RuntimeException('Instagram media is still processing. Retry this post later; the existing upload will be reused.');
    }

    private function request(string $endpoint, array $payload): array
    {
        $response = Http::asForm()->timeout(30)->post($endpoint, $payload);
        if ($response->failed()) {
            $message = (string) ($response->json('error.message') ?: $response->body());
            throw new RuntimeException("Meta API error: {$message}");
        }
        return $response->json() ?: [];
    }

    private function token(?string $reference): ?string
    {
        if ($reference && str_starts_with($reference, 'env:')) {
            return env(substr($reference, 4));
        }
        return env('META_FACEBOOK_PAGE_ACCESS_TOKEN') ?: env('META_INSTAGRAM_ACCESS_TOKEN');
    }

    private function defaultAccountId(string $provider): ?string
    {
        return $provider === 'facebook' ? env('META_FACEBOOK_PAGE_ID') : env('META_INSTAGRAM_ACCOUNT_ID');
    }

    private function mediaUrl(?int $mediaId): ?string
    {
        if (! $mediaId) return null;
        /** @var MediaAsset|null $asset */
        $asset = MediaAsset::find($mediaId);
        if ($asset && ! in_array($asset->mime_type, ['image/jpeg','image/png','image/webp','video/mp4'], true)) {
            throw new RuntimeException('Select a JPEG, PNG, WebP or MP4 asset for Meta publishing.');
        }
        if ($asset?->mime_type === 'video/mp4' && ! $asset->source_url && $asset->disk !== 'public') throw new RuntimeException('Video must be stored publicly or have a public HTTPS source URL.');
        $url = $asset?->source_url ?: ($asset?->imageDeliveryUrl());
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('Media must be reachable from Meta over HTTPS; configure source_url or public S3 storage.');
        }
        return $url;
    }
}
