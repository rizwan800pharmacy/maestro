<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MarketingCampaign;
use App\Models\MarketingPost;
use App\Models\MarketingTemplate;
use App\Models\AiProvider;
use App\Models\MediaAsset;
use App\Models\SocialAccount;
use App\Models\SocialPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MarketingContentController extends Controller
{
    public function analytics(): JsonResponse
    {
        $campaigns = MarketingCampaign::query()->withCount('forms')->latest()->get();
        $leads = DB::table('crm_leads')->select(['status', 'attribution', 'data'])->get();
        $posts = MarketingPost::query()->select(['campaign_id', 'status'])->get()->groupBy('campaign_id');
        $visits = DB::table('social_post_visits')->selectRaw('campaign_id, count(*) as total')->whereNotNull('campaign_id')->groupBy('campaign_id')->pluck('total', 'campaign_id');
        $socialVisits = DB::table('social_post_visits')->join('social_posts', 'social_posts.id', '=', 'social_post_visits.social_post_id')->selectRaw('social_posts.public_id, social_posts.title, count(*) as visits')->groupBy('social_posts.id', 'social_posts.public_id', 'social_posts.title')->orderByDesc('visits')->get();
        $rows = $campaigns->map(function (MarketingCampaign $campaign) use ($leads, $posts, $visits): array {
            $matched = $leads->filter(function ($lead) use ($campaign): bool {
                $attribution = is_array($lead->attribution) ? $lead->attribution : (json_decode((string) $lead->attribution, true) ?: []);
                return ($attribution['campaign'] ?? null) === $campaign->slug || ($attribution['campaign_id'] ?? null) === $campaign->public_id;
            });
            $campaignPosts = $posts->get($campaign->id, collect());
            return ['public_id' => $campaign->public_id, 'name' => $campaign->name, 'status' => $campaign->status, 'channel' => $campaign->channel, 'forms' => $campaign->forms_count, 'posts' => $campaignPosts->count(), 'scheduled_posts' => $campaignPosts->where('status', 'scheduled')->count(), 'queued_posts' => $campaignPosts->where('status', 'queued')->count(), 'sent_posts' => $campaignPosts->where('status', 'sent')->count(), 'visits' => (int) ($visits[$campaign->id] ?? 0), 'leads' => $matched->count(), 'qualified' => $matched->where('status', 'qualified')->count(), 'converted' => $matched->where('status', 'converted')->count(), 'closed' => $matched->where('status', 'closed')->count()];
        });
        $warehouseInterests = $leads->map(function ($lead) {
            $data = is_array($lead->data) ? $lead->data : (json_decode((string) $lead->data, true) ?: []);
            return ! empty($data['warehouse_id']) ? ['id' => $data['warehouse_id'], 'name' => $data['warehouse_name'] ?? 'Warehouse', 'reference' => $data['warehouse_reference'] ?? '', 'status' => $lead->status] : null;
        })->filter()->groupBy('id')->map(fn ($items) => ['id' => $items->first()['id'], 'name' => $items->first()['name'], 'reference' => $items->first()['reference'], 'leads' => $items->count()])->sortByDesc('leads')->values();
        $vehicleIds = $leads->map(function ($lead) {
            $data = is_array($lead->data) ? $lead->data : (json_decode((string) $lead->data, true) ?: []);
            return !empty($data['vehicle_id']) ? ['id'=>(string)$data['vehicle_id'], 'name'=>$data['vehicle_name'] ?? null] : null;
        })->filter()->groupBy('id');
        $vehicleRecords = \App\Models\RentalVehicle::whereIn('public_id', $vehicleIds->keys()->all())->get(['public_id','name','reference'])->keyBy('public_id');
        $vehicleInterests = $vehicleIds->map(function ($items, $id) use ($vehicleRecords) {
            $vehicle = $vehicleRecords->get($id);
            return ['id'=>$id, 'name'=>$vehicle?->name ?: ($items->first()['name'] ?: 'Vehicle'), 'reference'=>$vehicle?->reference ?: '—', 'leads'=>$items->count()];
        })->sortByDesc('leads')->values();
        return response()->json(['data' => ['summary' => ['campaigns' => $campaigns->count(), 'posts' => $rows->sum('posts'), 'queued_posts' => $rows->sum('queued_posts'), 'visits' => (int) $socialVisits->sum('visits'), 'leads' => $leads->count(), 'qualified' => $leads->where('status', 'qualified')->count(), 'converted' => $leads->where('status', 'converted')->count(), 'warehouse_interests' => $warehouseInterests->sum('leads'), 'vehicle_interests' => $vehicleInterests->sum('leads')], 'campaigns' => $rows->values(), 'social_posts' => $socialVisits, 'warehouse_interests' => $warehouseInterests, 'vehicle_interests' => $vehicleInterests]]);
    }

    public function templates(): JsonResponse { return response()->json(['data' => MarketingTemplate::query()->latest()->get()]); }

    public function storeTemplate(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:180'], 'channel' => ['required', Rule::in(['email', 'whatsapp', 'sms', 'push', 'social'])], 'subject' => ['nullable', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000'], 'variables' => ['nullable', 'array'], 'status' => ['required', Rule::in(['draft', 'approved', 'archived'])]]);
        return response()->json(['data' => MarketingTemplate::create([...$data, 'created_by' => $request->user()->id])], 201);
    }

    public function posts(): JsonResponse { return response()->json(['data' => MarketingPost::query()->with(['campaign:id,public_id,name', 'template:id,public_id,name'])->latest()->get()]); }

    public function generateSocialDraft(Request $request): JsonResponse
    {
        $request->merge(['channel' => 'social', 'persist' => false]);
        return $this->generateDraft($request);
    }

    public function generateDraft(Request $request): JsonResponse
    {
        $data = $request->validate(['campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'channel' => ['required', Rule::in(['email', 'whatsapp', 'sms', 'push', 'social'])], 'brief' => ['required', 'string', 'max:1000'], 'instruction' => ['nullable', 'string', 'max:1000'], 'persist' => ['nullable', 'boolean'], 'media_id' => ['nullable', 'string', 'exists:media_assets,public_id']]);
        $campaign = ! empty($data['campaign_id']) ? MarketingCampaign::find($data['campaign_id']) : null;
        $title = ($campaign?->name ?? 'Maestro Rent a Car') . ' — AI draft';
        $provider = AiProvider::query()->where('organization_id', $request->attributes->get('organization')->id)->where('status', 'active')->where('is_default', true)->first();
        $body = null;
        if ($provider && $provider->provider === 'ollama') {
            $baseUrl = rtrim((string) ($provider->settings['base_url'] ?? config('ai.ollama.base_url')), '/');
            $prompt = "Write a concise, professional Maestro Rent a Car vehicle rental marketing message for {$data['channel']}. Brief: {$data['brief']}. Instruction: ".($data['instruction'] ?? 'Create a new draft').". Use only this information, do not invent prices, availability, guarantees or customer claims. Return only the message body as plain text.";
            try {
                $body = (string) Http::timeout(max(60, (int) config('ai.ollama.timeout')))->post($baseUrl.'/api/generate', ['model' => $provider->model ?: config('ai.ollama.model'), 'prompt' => $prompt, 'stream' => false, 'options' => ['temperature' => 0.3]])->throw()->json('response');
            } catch (\Throwable) {
                $body = null;
            }
        }
        if (! trim((string) $body)) return response()->json(['message' => 'The configured Ollama provider could not generate a response. Check the provider and model settings.'], 503);
        if (($data['persist'] ?? true) === false) {
            return response()->json(['data' => ['body' => trim($body)], 'approval_required' => true]);
        }
        $body = trim($body);
        $post = MarketingPost::create(['campaign_id' => $campaign?->id, 'title' => $title, 'channel' => $data['channel'], 'body' => $body, 'subject' => $data['channel'] === 'email' ? $title : null, 'status' => 'draft', 'media' => ['generated_by' => 'maestro-operations-copilot', 'brief' => $data['brief'], 'asset_id' => $data['media_id'] ?? null], 'created_by' => $request->user()->id]);
        return response()->json(['data' => $post->load('campaign'), 'approval_required' => true], 201);
    }

    public function storePost(Request $request): JsonResponse
    {
        $data = $request->validate(['campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'template_id' => ['nullable', 'integer', 'exists:marketing_templates,id'], 'title' => ['required', 'string', 'max:180'], 'channel' => ['required', Rule::in(['email', 'whatsapp', 'sms', 'push', 'social'])], 'subject' => ['nullable', 'string', 'max:255'], 'body' => ['required', 'string', 'max:20000'], 'media' => ['nullable', 'array'], 'scheduled_at' => ['nullable', 'date'], 'status' => ['required', Rule::in(['draft', 'approved', 'scheduled', 'queued', 'paused', 'sent'])]]);
        return response()->json(['data' => MarketingPost::create([...$data, 'created_by' => $request->user()->id])], 201);
    }

    public function socialDraft(Request $request, MarketingPost $post): JsonResponse
    {
        $data = $request->validate(['account_ids' => ['required', 'array', 'min:1', 'max:10'], 'account_ids.*' => ['distinct', 'string', 'exists:social_accounts,public_id'], 'link_url' => ['nullable', 'url', 'max:2048']]);
        abort_unless($post->channel === 'social', 422, 'Only social marketing posts can create a social draft.');
        $accounts = SocialAccount::whereIn('public_id', $data['account_ids'])->whereIn('provider', ['facebook', 'instagram'])->where('status', 'active')->get();
        abort_unless($accounts->count() === count($data['account_ids']), 422, 'Select active Facebook or Instagram accounts.');
        $asset = ! empty($post->media['asset_id']) ? MediaAsset::where('public_id', $post->media['asset_id'])->first() : null;
        if ($accounts->contains('provider', 'instagram') && (! $asset || ! str_starts_with($asset->mime_type, 'image/'))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['media' => 'Select an image before creating an Instagram draft.']);
        }
        $social = DB::transaction(function () use ($post, $accounts, $asset, $data, $request) {
            $locked = MarketingPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
            $existing = SocialPost::where('public_id', $locked->media['social_post_id'] ?? '')->first();
            if ($existing) return $existing;
            $social = SocialPost::create(['title' => $locked->title, 'status' => 'draft', 'created_by' => $request->user()->id]);
            foreach ($accounts as $account) $social->variants()->create(['social_account_id' => $account->id, 'body' => $locked->body, 'link_url' => $data['link_url'] ?? null, 'media_asset_id' => $asset?->id, 'status' => 'draft']);
            $locked->update(['media' => [...($locked->media ?? []), 'social_post_id' => $social->public_id]]);
            return $social;
        });
        return response()->json(['data' => $social->load('variants.account')], 201);
    }

    public function approvePost(MarketingPost $post): JsonResponse
    {
        abort_unless($post->status === 'draft', 422, 'Only draft posts can be approved.');
        $post->update(['status' => 'approved']);
        return response()->json(['data' => $post->fresh(['campaign', 'template'])]);
    }

    public function schedulePost(Request $request, MarketingPost $post): JsonResponse
    {
        abort_unless($post->status === 'approved', 422, 'Approve the post before scheduling.');
        $data = $request->validate(['scheduled_at' => ['required', 'date', 'after:now']]);
        $post->update(['status' => 'scheduled', 'scheduled_at' => $data['scheduled_at']]);
        return response()->json(['data' => $post->fresh(['campaign', 'template'])]);
    }
}
