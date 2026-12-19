<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantCrmDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = DB::table('saas_tenants')
            ->whereIn('slug', ['fast-logistics', 'myearth'])
            ->get(['id', 'slug', 'name']);

        foreach ($tenants as $tenant) {
            $this->seedTenant((int) $tenant->id, (string) $tenant->slug, (string) $tenant->name);
        }
    }

    private function seedTenant(int $tenantId, string $tenantSlug, string $tenantName): void
    {
        $now = now();
        $ownerUserId = (int) (DB::table('users')->where('tenant_id', $tenantId)->orderBy('id')->value('id') ?? 0);
        $stageIds = $this->ensureStages($tenantId, $now);
        $sourceId = $this->ensureSource($tenantId, $tenantName, $now);

        $contactIds = [];
        for ($i = 1; $i <= 20; $i++) {
            $firstName = $tenantSlug === 'fast-logistics' ? "Fast Client {$i}" : "Myearth Client {$i}";
            $lastName = $tenantSlug === 'fast-logistics' ? 'Logistics' : 'Trading';
            $waId = '9715' . str_pad((string) (($tenantId % 100) * 1000 + $i), 7, '0', STR_PAD_LEFT);
            $phone = '+' . $waId;
            $sourceRef = "demo-{$tenantSlug}-{$i}";
            $status = $i % 5 === 0 ? 'vip' : 'active';

            DB::table('contacts')->updateOrInsert(
                ['tenant_id' => $tenantId, 'source_id' => $sourceRef],
                [
                    'tenant_id' => $tenantId,
                    'wa_id' => $waId,
                    'phone_e164' => $phone,
                    'name' => $firstName,
                    'lastname' => $lastName,
                    'owner_user_id' => $ownerUserId ?: null,
                    'status' => $status,
                    'language' => 'en',
                    'locale' => 'en',
                    'blocked' => 0,
                    'created_at' => $now->copy()->subDays(20 - $i),
                    'updated_at' => $now,
                ]
            );

            $contactIds[] = (int) DB::table('contacts')
                ->where('tenant_id', $tenantId)
                ->where('source_id', $sourceRef)
                ->value('id');
        }

        $leadIds = [];
        for ($i = 1; $i <= 20; $i++) {
            $contactId = $contactIds[$i - 1] ?? null;
            $stageId = $stageIds[($i - 1) % count($stageIds)] ?? null;
            $leadTitle = $tenantSlug === 'fast-logistics'
                ? "Shipment Opportunity #{$i}"
                : "Wholesale Inquiry #{$i}";

            DB::table('crm_leads')->updateOrInsert(
                ['tenant_id' => $tenantId, 'contact_id' => $contactId, 'title' => $leadTitle],
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contactId,
                    'title' => $leadTitle,
                    'value_decimal' => 1000 + ($i * 150),
                    'currency' => 'AED',
                    'stage_id' => $stageId,
                    'owner_user_id' => $ownerUserId ?: null,
                    'source_id' => $sourceId ?: null,
                    'expected_close_date' => $now->copy()->addDays($i)->toDateString(),
                    'status' => ($i % 9 === 0) ? 'won' : (($i % 7 === 0) ? 'lost' : 'open'),
                    'created_at' => $now->copy()->subDays(20 - $i),
                    'updated_at' => $now,
                ]
            );

            $leadIds[] = (int) DB::table('crm_leads')
                ->where('tenant_id', $tenantId)
                ->where('contact_id', $contactId)
                ->where('title', $leadTitle)
                ->value('id');
        }

        for ($i = 1; $i <= 20; $i++) {
            $contactId = $contactIds[$i - 1] ?? null;
            $leadId = $leadIds[$i - 1] ?? null;
            $activityTitle = $tenantSlug === 'fast-logistics'
                ? "Follow up dispatch update #{$i}"
                : "Follow up customer quote #{$i}";

            DB::table('crm_activities')->updateOrInsert(
                ['tenant_id' => $tenantId, 'title' => "{$activityTitle} [demo]"],
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contactId,
                    'lead_id' => $leadId > 0 ? $leadId : null,
                    'type' => $i % 3 === 0 ? 'call' : 'follow_up',
                    'title' => "{$activityTitle} [demo]",
                    'due_at' => $now->copy()->addHours($i * 4),
                    'assigned_user_id' => $ownerUserId ?: null,
                    'status' => $i % 6 === 0 ? 'completed' : 'open',
                    'completed_at' => $i % 6 === 0 ? $now->copy()->subHours($i) : null,
                    'created_by' => $ownerUserId ?: null,
                    'created_at' => $now->copy()->subDays(10)->addHours($i),
                    'updated_at' => $now,
                ]
            );
        }

        $timelineTypes = [
            'contact_created',
            'lead_created',
            'activity_created',
            'whatsapp_message_received',
            'whatsapp_message_sent',
        ];

        for ($i = 1; $i <= 20; $i++) {
            $contactId = $contactIds[($i - 1) % count($contactIds)] ?? null;
            if (!$contactId) {
                continue;
            }

            DB::table('crm_timeline_events')->updateOrInsert(
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contactId,
                    'type' => $timelineTypes[($i - 1) % count($timelineTypes)],
                    'occurred_at' => $now->copy()->subHours($i * 3),
                ],
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contactId,
                    'type' => $timelineTypes[($i - 1) % count($timelineTypes)],
                    'payload_json' => json_encode([
                        'note' => "Demo timeline event {$i} for {$tenantName}",
                        'reference' => "{$tenantSlug}-evt-{$i}",
                    ], JSON_UNESCAPED_UNICODE),
                    'occurred_at' => $now->copy()->subHours($i * 3),
                    'created_by' => $ownerUserId ?: null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    private function ensureStages(int $tenantId, $now): array
    {
        $defaults = [
            ['name' => 'New', 'position' => 1, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Contacted', 'position' => 2, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Qualified', 'position' => 3, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Proposal', 'position' => 4, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Won', 'position' => 5, 'is_won' => 1, 'is_lost' => 0],
            ['name' => 'Lost', 'position' => 6, 'is_won' => 0, 'is_lost' => 1],
        ];

        foreach ($defaults as $stage) {
            DB::table('crm_lead_stages')->updateOrInsert(
                ['tenant_id' => $tenantId, 'name' => $stage['name']],
                [
                    'tenant_id' => $tenantId,
                    'position' => $stage['position'],
                    'is_won' => $stage['is_won'],
                    'is_lost' => $stage['is_lost'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        return DB::table('crm_lead_stages')
            ->where('tenant_id', $tenantId)
            ->orderBy('position')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function ensureSource(int $tenantId, string $tenantName, $now): int
    {
        DB::table('crm_lead_sources')->updateOrInsert(
            ['tenant_id' => $tenantId, 'name' => 'CRM Demo Import'],
            [
                'tenant_id' => $tenantId,
                'name' => 'CRM Demo Import',
                'type' => strtolower(str_replace(' ', '_', $tenantName)),
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) DB::table('crm_lead_sources')
            ->where('tenant_id', $tenantId)
            ->where('name', 'CRM Demo Import')
            ->value('id');
    }
}
