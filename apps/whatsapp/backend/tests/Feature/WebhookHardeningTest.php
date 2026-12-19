<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WebhookHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.whatsapp.app_secret', '');
        config()->set('wa.webhook_rate_limit_per_minute', 120);
        Cache::flush();
    }

    public function test_webhook_feature_gate_blocks_when_integration_feature_disabled(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(false, 'tenant-webhook-disabled');

        $payload = $this->buildInboundPayload('wamid-disabled-1', '971581900001', 'Hello');

        $this->postJson('/api/webhook/whatsapp', $payload, [
            'X-Tenant-Id' => (string) $tenantId,
        ])->assertStatus(403)->assertJsonPath('feature_key', 'INTEGRATION_WEBHOOKS');
    }

    public function test_duplicate_webhook_payload_is_idempotent_for_message_creation(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'tenant-webhook-idempotent');
        $this->seedExistingConversation($tenantId, '971581900010');

        $payload = $this->buildInboundPayload('wamid-dup-1', '971581900010', 'Hello first');

        $this->postJson('/api/webhook/whatsapp', $payload, [
            'X-Tenant-Id' => (string) $tenantId,
        ])->assertOk();

        $this->postJson('/api/webhook/whatsapp', $payload, [
            'X-Tenant-Id' => (string) $tenantId,
        ])->assertOk()->assertJsonPath('duplicate', true);

        $this->assertSame(1, Message::query()->where('wamid', 'wamid-dup-1')->count());
        $this->assertSame(
            1,
            DB::table('integ_webhook_ingests')
                ->where('tenant_id', $tenantId)
                ->where('provider', 'whatsapp')
                ->where('message_id', '__payload__')
                ->count()
        );
        $this->assertSame(
            1,
            DB::table('integ_webhook_ingests')
                ->where('tenant_id', $tenantId)
                ->where('provider', 'whatsapp')
                ->where('message_id', 'wamid-dup-1')
                ->count()
        );
    }

    public function test_webhook_rate_limit_is_enforced_per_tenant_and_source(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'tenant-webhook-rate-limit');
        $this->seedExistingConversation($tenantId, '971581900111');
        config()->set('wa.webhook_rate_limit_per_minute', 1);

        $payload1 = $this->buildInboundPayload('wamid-rate-1', '971581900111', 'Msg 1');
        $payload2 = $this->buildInboundPayload('wamid-rate-2', '971581900111', 'Msg 2');

        $this->postJson('/api/webhook/whatsapp', $payload1, [
            'X-Tenant-Id' => (string) $tenantId,
        ])->assertOk();

        $this->postJson('/api/webhook/whatsapp', $payload2, [
            'X-Tenant-Id' => (string) $tenantId,
        ])->assertStatus(429);
    }

    public function test_new_conversation_asks_for_language_then_shows_the_department_menu(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'language-selection');
        $wa = \Mockery::mock(\App\Services\WhatsAppService::class);
        $wa->shouldReceive('sendInteractiveList')->once()->andReturn([]);
        $this->app->instance(\App\Services\WhatsAppService::class, $wa);
        $sender = \Mockery::mock(\App\Http\Controllers\WaSendController::class);
        $sender->shouldReceive('interactiveListAuto')->once()->andReturn(response()->json(['ok' => true]));
        $this->app->instance(\App\Http\Controllers\WaSendController::class, $sender);

        $this->postJson('/api/webhook/whatsapp', $this->buildInboundPayload('language-1', '971581900012', 'Hello'), ['X-Tenant-Id' => (string) $tenantId])->assertOk();
        $conversation = DB::table('conversations')->where('tenant_id', $tenantId)->first();
        $this->assertEquals(1, $conversation->awaiting_language);
        $payload = $this->buildInboundPayload('language-2', '971581900012', '');
        $payload['entry'][0]['changes'][0]['value']['messages'][0]['type'] = 'interactive';
        $payload['entry'][0]['changes'][0]['value']['messages'][0]['interactive'] = ['type' => 'list_reply', 'list_reply' => ['id' => 'language:ar', 'title' => 'العربية']];
        unset($payload['entry'][0]['changes'][0]['value']['messages'][0]['text']);
        $this->postJson('/api/webhook/whatsapp', $payload, ['X-Tenant-Id' => (string) $tenantId])->assertOk();
        $conversation = DB::table('conversations')->where('id', $conversation->id)->first();
        $this->assertSame('ar', $conversation->conversation_language);
        $this->assertEquals(0, $conversation->awaiting_language);
        $this->assertEquals(1, $conversation->awaiting_dept);
    }

    public function test_resolved_conversation_asks_for_language_again(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'resolved-language');
        $this->seedExistingConversation($tenantId, '971581900013');
        DB::table('conversations')->where('tenant_id', $tenantId)->update(['status' => 'resolve', 'conversation_language' => 'en']);
        $wa = \Mockery::mock(\App\Services\WhatsAppService::class);
        $wa->shouldReceive('sendInteractiveList')->once()->andReturn([]);
        $this->app->instance(\App\Services\WhatsAppService::class, $wa);
        $this->postJson('/api/webhook/whatsapp', $this->buildInboundPayload('resolved-language-1', '971581900013', 'Hello again'), ['X-Tenant-Id' => (string) $tenantId])->assertOk();
        $conversation = DB::table('conversations')->where('tenant_id', $tenantId)->first();
        $this->assertEquals(1, $conversation->awaiting_language);
        $this->assertNull($conversation->conversation_language);
    }

    public function test_arabic_conversation_routes_only_to_arabic_speaking_agent(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'arabic-routing');
        $this->seedExistingConversation($tenantId, '971581900014');
        $department = DB::table('departments')->where('tenant_id', $tenantId)->first();
        if (! $department) {
            $id = DB::table('departments')->insertGetId(['tenant_id' => $tenantId, 'name' => 'Test', 'slug' => 'test-arabic', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $id = $department->id;
        }
        $conversationId = DB::table('conversations')->where('tenant_id', $tenantId)->value('id');
        DB::table('conversations')->where('id', $conversationId)->update(['department_id' => $id, 'conversation_language' => 'ar']);
        $english = \App\Models\User::factory()->create(['tenant_id' => $tenantId, 'department_id' => $id, 'presence' => 'online', 'last_seen_at' => now(), 'mode' => 'both', 'capacity_limit' => 5, 'is_supervisor' => 0, 'speaks_arabic' => 0]);
        $arabic = \App\Models\User::factory()->create(['tenant_id' => $tenantId, 'department_id' => $id, 'presence' => 'online', 'last_seen_at' => now(), 'mode' => 'both', 'capacity_limit' => 5, 'is_supervisor' => 0, 'speaks_arabic' => 1]);
        $router = app(\App\Services\RouterService::class);
        $this->assertSame($arabic->id, $router->pickNextAgentForConversation((int) $id, (int) $conversationId)->id);
        $arabic->update(['presence' => 'offline']);
        $this->assertNull($router->pickNextAgentForConversation((int) $id, (int) $conversationId));
    }

    public function test_arabic_request_for_a_person_is_assigned_to_arabic_speaking_agent(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'arabic-handoff');
        $this->seedExistingConversation($tenantId, '971581900015');
        $deptId = DB::table('departments')->insertGetId(['tenant_id' => $tenantId, 'name' => 'Handoff', 'slug' => 'handoff-arabic', 'is_active' => 1, 'logisti_ai_agent_id' => 3, 'created_at' => now(), 'updated_at' => now()]);
        $conversationId = DB::table('conversations')->where('tenant_id', $tenantId)->value('id');
        DB::table('conversations')->where('id', $conversationId)->update(['department_id' => $deptId, 'conversation_language' => 'ar']);
        $agent = \App\Models\User::factory()->create(['tenant_id' => $tenantId, 'department_id' => $deptId, 'presence' => 'online', 'last_seen_at' => now(), 'mode' => 'both', 'capacity_limit' => 5, 'is_supervisor' => 0, 'speaks_arabic' => 1]);
        $wa = \Mockery::mock(\App\Services\WhatsAppService::class);
        $wa->shouldReceive('sendText')->once()->andReturn([]);
        $this->app->instance(\App\Services\WhatsAppService::class, $wa);
        $this->postJson('/api/webhook/whatsapp', $this->buildInboundPayload('arabic-handoff-1', '971581900015', 'أريد التحدث إلى موظف'), ['X-Tenant-Id' => (string) $tenantId])->assertOk();
        $conversation = DB::table('conversations')->where('id', $conversationId)->first();
        $this->assertEquals($agent->id, $conversation->assigned_to);
        $this->assertNotNull($conversation->logisti_ai_handoff_at);
    }

    public function test_human_request_while_selecting_department_remains_a_human_handoff(): void
    {
        $tenantId = $this->seedTenantWithWebhookFeature(true, 'human-menu');
        $this->seedExistingConversation($tenantId, '971581900016');
        DB::table('conversations')->where('tenant_id', $tenantId)->update(['awaiting_dept' => 1, 'conversation_language' => 'ar', 'last_menu_sent_at' => null]);
        $sender = \Mockery::mock(\App\Http\Controllers\WaSendController::class);
        $sender->shouldReceive('interactiveListAuto')->once()->andReturn(response()->json(['ok' => true]));
        $this->app->instance(\App\Http\Controllers\WaSendController::class, $sender);
        $this->postJson('/api/webhook/whatsapp', $this->buildInboundPayload('human-menu-1', '971581900016', 'أريد موظف'), ['X-Tenant-Id' => (string) $tenantId])->assertOk();
        $this->assertNotNull(DB::table('conversations')->where('tenant_id', $tenantId)->value('logisti_ai_handoff_at'));
    }

    private function seedTenantWithWebhookFeature(bool $enabled, string $slug): int
    {
        $tenantId = DB::table('saas_tenants')->insertGetId([
            'slug' => $slug . '-' . bin2hex(random_bytes(2)),
            'name' => ucfirst($slug),
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'is_default' => 0,
            'db_mode' => 'shared',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $planId = DB::table('saas_plans')->insertGetId([
            'code' => $slug . '-' . bin2hex(random_bytes(2)),
            'name' => ucfirst($slug) . ' Plan',
            'price_monthly' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_plan_features')->insert([
            'plan_id' => $planId,
            'feature_key' => 'INTEGRATION_WEBHOOKS',
            'enabled' => $enabled ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('saas_tenant_subscriptions')->insert([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $tenantId;
    }

    private function seedExistingConversation(int $tenantId, string $waId): void
    {
        $contactId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenantId,
            'wa_id' => $waId,
            'phone_e164' => '+' . $waId,
            'name' => 'Webhook Contact',
            'locale' => 'en',
            'blocked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('conversations')->insert([
            'tenant_id' => $tenantId,
            'contact_id' => $contactId,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'last_message_at' => now(),
            'last_customer_message_at' => now(),
            'last_agent_reply_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildInboundPayload(string $messageId, string $from, string $body): array
    {
        return [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    [
                                        'id' => $messageId,
                                        'from' => $from,
                                        'timestamp' => (string) now()->timestamp,
                                        'type' => 'text',
                                        'text' => [
                                            'body' => $body,
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
