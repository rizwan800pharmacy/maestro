<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use App\Models\NotificationRule;
use App\Services\NotificationDispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use App\Models\PlatformSetting;

class NotificationAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = NotificationDelivery::query()->with('user:id,name,email')->latest();
        if ($search = trim((string) $request->query('search'))) {
            $query->where(fn ($builder) => $builder->where('event_name', 'like', "%{$search}%")->orWhere('recipient', 'like', "%{$search}%"));
        }

        return response()->json(['data' => $query->limit(100)->get()]);
    }

    public function health(): JsonResponse
    {
        $channels = PlatformSetting::query()->where('group', 'notifications')->where('key', 'channels')->first()?->value ?? [];
        $providers = PlatformSetting::query()->where('group', 'notifications')->where('key', 'providers')->first()?->value ?? [];
        $email = PlatformSetting::query()->where('group', 'email')->where('key', 'configuration')->first()?->value ?? [];
        $demo = (bool) (PlatformSetting::query()->where('group', 'features')->where('key', 'flags')->first()?->value['demo_mode'] ?? true);
        $data = collect(['in_app', 'email', 'sms', 'whatsapp', 'push'])->mapWithKeys(function (string $channel) use ($channels, $providers, $email, $demo): array {
            $enabled = (bool) ($channels[$channel] ?? false);
            $configured = match ($channel) {
                'in_app' => true,
                'email' => (bool) ($email['enabled'] ?? false),
                default => filled($providers[$channel]['provider'] ?? null),
            };
            return [$channel => ['enabled' => $enabled, 'configured' => $configured, 'mode' => $demo ? 'demo' : 'live', 'provider' => $providers[$channel]['provider'] ?? ($channel === 'email' ? ($email['provider'] ?? null) : null)]];
        });

        return response()->json(['data' => ['demo_mode' => $demo, 'channels' => $data]]);
    }

    public function templates(): JsonResponse
    {
        return response()->json(['data' => NotificationTemplate::query()->orderBy('key')->orderBy('channel')->latest('version')->get()]);
    }

    public function rules(): JsonResponse
    {
        return response()->json(['data' => NotificationRule::query()->orderBy('event_name')->get()]);
    }

    public function storeRule(Request $request): JsonResponse
    {
        $rule = NotificationRule::create([...$this->ruleData($request), 'updated_by' => $request->user()->id]);
        return response()->json(['data' => $rule], 201);
    }

    public function updateRule(Request $request, NotificationRule $rule): JsonResponse
    {
        $rule->update([...$this->ruleData($request, $rule->id), 'updated_by' => $request->user()->id]);
        return response()->json(['data' => $rule->fresh()]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/'],
            'channel' => ['required', Rule::in(['email', 'sms', 'whatsapp', 'push', 'in_app'])],
            'locale' => ['required', Rule::in(['en', 'ar'])],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]);
        $template = DB::transaction(function () use ($data, $request): NotificationTemplate {
            $version = (int) NotificationTemplate::query()->where('key', $data['key'])->where('channel', $data['channel'])->where('locale', $data['locale'])->max('version') + 1;
            if ($data['status'] === 'published') {
                NotificationTemplate::query()->where('key', $data['key'])->where('channel', $data['channel'])->where('locale', $data['locale'])->update(['status' => 'archived']);
            }
            $template = NotificationTemplate::create([...$data, 'version' => $version, 'variables' => $this->variables(($data['subject'] ?? '').' '.$data['body'])]);
            DB::table('audit_logs')->insert(['actor_id' => $request->user()->id, 'organization_id' => $request->attributes->get('organization')->id, 'action' => 'notification.template.created', 'resource_type' => 'notification_template', 'resource_id' => (string) $template->id, 'after' => json_encode(['key' => $template->key, 'channel' => $template->channel, 'version' => $version]), 'request_id' => $request->header('X-Request-ID'), 'ip_address' => $request->ip(), 'created_at' => now()]);

            return $template;
        });

        return response()->json(['data' => $template], 201);
    }

    public function dispatch(NotificationDispatcher $dispatcher): JsonResponse
    {
        return response()->json(['data' => $dispatcher->dispatch()]);
    }

    public function retry(Request $request, NotificationDelivery $delivery): JsonResponse
    {
        abort_unless($delivery->status === 'failed', 422, 'Only failed deliveries can be retried.');
        $eventId = Str::before((string) $delivery->deduplication_key, ':');
        $event = DB::table('event_outbox')->where('id', $eventId)->first();
        abort_unless($event, 422, 'The source event is no longer available for retry.');

        DB::transaction(function () use ($delivery, $eventId): void {
            // Remove only this failed channel delivery; successful sibling channels remain idempotent.
            $delivery->delete();
            DB::table('event_outbox')->where('id', $eventId)->update(['processed_at' => null, 'available_at' => now()]);
        });

        DB::table('audit_logs')->insert([
            'actor_id' => $request->user()->id,
            'organization_id' => $request->attributes->get('organization')->id,
            'action' => 'notification.delivery.retry_requested',
            'resource_type' => 'notification_delivery',
            'resource_id' => (string) $delivery->id,
            'after' => json_encode(['event_id' => $eventId, 'channel' => $delivery->channel]),
            'request_id' => $request->header('X-Request-ID'),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['data' => ['status' => 'queued', 'event_id' => $eventId]]);
    }

    private function variables(string $content): array
    {
        preg_match_all('/{{\s*([a-zA-Z0-9_]+)\s*}}/', $content, $matches);

        return array_values(array_unique($matches[1]));
    }

    private function ruleData(Request $request, ?int $ignore = null): array
    {
        return $request->validate([
            'event_name' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/', Rule::unique('notification_rules', 'event_name')->ignore($ignore)],
            'name' => ['required', 'string', 'max:160'],
            'template_key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => [Rule::in(['email', 'sms', 'whatsapp', 'push', 'in_app'])],
            'recipient_scope' => ['required', Rule::in(['customer', 'supplier', 'both'])],
            'enabled' => ['required', 'boolean'],
        ]);
    }
}
