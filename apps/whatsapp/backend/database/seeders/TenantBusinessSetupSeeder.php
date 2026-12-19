<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantBusinessSetupSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $this->ensureOwnerUser($now);
        $planId = $this->ensurePlan($now);

        $tenants = [
            [
                'slug' => 'fast-logistics',
                'name' => 'Fastlogistics',
                'email_aliases' => ['fastlogistics'],
                'business_type' => 'Logistics',
                'departments' => [
                    ['name' => 'Dispatch', 'slug' => 'dispatch', 'description' => 'Pickup assignment and dispatch scheduling.'],
                    ['name' => 'Tracking', 'slug' => 'tracking', 'description' => 'Shipment tracking and delay updates.'],
                    ['name' => 'Customer Support', 'slug' => 'customer-support', 'description' => 'General support and escalations.'],
                ],
                'quick_replies' => [
                    ['title' => 'Booking Confirmed', 'content' => 'Your shipment booking is confirmed. Our dispatch team will contact you shortly.'],
                    ['title' => 'Shipment In Transit', 'content' => 'Your shipment is in transit. We will update you on each milestone.'],
                    ['title' => 'Delivery ETA', 'content' => 'Your expected delivery time is {{ETA}}. Reply here if you need a call.'],
                ],
                'tags' => [
                    ['name' => 'urgent-shipment', 'color' => '#ef4444'],
                    ['name' => 'tracking-issue', 'color' => '#f59e0b'],
                    ['name' => 'delivery-completed', 'color' => '#22c55e'],
                ],
            ],
            [
                'slug' => 'myearth',
                'name' => 'Myearth',
                'business_type' => 'Manufacture and trader',
                'departments' => [
                    ['name' => 'Sales', 'slug' => 'sales', 'description' => 'Wholesale and distributor sales inquiries.'],
                    ['name' => 'Production', 'slug' => 'production', 'description' => 'Manufacturing, stock and quality updates.'],
                    ['name' => 'Import Export', 'slug' => 'import-export', 'description' => 'Export documentation and shipment support.'],
                ],
                'quick_replies' => [
                    ['title' => 'Quotation Ready', 'content' => 'Your quotation is ready. Please confirm quantity and delivery window.'],
                    ['title' => 'Production Update', 'content' => 'Your order is in production. We will share dispatch date soon.'],
                    ['title' => 'Export Docs Shared', 'content' => 'Export documents are shared. Please verify and confirm.'],
                ],
                'tags' => [
                    ['name' => 'bulk-order', 'color' => '#3b82f6'],
                    ['name' => 'production-delay', 'color' => '#f97316'],
                    ['name' => 'export-priority', 'color' => '#8b5cf6'],
                ],
            ],
            [
                'slug' => 'digitrack',
                'name' => 'Digitrack',
                'business_type' => 'Fleet Tracking system',
                'departments' => [
                    ['name' => 'Fleet Operations', 'slug' => 'fleet-operations', 'description' => 'Vehicle assignment and live fleet operations.'],
                    ['name' => 'IoT Support', 'slug' => 'iot-support', 'description' => 'Tracker device, sensor and connectivity support.'],
                    ['name' => 'Implementation', 'slug' => 'implementation', 'description' => 'Onboarding, training and customer success.'],
                ],
                'quick_replies' => [
                    ['title' => 'Tracker Activated', 'content' => 'Your tracker is activated successfully. Live data will appear shortly.'],
                    ['title' => 'Route Deviation Alert', 'content' => 'We detected route deviation. Our operations team is checking now.'],
                    ['title' => 'Installation Scheduled', 'content' => 'Installation is scheduled. Our engineer will reach at {{TIME}}.'],
                ],
                'tags' => [
                    ['name' => 'device-offline', 'color' => '#dc2626'],
                    ['name' => 'route-alert', 'color' => '#f59e0b'],
                    ['name' => 'onboarding', 'color' => '#10b981'],
                ],
            ],
        ];

        foreach ($tenants as $tenantData) {
            $tenantId = $this->upsertTenant($tenantData, $now);
            if ($tenantId < 1) {
                continue;
            }

            $this->ensureSubscription($tenantId, $planId, $now);
            $deptIds = $this->upsertDepartments($tenantId, $tenantData['departments'], $now);
            $this->upsertTenantUsers($tenantId, $tenantData, $deptIds, $now);
            $this->upsertQuickReplies($tenantId, $tenantData['quick_replies'], $deptIds, $now);
            $this->upsertTags($tenantId, $tenantData['tags'], $now);
            $this->upsertRoutingRules($tenantId, $tenantData['departments'], $now);
        }
    }

    private function ensureOwnerUser($now): void
    {
        $existing = DB::table('owner_users')->where('email', 'owner@realcrm.local')->first();
        $payload = [
            'name' => 'Real CRM Owner',
            'is_active' => 1,
            'is_super_admin' => 1,
            'permissions_json' => null,
            'updated_at' => $now,
        ];

        if (!$existing) {
            $payload['password'] = Hash::make('password');
            $payload['created_at'] = $now;
            DB::table('owner_users')->insert(array_merge(['email' => 'owner@realcrm.local'], $payload));
            return;
        }

        DB::table('owner_users')->where('email', 'owner@realcrm.local')->update($payload);
    }

    private function ensurePlan($now): int
    {
        $planId = (int) (DB::table('saas_plans')->where('code', 'legacy')->value('id') ?? 0);
        if ($planId > 0) {
            return $planId;
        }

        $existing = (int) (DB::table('saas_plans')->orderBy('id')->value('id') ?? 0);
        if ($existing > 0) {
            return $existing;
        }

        return (int) DB::table('saas_plans')->insertGetId([
            'code' => 'legacy',
            'name' => 'Legacy Plan',
            'price_monthly' => 0,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function upsertTenant(array $tenantData, $now): int
    {
        $payload = [
            'name' => $tenantData['name'],
            'status' => 'active',
            'timezone' => 'Asia/Dubai',
            'locale' => 'en',
            'db_mode' => 'shared',
            'updated_at' => $now,
            'created_at' => $now,
        ];

        if (Schema::hasColumn('saas_tenants', 'business_type')) {
            $payload['business_type'] = $tenantData['business_type'];
        }

        DB::table('saas_tenants')->updateOrInsert(
            ['slug' => $tenantData['slug']],
            $payload
        );

        return (int) DB::table('saas_tenants')->where('slug', $tenantData['slug'])->value('id');
    }

    private function ensureSubscription(int $tenantId, int $planId, $now): void
    {
        if ($tenantId < 1 || $planId < 1) {
            return;
        }

        DB::table('saas_tenant_subscriptions')->updateOrInsert(
            ['tenant_id' => $tenantId, 'plan_id' => $planId],
            [
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
    }

    private function upsertDepartments(int $tenantId, array $items, $now): array
    {
        $ids = [];
        foreach ($items as $item) {
            $payload = [
                'tenant_id' => $tenantId,
                'name' => $item['name'],
                'description' => $item['description'],
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ];
            if (Schema::hasColumn('departments', 'timezone')) {
                $payload['timezone'] = 'Asia/Dubai';
            }

            DB::table('departments')->updateOrInsert(
                ['tenant_id' => $tenantId, 'slug' => $item['slug']],
                $payload
            );
            $ids[$item['slug']] = (int) DB::table('departments')
                ->where('tenant_id', $tenantId)
                ->where('slug', $item['slug'])
                ->value('id');
        }

        return $ids;
    }

    private function upsertTenantUsers(int $tenantId, array $tenantData, array $deptIds, $now): void
    {
        $tenantSlug = (string) $tenantData['slug'];
        $emailAliases = (array) ($tenantData['email_aliases'] ?? []);
        $tenantLabel = (string) $tenantData['name'];

        $firstDeptSlug = (string) ($tenantData['departments'][0]['slug'] ?? '');
        $firstDeptId = $deptIds[$firstDeptSlug] ?? null;

        $adminDomains = array_unique(array_merge([$tenantSlug], $emailAliases));
        foreach ($adminDomains as $domain) {
            $email = "admin@{$domain}.crm.local";
            $this->upsertUserByEmail(
                tenantId: $tenantId,
                email: $email,
                payload: [
                    'name' => "{$tenantLabel} Admin",
                    'department_id' => $firstDeptId,
                    'presence' => 'online',
                    'mode' => 'both',
                    'capacity_limit' => 15,
                    'is_supervisor' => true,
                    'is_admin' => true,
                    'is_super_admin' => false,
                ],
                now: $now
            );
        }

        foreach ($tenantData['departments'] as $department) {
            $deptSlug = (string) $department['slug'];
            $deptId = $deptIds[$deptSlug] ?? null;
            if (!$deptId) {
                continue;
            }

            for ($i = 1; $i <= 3; $i++) {
                $email = "agent{$i}.{$deptSlug}@{$tenantSlug}.crm.local";
                $name = ucwords(str_replace('-', ' ', $deptSlug)) . " Agent {$i}";

                $this->upsertUserByEmail(
                    tenantId: $tenantId,
                    email: $email,
                    payload: [
                        'name' => $name,
                        'department_id' => $deptId,
                        'presence' => 'online',
                        'mode' => 'both',
                        'capacity_limit' => 8,
                        'is_supervisor' => false,
                        'is_admin' => false,
                        'is_super_admin' => false,
                    ],
                    now: $now
                );
            }
        }
    }

    private function upsertUserByEmail(int $tenantId, string $email, array $payload, $now): void
    {
        $existing = DB::table('users')
            ->where('tenant_id', $tenantId)
            ->where('email', $email)
            ->first();

        $base = array_merge([
            'tenant_id' => $tenantId,
            'email' => $email,
            'updated_at' => $now,
        ], $payload);

        if (!$existing) {
            $base['password'] = Hash::make('password');
            $base['created_at'] = $now;
            DB::table('users')->insert($base);
            return;
        }

        DB::table('users')
            ->where('tenant_id', $tenantId)
            ->where('email', $email)
            ->update($base);
    }

    private function upsertQuickReplies(int $tenantId, array $items, array $deptIds, $now): void
    {
        $departmentIds = array_values(array_filter($deptIds));
        $fallbackDepartmentId = $departmentIds[0] ?? null;
        $createdBy = (int) (DB::table('users')->where('tenant_id', $tenantId)->where('is_admin', 1)->value('id') ?? 0);

        foreach ($items as $index => $item) {
            $departmentId = $departmentIds[$index % max(count($departmentIds), 1)] ?? $fallbackDepartmentId;

            DB::table('quick_replies')->updateOrInsert(
                ['tenant_id' => $tenantId, 'title' => $item['title']],
                [
                    'tenant_id' => $tenantId,
                    'title' => $item['title'],
                    'content' => $item['content'],
                    'department_id' => $departmentId,
                    'created_by' => $createdBy ?: null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    private function upsertTags(int $tenantId, array $items, $now): void
    {
        foreach ($items as $index => $item) {
            $name = trim((string) $item['name']);
            if ($name === '') {
                continue;
            }
            $slug = Str::slug($name) ?: Str::lower(str_replace(' ', '-', $name));
            $color = (string) ($item['color'] ?? '#3b82f6');

            DB::table('crm_tags')->updateOrInsert(
                ['tenant_id' => $tenantId, 'slug' => $slug],
                [
                    'tenant_id' => $tenantId,
                    'name' => $name,
                    'slug' => $slug,
                    'color' => $color,
                    'enabled' => 1,
                    'sort_order' => $index,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    private function upsertRoutingRules(int $tenantId, array $departments, $now): void
    {
        foreach ($departments as $department) {
            $departmentId = (int) DB::table('departments')
                ->where('tenant_id', $tenantId)
                ->where('slug', $department['slug'])
                ->value('id');

            if ($departmentId < 1) {
                continue;
            }

            $routeKey = 'ROUTE_' . strtoupper(str_replace('-', '_', $department['slug']));
            DB::table('routing_rules')->updateOrInsert(
                ['tenant_id' => $tenantId, 'route_key' => $routeKey],
                [
                    'tenant_id' => $tenantId,
                    'department_id' => $departmentId,
                    'description' => "{$department['name']} routing",
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
