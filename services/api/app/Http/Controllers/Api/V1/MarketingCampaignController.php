<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MarketingCampaign;
use App\Models\MarketingMarket;
use App\Models\MarketingRegionalContent;
use App\Models\SocialAccount;
use App\Models\SocialPost;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketingCampaignController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => MarketingCampaign::query()->withCount('forms')->latest()->get()]);
    }

    public function show(MarketingCampaign $campaign): JsonResponse
    {
        return response()->json(['data' => $campaign->loadCount('forms')->load(['forms' => fn ($query) => $query->latest(), 'regionalContents.market', 'regionalContents.media', 'regionalContents.socialPosts' => fn ($query) => $query->withCount('visits'), 'regionalContents.socialPosts.variants'])]);
    }

    public function markets(): JsonResponse
    {
        return response()->json(['data' => MarketingMarket::query()->orderBy('name')->get()]);
    }

    public function saveMarket(Request $request): JsonResponse
    {
        $data = $request->validate(['code'=>['required','regex:/^[A-Z]{2}$/'], 'name'=>['required','string','max:255'], 'currency'=>['required','regex:/^[A-Z]{3}$/'], 'timezone'=>['required','timezone'], 'active'=>['required','boolean']]);
        $market = MarketingMarket::updateOrCreate(['code' => $data['code']], $data);
        return response()->json(['data' => $market]);
    }

    public function saveRegionalContent(Request $request, MarketingCampaign $campaign): JsonResponse
    {
        $data = $request->validate(['market_id'=>['nullable','integer','exists:marketing_markets,id'], 'language'=>['required',Rule::in(['en','ar','bilingual'])], 'headline'=>['nullable','string','max:255'], 'description'=>['nullable','string','max:5000'], 'caption'=>['required','string','max:5000'], 'hashtags'=>['nullable','string','max:2000'], 'call_to_action'=>['nullable','string','max:255'], 'landing_url'=>['nullable','url','max:2048'], 'media_asset_id'=>['nullable','integer','exists:media_assets,id'], 'scheduled_at'=>['nullable','date'], 'timezone'=>['required','timezone'], 'currency'=>['nullable','regex:/^[A-Z]{3}$/']]);
        $media = $request->validate(['media_id'=>['nullable','string','exists:media_assets,public_id']]);
        if (array_key_exists('media_id', $media)) $data['media_asset_id'] = isset($media['media_id']) ? MediaAsset::where('public_id', $media['media_id'])->value('id') : null;
        $schedule = $request->validate(['scheduled_local'=>['nullable','date_format:Y-m-d\TH:i']]);
        if (array_key_exists('scheduled_local', $schedule)) $data['scheduled_at'] = $schedule['scheduled_local'] ? \Carbon\Carbon::createFromFormat('!Y-m-d\TH:i', $schedule['scheduled_local'], $data['timezone'])->utc() : null;
        $data += $this->regionalAudience($request, $data['market_id'] ?? null);
        $entry = $campaign->regionalContents()->create($data);
        return response()->json(['data' => $entry->load('market','media')], 201);
    }

    public function updateRegionalContent(Request $request, MarketingCampaign $campaign, MarketingRegionalContent $content): JsonResponse
    {
        abort_unless($content->campaign_id === $campaign->id, 404);
        $data = $request->validate(['market_id'=>['nullable','integer','exists:marketing_markets,id'], 'language'=>['required',Rule::in(['en','ar','bilingual'])], 'headline'=>['nullable','string','max:255'], 'description'=>['nullable','string','max:5000'], 'caption'=>['required','string','max:5000'], 'hashtags'=>['nullable','string','max:2000'], 'call_to_action'=>['nullable','string','max:255'], 'landing_url'=>['nullable','url','max:2048'], 'media_asset_id'=>['nullable','integer','exists:media_assets,id'], 'scheduled_at'=>['nullable','date'], 'timezone'=>['required','timezone'], 'currency'=>['nullable','regex:/^[A-Z]{3}$/']]);
        $media = $request->validate(['media_id'=>['nullable','string','exists:media_assets,public_id']]);
        if (array_key_exists('media_id', $media)) $data['media_asset_id'] = isset($media['media_id']) ? MediaAsset::where('public_id', $media['media_id'])->value('id') : null;
        $schedule = $request->validate(['scheduled_local'=>['nullable','date_format:Y-m-d\TH:i']]);
        if (array_key_exists('scheduled_local', $schedule)) $data['scheduled_at'] = $schedule['scheduled_local'] ? \Carbon\Carbon::createFromFormat('!Y-m-d\TH:i', $schedule['scheduled_local'], $data['timezone'])->utc() : null;
        $data += $this->regionalAudience($request, $data['market_id'] ?? null);
        $content->update($data);
        return response()->json(['data' => $content->fresh(['market','media'])]);
    }

    public function createRegionalPost(Request $request, MarketingCampaign $campaign, MarketingRegionalContent $content): JsonResponse
    {
        abort_unless($content->campaign_id === $campaign->id, 404);
        $data = $request->validate(['account_ids'=>['required','array','min:1','max:10'], 'account_ids.*'=>['required','string','distinct','exists:social_accounts,public_id'], 'facebook_audience'=>['required',Rule::in(['restriction','preference'])]]);
        $accounts = SocialAccount::whereIn('public_id', $data['account_ids'])->where('status', 'active')->whereIn('provider', ['facebook','instagram'])->get();
        if ($accounts->count() !== count($data['account_ids'])) throw \Illuminate\Validation\ValidationException::withMessages(['account_ids'=>'Select active Facebook or Instagram accounts.']);
        $content->load('market');
        $parts = array_values(array_unique(array_filter(array_map(fn ($value) => trim((string) $value), [$content->headline,$content->caption,$content->description,$content->call_to_action,$content->hashtags]), fn ($value) => $value !== '')));
        $body = implode("\n\n", $parts);
        if ($accounts->contains('provider', 'instagram') && mb_strlen($body) > 2000) throw \Illuminate\Validation\ValidationException::withMessages(['caption'=>'Shorten this content before creating an Instagram draft; leave room for the website link and contact details.']);
        $post = DB::transaction(function () use ($request, $campaign, $content, $accounts, $data, $body) {
            $post = SocialPost::create(['title'=>$campaign->name.' — '.($content->market?->name ?? 'Global').' — '.$content->language, 'status'=>'draft', 'created_by'=>$request->user()->id, 'regional_content_id'=>$content->id, 'scheduled_at'=>$content->scheduled_at]);
            foreach ($accounts as $account) {
                $region = $content->market ? ['mode'=>$account->provider === 'instagram' ? 'regional' : $data['facebook_audience'], 'countries'=>[$content->market->code]] : null;
                if ($region && $account->provider === 'facebook') {
                    if ($content->target_cities) $region['cities'] = array_column($content->target_cities, 'key');
                    if ($content->target_locales) $region['locales'] = array_column($content->target_locales, 'key');
                }
                $link = $content->landing_url;
                if ($link && strtolower((string) parse_url($link, PHP_URL_HOST)) === strtolower((string) parse_url((string) config('rental.public_url'), PHP_URL_HOST))) {
                    [$withoutFragment, $fragment] = array_pad(explode('#', $link, 2), 2, null);
                    [$path, $query] = array_pad(explode('?', $withoutFragment, 2), 2, '');
                    parse_str($query, $params);
                    $params = array_merge($params, ['utm_source'=>$account->provider,'utm_medium'=>'organic_social','utm_campaign'=>$campaign->slug,'utm_content'=>$post->public_id]);
                    $link = $path.'?'.http_build_query($params).($fragment === null ? '' : '#'.$fragment);
                }
                $post->variants()->create(['social_account_id'=>$account->id,'body'=>$body,'link_url'=>$link,'media_asset_id'=>$content->media_asset_id,'regional_targeting'=>$region,'status'=>'draft']);
            }
            return $post;
        });
        return response()->json(['data'=>$post->load('variants.account')], 201);
    }

    private function regionalAudience(Request $request, ?int $marketId): array
    {
        $target = $request->validate(['target_cities'=>['nullable','array','max:25'], 'target_cities.*.key'=>['required','string','regex:/^[0-9]+$/'], 'target_cities.*.name'=>['required','string','max:200'], 'target_cities.*.country_code'=>['required','string','size:2'], 'target_locales'=>['nullable','array','max:25'], 'target_locales.*.key'=>['required','string','regex:/^[0-9]+$/'], 'target_locales.*.name'=>['required','string','max:200']]);
        $code = $marketId ? MarketingMarket::whereKey($marketId)->value('code') : null;
        foreach ($target['target_cities'] ?? [] as $city) if (! $code || $city['country_code'] !== $code) throw \Illuminate\Validation\ValidationException::withMessages(['target_cities'=>'Choose cities within the selected country.']);
        if (! $code && ! empty($target['target_locales'])) throw \Illuminate\Validation\ValidationException::withMessages(['target_locales'=>'Choose a country before selecting an audience language.']);
        return $target;
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $campaign = MarketingCampaign::create([...$data, 'created_by' => $request->user()->id]);
        return response()->json(['data' => $campaign], 201);
    }

    public function update(Request $request, MarketingCampaign $campaign): JsonResponse
    {
        $campaign->update($this->validated($request, $campaign));
        return response()->json(['data' => $campaign->fresh()]);
    }

    public function public(string $slug): JsonResponse
    {
        $campaign = MarketingCampaign::query()->where('slug', $slug)->where('status', 'active')->firstOrFail();
        return response()->json(['data' => $campaign->only(['public_id', 'name', 'slug', 'channel', 'source', 'medium', 'content'])]);
    }

    private function validated(Request $request, ?MarketingCampaign $campaign = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('marketing_campaigns', 'slug')->ignore($campaign)],
            'status' => ['required', Rule::in(['draft', 'active', 'paused', 'completed'])],
            'channel' => ['required', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:120'],
            'medium' => ['nullable', 'string', 'max:120'],
            'content' => ['nullable', 'string', 'max:180'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'settings' => ['nullable', 'array'],
        ]);
        $data['slug'] = Str::lower($data['slug']);
        return $data;
    }
}
