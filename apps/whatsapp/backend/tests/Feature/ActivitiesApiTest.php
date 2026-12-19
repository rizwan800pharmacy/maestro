<?php

namespace Tests\Feature;

use App\Jobs\SendActivityReminderJob;
use App\Models\Contact;
use App\Models\CrmActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivitiesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_activity_dispatches_reminder_job(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', true, 'tenant-activities-a');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971501111111',
            'phone_e164' => '+971501111111',
            'name' => 'Activity Contact',
            'locale' => 'en',
        ]);

        $activity = CrmActivity::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'follow_up',
            'title' => 'Call customer',
            'due_at' => now()->subMinutes(10),
            'assigned_user_id' => $user->id,
            'status' => 'open',
            'created_by' => $user->id,
        ]);

        Queue::fake();
        $this->artisan('crm:dispatch-activity-reminders')->assertExitCode(0);

        Queue::assertPushed(SendActivityReminderJob::class, function ($job) use ($activity) {
            return (int) $job->activityId === (int) $activity->id;
        });
    }

    public function test_activities_are_tenant_isolated(): void
    {
        [$tenantA, $userA] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', true, 'tenant-activities-b');
        [$tenantB] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', true, 'tenant-activities-c');
        Sanctum::actingAs($userA);

        $contactA = Contact::query()->create([
            'tenant_id' => $tenantA,
            'wa_id' => '971502111111',
            'phone_e164' => '+971502111111',
            'name' => 'Tenant A Contact',
            'locale' => 'en',
        ]);

        $contactB = Contact::query()->create([
            'tenant_id' => $tenantB,
            'wa_id' => '971502222222',
            'phone_e164' => '+971502222222',
            'name' => 'Tenant B Contact',
            'locale' => 'en',
        ]);

        CrmActivity::query()->create([
            'tenant_id' => $tenantA,
            'contact_id' => $contactA->id,
            'type' => 'task',
            'title' => 'Tenant A task',
            'due_at' => now()->addHour(),
            'assigned_user_id' => $userA->id,
            'status' => 'open',
            'created_by' => $userA->id,
        ]);

        DB::table('crm_activities')->insert([
            'tenant_id' => $tenantB,
            'contact_id' => $contactB->id,
            'type' => 'task',
            'title' => 'Tenant B task',
            'due_at' => now()->addHour(),
            'assigned_user_id' => null,
            'status' => 'open',
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson('/api/activities')->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Tenant A task', $response->json('data.0.title'));
    }

    public function test_feature_gate_blocks_activities_when_disabled(): void
    {
        [, $user] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', false, 'tenant-activities-d');
        Sanctum::actingAs($user);

        $this->getJson('/api/activities')
            ->assertStatus(403)
            ->assertJsonPath('feature_key', 'CRM_ACTIVITIES');
    }

    public function test_assigned_user_can_complete_activity(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', true, 'tenant-activities-e');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971503111111',
            'phone_e164' => '+971503111111',
            'name' => 'Completion Contact',
            'locale' => 'en',
        ]);

        $activity = CrmActivity::query()->create([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'type' => 'task',
            'title' => 'Complete me',
            'due_at' => now()->addMinutes(20),
            'assigned_user_id' => $user->id,
            'status' => 'open',
            'created_by' => $user->id,
        ]);

        $this->postJson("/api/activities/{$activity->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('crm_activities', [
            'id' => $activity->id,
            'status' => 'completed',
        ]);
    }

    public function test_crm_activity_alias_routes_create_and_complete_activity(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', true, 'tenant-activities-f');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971503222222',
            'phone_e164' => '+971503222222',
            'name' => 'Alias Contact',
            'locale' => 'en',
        ]);

        $createResponse = $this->postJson('/api/crm/activities', [
            'contact_id' => $contact->id,
            'type' => 'task',
            'title' => 'Alias created task',
            'due_at' => now()->addHour()->toISOString(),
            'assigned_user_id' => $user->id,
        ])->assertCreated();

        $activityId = (int) $createResponse->json('data.id');

        $this->patchJson("/api/crm/activities/{$activityId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('crm_activities', [
            'id' => $activityId,
            'tenant_id' => $tenantId,
            'status' => 'completed',
        ]);
    }

    public function test_activity_can_store_optional_conversation_and_order_links(): void
    {
        [$tenantId, $user] = $this->seedTenantUserWithFeature('CRM_ACTIVITIES', true, 'tenant-activities-g');
        Sanctum::actingAs($user);

        $contact = Contact::query()->create([
            'tenant_id' => $tenantId,
            'wa_id' => '971503333333',
            'phone_e164' => '+971503333333',
            'name' => 'Linked Activity Contact',
            'locale' => 'en',
        ]);

        $conversationId = DB::table('conversations')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'status' => 'open',
            'priority' => 'normal',
            'unread_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderId = DB::table('crm_orders')->insertGetId([
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'source_system' => 'manual',
            'external_order_id' => 'ORD-ACT-1',
            'order_no' => 'SO-ACT-1',
            'status' => 'new',
            'currency' => 'AED',
            'total_amount' => 10,
            'placed_at' => now(),
            'payload_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/crm/activities', [
            'contact_id' => $contact->id,
            'conversation_id' => $conversationId,
            'order_id' => $orderId,
            'type' => 'task',
            'title' => 'Order follow-up',
            'due_at' => now()->addHours(2)->toISOString(),
            'assigned_user_id' => $user->id,
        ])->assertCreated();

        $this->assertDatabaseHas('crm_activities', [
            'tenant_id' => $tenantId,
            'contact_id' => $contact->id,
            'conversation_id' => $conversationId,
            'order_id' => $orderId,
            'title' => 'Order follow-up',
        ]);
    }

    private function seedTenantUserWithFeature(string $featureKey, bool $enabled, string $slug): array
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
            'feature_key' => $featureKey,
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

        $user = User::factory()->create([
            'tenant_id' => $tenantId,
            'is_admin' => 0,
        ]);

        return [$tenantId, $user];
    }
}
