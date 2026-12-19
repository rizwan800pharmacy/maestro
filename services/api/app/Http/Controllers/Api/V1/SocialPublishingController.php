<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use App\Models\SocialPost;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\Social\MetaGraphPublisher;
use App\Models\SocialPostVariant;

class SocialPublishingController extends Controller
{
    public function accounts(): JsonResponse
    {
        return response()->json(['data' => SocialAccount::query()->latest()->get()]);
    }

    public function targetingOptions(Request $request, MetaGraphPublisher $publisher): JsonResponse
    {
        $data = $request->validate(['account'=>['required','string','exists:social_accounts,public_id'], 'type'=>['required',Rule::in(['city','locale'])], 'query'=>['required','string','min:2','max:100']]);
        try { $results = $publisher->searchTargetingOptions(SocialAccount::where('public_id',$data['account'])->firstOrFail(), $data['type'], $data['query']); }
        catch (\RuntimeException $e) { throw ValidationException::withMessages(['targeting'=>[$e->getMessage()]]); }
        return response()->json(['data'=>$results]);
    }

    public function posts(): JsonResponse
    {
        $settings = PlatformSetting::where('group', 'integrations')->where('key', 'channels')->first()?->value ?? [];
        $base = rtrim(($settings['public_app_url'] ?? '') ?: config('app.url'), '/');
        $posts = SocialPost::query()->with(['variants.account', 'variants.media:id,public_id,source_url,mime_type', 'regionalContent.campaign:id,public_id,name', 'regionalContent.market:id,code,name'])->latest()->get();
        foreach ($posts as $post) {
            $post->setAttribute('suggested_website', $base.'/?'.http_build_query(['utm_source' => 'meta', 'utm_medium' => 'organic_social', 'utm_content' => $post->public_id]));
            $post->setAttribute('suggested_whatsapp_phone', $settings['whatsapp_business_phone'] ?? '');
            $post->setAttribute('suggested_whatsapp_message', 'Hello Maestro, I am interested in '.$post->title.'.');
        }
        return response()->json(['data' => $posts]);
    }

    public function storeAccount(Request $request): JsonResponse
    {
        $data = $request->validate(['provider' => ['required', Rule::in(['linkedin', 'facebook', 'instagram'])], 'name' => ['required', 'string', 'max:180'], 'provider_account_id' => ['nullable', 'string', 'max:255'], 'credential_reference' => ['required', 'string', 'max:255', 'regex:/^(env|vault):/']]);
        $account = SocialAccount::create([...$data, 'status' => 'active', 'created_by' => $request->user()->id]);
        $this->audit($request, 'social.account.created', 'social_account', $account->public_id, ['provider' => $account->provider]);

        return response()->json(['data' => $account], 201);
    }

    public function updateAccount(Request $request, SocialAccount $account): JsonResponse
    {
        $data = $request->validate(['name'=>['required','string','max:180'], 'status'=>['required',Rule::in(['active','inactive'])], 'is_global'=>['required','boolean'], 'market_codes'=>['nullable','array','max:100'], 'market_codes.*'=>['string','distinct','exists:marketing_markets,code'], 'default_language'=>['nullable',Rule::in(['en','ar','bilingual'])], 'default_currency'=>['nullable','regex:/^[A-Z]{3}$/'], 'default_timezone'=>['nullable','timezone']]);
        if (! $data['is_global'] && empty($data['market_codes'])) throw ValidationException::withMessages(['market_codes'=>'Select at least one country for a regional account.']);
        $account->update($data);
        $this->audit($request, 'social.account.updated', 'social_account', $account->public_id, ['status'=>$account->status, 'is_global'=>$account->is_global]);
        return response()->json(['data'=>$account->fresh()]);
    }

    public function storePost(Request $request): JsonResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'page_id' => ['nullable', 'string', 'exists:pages,public_id'], 'whatsapp_cta_enabled' => ['sometimes', 'boolean'], 'whatsapp_cta_label' => ['nullable', 'string', 'max:80'], 'whatsapp_cta_message' => ['nullable', 'string', 'max:1000'], 'whatsapp_cta_phone' => ['nullable', 'string', 'max:40'], 'variants' => ['required', 'array', 'min:1', 'max:10'], 'variants.*.account_id' => ['required', 'string', 'exists:social_accounts,public_id'], 'variants.*.body' => ['required', 'string', 'max:5000'], 'variants.*.link_url' => ['nullable', 'url', 'max:2048'], 'variants.*.media_id' => ['nullable', 'string', 'exists:media_assets,public_id'], 'variants.*.regional_targeting' => ['nullable', 'array:mode,countries'], 'variants.*.regional_targeting.mode' => ['required_with:variants.*.regional_targeting', Rule::in(['restriction','preference','regional'])], 'variants.*.regional_targeting.countries' => ['required_with:variants.*.regional_targeting','array','min:1','max:25'], 'variants.*.regional_targeting.countries.*' => ['required','string','distinct','regex:/^[A-Z]{2}$/','exists:marketing_markets,code']]);
        $post = DB::transaction(function () use ($data, $request) {
            $post = SocialPost::create(['title' => $data['title'], 'page_id' => isset($data['page_id']) ? Page::where('public_id', $data['page_id'])->value('id') : null, 'status' => 'draft', 'created_by' => $request->user()->id, 'whatsapp_cta_enabled' => $data['whatsapp_cta_enabled'] ?? false, 'whatsapp_cta_label' => $data['whatsapp_cta_label'] ?? null, 'whatsapp_cta_message' => $data['whatsapp_cta_message'] ?? null, 'whatsapp_cta_phone' => $data['whatsapp_cta_phone'] ?? null]);
            foreach ($data['variants'] as $variant) {
                $post->variants()->create(['social_account_id' => SocialAccount::where('public_id', $variant['account_id'])->value('id'), 'body' => $variant['body'], 'link_url' => $variant['link_url'] ?? null, 'media_asset_id' => isset($variant['media_id']) ? MediaAsset::where('public_id', $variant['media_id'])->value('id') : null, 'regional_targeting' => $variant['regional_targeting'] ?? null, 'status' => 'draft']);
            }

return $post;
        });
        $this->audit($request, 'social.post.created', 'social_post', $post->public_id, ['variants' => count($data['variants'])]);

        return response()->json(['data' => $post->load('variants.account')], 201);
    }

    public function createFromVehicle(Request $request, \App\Models\RentalVehicle $vehicle): JsonResponse
    {
        abort_unless($vehicle->status === 'available', 422, 'Only vehicles in service can be promoted.');
        $data = $request->validate(['account_ids'=>['required','array','min:1','max:10'],'account_ids.*'=>['required','string','distinct','exists:social_accounts,public_id']]);
        $base = rtrim((string) config('rental.public_url'), '/');
        $url = $base.$vehicle->image_url;
        $asset = MediaAsset::firstOrCreate(['path'=>'rental-vehicles/'.$vehicle->public_id], ['disk'=>'public','original_name'=>$vehicle->name.'.jpg','mime_type'=>'image/jpeg','size_bytes'=>0,'sha256'=>hash('sha256',$vehicle->public_id),'source_url'=>$url,'alt_text'=>$vehicle->name,'uploaded_by'=>$request->user()->id]);
        $post = DB::transaction(function () use ($request,$data,$vehicle,$base,$asset) {
            $post=SocialPost::create(['title'=>'Vehicle: '.$vehicle->name,'status'=>'draft','created_by'=>$request->user()->id]);
            foreach (SocialAccount::whereIn('public_id',$data['account_ids'])->where('status','active')->get() as $account) {
                $link=$base.'/?'.http_build_query(['vehicle'=>$vehicle->public_id,'utm_source'=>$account->provider,'utm_medium'=>'organic_social','utm_content'=>$post->public_id]);
                $post->variants()->create(['social_account_id'=>$account->id,'body'=>sprintf('Discover %s with Maestro Rent a Car. %s seats · %s · %s. Contact our team for availability and current rates.',$vehicle->name,$vehicle->seats,$vehicle->transmission,$vehicle->branch),'link_url'=>$link,'media_asset_id'=>$asset->id,'status'=>'draft']);
            }
            if ($post->variants()->count() !== count($data['account_ids'])) throw ValidationException::withMessages(['account_ids'=>'All selected accounts must be active.']);
            return $post;
        });
        $this->audit($request,'social.vehicle.post.created','social_post',$post->public_id,['vehicle'=>$vehicle->public_id]);
        return response()->json(['data'=>$post->load('variants.account')],201);
    }

    public function createFromWarehouse(Request $request, Warehouse $warehouse): JsonResponse
    {
        abort_unless($warehouse->status === 'published', 422, 'Only published warehouses can be shared.');
        $data = $request->validate(['account_ids' => ['required', 'array', 'min:1', 'max:10'], 'account_ids.*' => ['string', 'exists:social_accounts,public_id'], 'media_id' => ['nullable', 'string', 'exists:media_assets,public_id'], 'whatsapp_cta_enabled' => ['sometimes', 'boolean'], 'whatsapp_cta_label' => ['nullable', 'string', 'max:80'], 'whatsapp_cta_message' => ['nullable', 'string', 'max:1000'], 'whatsapp_cta_phone' => ['nullable', 'string', 'max:40']]);
        if (empty($data['media_id']) && SocialAccount::whereIn('public_id', $data['account_ids'])->where('provider', 'instagram')->exists()) {
            throw ValidationException::withMessages(['media_id' => 'Select a public image from the media library for Instagram.']);
        }
        $settings = PlatformSetting::query()->where('group', 'integrations')->where('key', 'channels')->first()?->value ?? [];
        $base = rtrim(($settings['public_app_url'] ?? '') ?: config('app.url'), '/');
        $warehouseUrl = $base.'/warehouses/'.$warehouse->public_id;
        $body = sprintf('%s — %s, %s. %s sqm available of %s sqm. Explore this warehouse on LOGISTI: %s', $warehouse->name, $warehouse->city ?: $warehouse->emirate, $warehouse->storage_type, number_format((float) $warehouse->available_capacity_sqm), number_format((float) $warehouse->total_capacity_sqm), $warehouseUrl);
        $link = $warehouseUrl;
        $data['whatsapp_cta_message'] ??= 'Hello, I am interested in '.$warehouse->name.'.';
        $title = 'Warehouse: '.$warehouse->name;
        $post = DB::transaction(function () use ($request, $data, $body, $link, $title): SocialPost {
            $post = SocialPost::create(['title' => $title, 'status' => 'draft', 'created_by' => $request->user()->id, 'whatsapp_cta_enabled' => $data['whatsapp_cta_enabled'] ?? false, 'whatsapp_cta_label' => $data['whatsapp_cta_label'] ?? 'Connect on WhatsApp', 'whatsapp_cta_message' => $data['whatsapp_cta_message'] ?? null, 'whatsapp_cta_phone' => $data['whatsapp_cta_phone'] ?? null]);
            foreach ($data['account_ids'] as $accountId) {
                $post->variants()->create(['social_account_id' => SocialAccount::where('public_id', $accountId)->value('id'), 'body' => $body, 'link_url' => $link, 'media_asset_id' => isset($data['media_id']) ? MediaAsset::where('public_id', $data['media_id'])->value('id') : null, 'status' => 'draft']);
            }
            return $post;
        });
        $this->audit($request, 'social.warehouse.post.created', 'social_post', $post->public_id, ['warehouse' => $warehouse->public_id]);
        return response()->json(['data' => $post->load('variants.account')], 201);
    }

    public function approve(Request $request, SocialPost $post): JsonResponse
    {
        abort_unless($post->status === 'draft', 422, 'Only draft posts can be approved.');
        $post->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now()]);
        $this->audit($request, 'social.post.approved', 'social_post', $post->public_id, ['status' => 'approved']);

        return response()->json(['data' => $post->fresh('variants.account')]);
    }

    public function updateDraft(Request $request, SocialPost $post): JsonResponse
    {
        abort_unless($post->status === 'draft', 422, 'Only draft posts can be edited.');
        $data = $request->validate(['link_url' => ['nullable', 'url', 'max:2048'], 'whatsapp_cta_enabled' => ['required', 'boolean'], 'whatsapp_cta_message' => ['nullable', 'string', 'max:1000'], 'whatsapp_cta_phone' => ['nullable', 'string', 'max:40']]);
        DB::transaction(function () use ($post, $data): void {
            $locked = SocialPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'draft', 422, 'Only draft posts can be edited.');
            $locked->update(['whatsapp_cta_enabled' => $data['whatsapp_cta_enabled'], 'whatsapp_cta_message' => $data['whatsapp_cta_message'] ?? null, 'whatsapp_cta_phone' => $data['whatsapp_cta_phone'] ?? null, 'options_configured' => true]);
            $locked->variants()->update(['link_url' => $data['link_url'] ?? null]);
        });
        $this->audit($request, 'social.post.updated', 'social_post', $post->public_id, ['whatsapp_cta_enabled' => $data['whatsapp_cta_enabled'], 'website_link_set' => ! empty($data['link_url'])]);
        return response()->json(['data' => $post->fresh('variants.account')]);
    }

    public function schedule(Request $request, SocialPost $post): JsonResponse
    {
        abort_unless($post->status === 'approved', 422, 'Approve the post before scheduling.');
        $data = $request->validate(['scheduled_at' => ['required', 'date', 'after:now'], 'instagram_global_confirmed' => ['sometimes','boolean']]);
        $this->validateRegionalPublish($post, (bool) ($data['instagram_global_confirmed'] ?? false));
        $post->update(['status' => 'scheduled', 'scheduled_at' => $data['scheduled_at']]);
        $post->variants()->update(['status' => 'scheduled']);
        $this->audit($request, 'social.post.scheduled', 'social_post', $post->public_id, ['scheduled_at' => $data['scheduled_at']]);

        return response()->json(['data' => $post->fresh('variants.account')]);
    }

    public function publish(Request $request, SocialPost $post, MetaGraphPublisher $publisher): JsonResponse
    {
        abort_unless(in_array($post->status, ['approved', 'scheduled', 'failed'], true), 422, 'Approve the post before publishing.');
        $data = $request->validate(['instagram_global_confirmed' => ['sometimes','boolean']]);
        $this->validateRegionalPublish($post, (bool) ($data['instagram_global_confirmed'] ?? false));
        $demo = !config('rental.social_live');
        if (! $demo) {
            foreach ($post->variants()->with(['account'])->get() as $variant) {
                if ($variant->status === 'published' && $variant->provider_post_id) continue;
                $attempt = (int) DB::table('social_publish_attempts')->where('social_post_variant_id', $variant->id)->max('attempt') + 1;
                try {
                    $result = $publisher->publish($variant);
                    if (empty($result['id'])) throw new \RuntimeException('Provider did not return a post ID. Check the social account before retrying.');
                    DB::table('social_publish_attempts')->insert(['social_post_variant_id' => $variant->id, 'attempt' => $attempt, 'status' => 'published', 'provider_request_id' => $result['id'] ?? null, 'response' => json_encode($result), 'attempted_at' => now()]);
                    $variant->update(['status' => 'published', 'provider_post_id' => $result['id'] ?? null, 'metrics' => $result]);
                } catch (\Throwable $e) {
                    DB::table('social_publish_attempts')->insert(['social_post_variant_id' => $variant->id, 'attempt' => $attempt, 'status' => 'failed', 'error' => $e->getMessage(), 'attempted_at' => now()]);
                    $variant->update(['status' => 'failed']);
                    throw ValidationException::withMessages(['provider' => [$e->getMessage()]]);
                }
            }
            $post->update(['status' => 'published', 'published_at' => now()]);
            $this->audit($request, 'social.post.published', 'social_post', $post->public_id, ['demo_mode' => false]);
            return response()->json(['data' => $post->fresh('variants.account')]);
        }
        DB::transaction(function () use ($post) {
            foreach ($post->variants as $variant) {
                $attempt = (int) DB::table('social_publish_attempts')->where('social_post_variant_id', $variant->id)->max('attempt') + 1;
                DB::table('social_publish_attempts')->insert(['social_post_variant_id' => $variant->id, 'attempt' => $attempt, 'status' => 'simulated', 'response' => json_encode(['demo_mode' => true]), 'attempted_at' => now()]);
                $variant->update(['status' => 'published', 'provider_post_id' => 'demo-'.$variant->id]);
            }$post->update(['status' => 'published', 'published_at' => now()]);
        });
        $this->audit($request, 'social.post.published', 'social_post', $post->public_id, ['demo_mode' => true]);

        return response()->json(['data' => $post->fresh('variants.account')]);
    }

    private function validateRegionalPublish(SocialPost $post, bool $confirmed): void
    {
        $variants = $post->variants()->with('account')->get();
        foreach ($variants as $variant) {
            if ($confirmed && $variant->account->provider === 'instagram' && $variant->regional_targeting) $variant->instagram_global_acknowledged = true;
            try { app(MetaGraphPublisher::class)->validateRegionalTargeting($variant); }
            catch (\RuntimeException $e) { throw ValidationException::withMessages(['targeting' => [$e->getMessage()]]); }
        }
        if ($confirmed) foreach ($variants as $variant) if ($variant->isDirty('instagram_global_acknowledged')) $variant->save();
    }

    private function audit(Request $request, string $action, string $type, string $id, array $after): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => $action, 'resource_type' => $type, 'resource_id' => $id, 'after' => json_encode($after), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);
    }
}
