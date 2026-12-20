<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CrmLead;
use App\Models\MarketingForm;
use App\Models\MarketingCampaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketingFormController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => MarketingForm::query()->withCount('leads')->with(['campaign:id,public_id,name,slug,status', 'versions' => fn ($q) => $q->latest('version')->limit(1)])->latest()->get()]);
    }

    public function leads(Request $request): JsonResponse
    {
        $query = CrmLead::query()->with('form:id,name,slug')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

$leads = $query->limit(100)->get();
        $views = DB::table('warehouse_share_links')->whereIn('lead_id', $leads->pluck('public_id'))->groupBy('lead_id')->select('lead_id')->selectRaw('sum(visit_count) as visits')->selectRaw('max(last_visited_at) as last_visited_at')->get()->keyBy('lead_id');
        $clicks = DB::table('warehouse_share_visits')->join('warehouse_share_links', 'warehouse_share_links.id', '=', 'warehouse_share_visits.warehouse_share_link_id')->whereIn('warehouse_share_links.lead_id', $leads->pluck('public_id'))->whereNotNull('warehouse_share_visits.warehouse_public_id')->groupBy('warehouse_share_links.lead_id')->select('warehouse_share_links.lead_id')->selectRaw('count(*) as clicks')->get()->keyBy('lead_id');
        $leads->each(function ($lead) use ($views, $clicks): void { $lead->setAttribute('warehouse_share_visits', (int) ($views[$lead->public_id]->visits ?? 0)); $lead->setAttribute('warehouse_share_clicks', (int) ($clicks[$lead->public_id]->clicks ?? 0)); $lead->setAttribute('warehouse_share_last_visited_at', $views[$lead->public_id]->last_visited_at ?? null); });
        return response()->json(['data' => $leads]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateDefinition($request);
        $form = DB::transaction(function () use ($data, $request) {
            $form = MarketingForm::create(['name' => $data['name'], 'slug' => $data['slug'], 'status' => $data['status'], 'campaign_id' => $data['campaign_id'] ?? null, 'current_version' => 1, 'created_by' => $request->user()->id]);
            $form->versions()->create(['version' => 1, 'fields' => $data['fields'], 'consent_text' => $data['consent_text'], 'success_message' => $data['success_message'], 'created_by' => $request->user()->id]);

            return $form;
        });

        return response()->json(['data' => $form->load('versions')], 201);
    }

    public function addVersion(Request $request, MarketingForm $form): JsonResponse
    {
        $data = $this->validateDefinition($request, $form);
        $version = DB::transaction(function () use ($data, $request, $form) {
            $next = $form->current_version + 1;
            $version = $form->versions()->create(['version' => $next, 'fields' => $data['fields'], 'consent_text' => $data['consent_text'], 'success_message' => $data['success_message'], 'created_by' => $request->user()->id]);
            $form->update(['name' => $data['name'], 'slug' => $data['slug'], 'status' => $data['status'], 'campaign_id' => $data['campaign_id'] ?? null, 'current_version' => $next]);

            return $version;
        });

        return response()->json(['data' => $version], 201);
    }

    public function publicForm(string $slug): JsonResponse
    {
        $form = MarketingForm::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        $version = $form->versions()->where('version', $form->current_version)->firstOrFail();

        return response()->json(['data' => ['name' => $form->name, 'slug' => $form->slug, 'version' => $version->version, 'fields' => $version->fields, 'consent_text' => $version->consent_text, 'success_message' => $version->success_message]]);
    }

    public function submit(Request $request, string $slug): JsonResponse
    {
        $form = MarketingForm::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        $version = $form->versions()->where('version', $form->current_version)->firstOrFail();
        $rules = ['name' => ['required', 'string', 'max:120'], 'email' => ['nullable', 'email', 'required_without:phone', 'max:255'], 'phone' => ['nullable', 'string', 'required_without:email', 'max:32'], 'company' => ['nullable', 'string', 'max:180'], 'message' => ['nullable', 'string', 'max:5000'], 'consent' => ['accepted'], 'website' => ['nullable', 'max:0'], 'utm_source' => ['nullable', 'string', 'max:120'], 'utm_medium' => ['nullable', 'string', 'max:120'], 'utm_campaign' => ['nullable', 'string', 'max:180'], 'utm_content' => ['nullable', 'string', 'max:180'], 'utm_term' => ['nullable', 'string', 'max:180'], 'fbclid' => ['nullable', 'string', 'max:255'], 'referrer' => ['nullable', 'url', 'max:2048'], 'data' => ['nullable', 'array'], 'warehouse_id' => ['nullable', 'string', 'size:26', Rule::exists('warehouses', 'public_id')->where('status', 'published')]];
        if ($slug === 'rental-enquiry') {
            $phone = $request->input('phone');
            if (is_string($phone) && strlen($phone) <= 32 && preg_match('/^\+?[0-9 ().-]+$/D', $phone)) $request->merge(['phone' => preg_replace('/[^0-9]/', '', $phone)]);
            $rules['phone'] = ['nullable', 'required_without:email', 'regex:/^[0-9]{8,15}$/'];
            $rules['data.vehicle_id'] = ['nullable', 'string', 'max:26'];
            $rules['data.vehicle_name'] = ['nullable', 'string', 'max:180'];
            $rules['data.enquiry_channel'] = ['nullable', 'string', 'max:40'];
            $rules['data.subject'] = ['nullable', 'string', 'max:120'];
            $rules['data.pickup_date'] = ['nullable', 'required_with:data.return_date', 'date_format:Y-m-d'];
            $rules['data.return_date'] = ['nullable', 'required_with:data.pickup_date', 'date_format:Y-m-d', 'after:data.pickup_date'];
        }
        $data = $request->validate($rules);
        $leadData = $data['data'] ?? [];
        unset($leadData['warehouse_id'], $leadData['warehouse_name'], $leadData['warehouse_reference']);
        if (! empty($data['warehouse_id'])) {
            $warehouse = \App\Models\Warehouse::where('public_id', $data['warehouse_id'])->where('status', 'published')->firstOrFail();
            $leadData = array_merge($leadData, ['warehouse_id' => $warehouse->public_id, 'warehouse_name' => $warehouse->name, 'warehouse_reference' => $warehouse->reference]);
        }
        $campaign = $form->campaign;
        $post = ! empty($data['utm_content']) ? \App\Models\SocialPost::where('public_id', $data['utm_content'])->where('status', 'published')->first() : null;
        $linkedMarketing = $post ? \App\Models\MarketingPost::where('media->social_post_id', $post->public_id)->with('campaign')->first() : null;
        $campaign ??= $linkedMarketing?->campaign;
        $attribution = array_filter(['campaign_id' => $campaign?->public_id, 'campaign' => $campaign?->slug, 'utm_source' => $data['utm_source'] ?? $campaign?->source, 'utm_medium' => $data['utm_medium'] ?? $campaign?->medium, 'utm_campaign' => $data['utm_campaign'] ?? $campaign?->slug, 'utm_content' => $data['utm_content'] ?? null, 'utm_term' => $data['utm_term'] ?? null, 'fbclid' => $data['fbclid'] ?? null, 'referrer' => $data['referrer'] ?? null]);
        if ($post) $attribution += ['social_post_id' => $post->id, 'social_post_public_id' => $post->public_id, 'social_post_title' => $post->title];
        $lead = CrmLead::create(['maestro_customer_account_id' => $request->attributes->get('maestro_customer_account_id'), 'marketing_form_id' => $form->id, 'marketing_form_version_id' => $version->id, 'status' => 'new', 'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'company' => $data['company'] ?? null, 'message' => $data['message'] ?? null, 'data' => $leadData ?: null, 'attribution' => $attribution, 'consent_text' => $version->consent_text, 'consented_at' => now(), 'ip_hash' => hash_hmac('sha256', (string) $request->ip(), config('app.key')), 'user_agent_hash' => $request->userAgent() ? hash('sha256', $request->userAgent()) : null]);
        DB::table('event_outbox')->insert(['id' => (string) Str::ulid(), 'event_name' => 'crm.lead.created', 'event_version' => 1, 'aggregate_type' => 'crm_lead', 'aggregate_id' => $lead->public_id, 'payload' => json_encode(['lead_id' => $lead->public_id, 'form' => $form->slug, 'campaign' => $campaign?->slug, 'source' => $campaign?->source, 'medium' => $campaign?->medium, 'name' => $lead->name, 'phone' => $lead->phone, 'email' => $lead->email, 'message' => $lead->message, 'reference' => $lead->public_id, 'warehouse_id' => $leadData['warehouse_id'] ?? null, 'warehouse_name' => $leadData['warehouse_name'] ?? null, 'warehouse_reference' => $leadData['warehouse_reference'] ?? null]), 'deduplication_key' => 'crm.lead.created:'.$lead->public_id, 'occurred_at' => now(), 'available_at' => now(), 'attempts' => 0]);

        if($slug==='rental-enquiry' && !($request->user() instanceof \App\Models\MaestroCustomerAccount && $request->user()->testing))app(\App\Services\MaestroStaffNotificationService::class)->queue('enquiry_received',$lead->public_id);
        return response()->json(['data' => ['reference' => $lead->public_id, 'message' => $version->success_message]], 201);
    }

    public function updateLead(Request $request, CrmLead $lead): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'converted', 'closed'])]]);
        $lead->update($data);

        return response()->json(['data' => $lead->fresh()]);
    }

    private function validateDefinition(Request $request, ?MarketingForm $form = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:180'], 'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('marketing_forms', 'slug')->ignore($form)], 'status' => ['required', Rule::in(['draft', 'published', 'archived'])], 'campaign_id' => ['nullable', 'integer', 'exists:marketing_campaigns,id'], 'fields' => ['required', 'array', 'min:1', 'max:30'], 'fields.*.name' => ['required', 'string', 'max:80'], 'fields.*.label' => ['required', 'string', 'max:120'], 'fields.*.type' => ['required', Rule::in(['text', 'email', 'tel', 'textarea', 'select', 'checkbox'])], 'fields.*.required' => ['required', 'boolean'], 'consent_text' => ['required', 'string', 'max:2000'], 'success_message' => ['required', 'string', 'max:500']]);
    }
}
