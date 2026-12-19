<?php
namespace App\Services\Social;

use App\Models\MediaAsset;
use App\Models\PlatformSetting;
use App\Models\SocialPostVariant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Publishes an approved company-page variant with an explicitly provisioned token. */
class LinkedInPublisher
{
    public function publish(SocialPostVariant $variant): array
    {
        $account = $variant->account;
        $reference = (string) $account->credential_reference;
        if ($reference === 'oauth:linkedin') {
            if ($account->oauth_token_expires_at && $account->oauth_token_expires_at->isPast()) throw new RuntimeException('LinkedIn authorization expired. Reconnect the account.');
            $token = (string) $account->oauth_access_token;
        } elseif (preg_match('/^env:([A-Z][A-Z0-9_]{0,100})$/', $reference, $match)) {
            $token = (string) env($match[1], '');
        } else {
            throw new RuntimeException('LinkedIn requires an authorized account or a server environment token reference.');
        }
        if ($token === '') throw new RuntimeException('LinkedIn access token is not configured on the server.');
        $orgId = preg_replace('/^urn:li:organization:/', '', (string) $account->provider_account_id);
        if (! preg_match('/^[0-9]+$/', $orgId)) throw new RuntimeException('Configure a valid numeric LinkedIn organization ID.');
        $owner = 'urn:li:organization:'.$orgId;
        $version = (string) config('services.linkedin.api_version', '202611');
        if (! preg_match('/^20[0-9]{4}$/', $version)) throw new RuntimeException('Invalid LinkedIn API version configuration.');
        $client = fn () => Http::timeout(30)->withToken($token)->withHeaders(['LinkedIn-Version' => $version, 'X-Restli-Protocol-Version' => '2.0.0'])->acceptJson();
        $text = trim((string) $variant->body);
        if ($variant->link_url && ! str_contains($text, $variant->link_url)) $text .= "\n\n".$variant->link_url;
        if ($variant->post?->whatsapp_cta_enabled) {
            $settings = PlatformSetting::where('group', 'integrations')->where('key', 'channels')->first()?->value ?? [];
            $phone = preg_replace('/\D+/', '', $variant->post->whatsapp_cta_phone ?: ($settings['whatsapp_business_phone'] ?? ''));
            if (! preg_match('/^[1-9][0-9]{7,14}$/', $phone)) throw new RuntimeException('Configure a valid WhatsApp business phone before publishing.');
            $message = ($variant->post->whatsapp_cta_message ?: 'Hello, I am interested in your logistics services.')."\n\n[LOGISTI:".app(PostReference::class)->token($variant->post).']';
            $text .= "\n\n".($variant->post->whatsapp_cta_label ?: 'Connect on WhatsApp').': https://wa.me/'.$phone.'?text='.rawurlencode($message);
        }
        $payload = ['author' => $owner, 'commentary' => $text, 'visibility' => 'PUBLIC', 'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []], 'lifecycleState' => 'PUBLISHED', 'isReshareDisabledByAuthor' => false];
        if ($variant->media_asset_id) {
            $asset = MediaAsset::findOrFail($variant->media_asset_id);
            if (! in_array($asset->mime_type, ['image/jpeg', 'image/png', 'image/gif'], true) || $asset->size_bytes > 20000000) throw new RuntimeException('LinkedIn image must be JPEG, PNG or GIF and under 20 MB.');
            $initialized = $client()->post('https://api.linkedin.com/rest/images?action=initializeUpload', ['initializeUploadRequest' => ['owner' => $owner]]);
            if (! $initialized->successful()) throw new RuntimeException('LinkedIn image upload initialization failed (HTTP '.$initialized->status().'). Check API access and token permissions.');
            $uploadUrl = (string) $initialized->json('value.uploadUrl');
            $imageUrn = (string) $initialized->json('value.image');
            $host = parse_url($uploadUrl, PHP_URL_HOST);
            if (parse_url($uploadUrl, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || ! preg_match('/(^|\\.)linkedin\\.com$/i', $host) || ! preg_match('/^urn:li:image:[A-Za-z0-9_-]+$/', $imageUrn)) throw new RuntimeException('LinkedIn returned an invalid image upload destination.');
            $bytes = Storage::disk($asset->disk)->get($asset->path);
            $uploaded = Http::timeout(60)->withoutRedirecting()->withToken($token)->withBody($bytes, 'application/octet-stream')->put($uploadUrl);
            if (! $uploaded->successful()) throw new RuntimeException('LinkedIn image upload failed (HTTP '.$uploaded->status().').');
            $payload['content'] = ['media' => ['id' => $imageUrn, 'title' => mb_substr((string) ($asset->alt_text ?: $asset->original_name), 0, 200)]];
        }
        $response = $client()->post('https://api.linkedin.com/rest/posts', $payload);
        if (! $response->successful()) throw new RuntimeException('LinkedIn publishing failed (HTTP '.$response->status().'). Check organization role, product approval and token permissions.');
        $id = (string) $response->header('x-restli-id');
        if ($id === '') throw new RuntimeException('LinkedIn returned no post ID. Check LinkedIn before retrying to avoid a duplicate post.');
        return ['id' => $id, 'provider' => 'linkedin'];
    }
}
