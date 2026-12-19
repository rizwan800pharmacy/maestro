<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AfaBusinessPlatformSeeder extends Seeder
{
    public function run(): void
    {
        $requiredTables = [
            'saas_tenants',
            'users',
            'contacts',
            'crm_leads',
            'crm_lead_sources',
            'crm_lead_stages',
            'academy_courses',
            'academy_packages',
            'academy_plans',
            'class_sessions',
            'class_session_roster_entries',
            'academy_sales',
            'academy_payments',
            'academy_bookings',
            'crm_lead_attributions',
        ];

        foreach ($requiredTables as $table) {
            if (!Schema::hasTable($table)) {
                return;
            }
        }

        $this->ensureAfaCompanies();

        $tenants = DB::table('saas_tenants')
            ->whereIn('slug', ['aqua-fishing-academy', 'afa-events'])
            ->orderByRaw("FIELD(slug, 'aqua-fishing-academy', 'afa-events')")
            ->limit(2)
            ->get(['id', 'slug', 'name']);

        foreach ($tenants as $index => $tenant) {
            $this->seedTenant(
                tenantId: (int) $tenant->id,
                tenantSlug: (string) $tenant->slug,
                tenantName: (string) $tenant->name,
                companyIndex: $index
            );
        }

        $this->brandCurrentAdminTenantCatalog();
    }

    private function ensureAfaCompanies(): void
    {
        $now = now();
        $sharedWhatsAppPhoneNumberId = 'shared-afa-whatsapp-number';
        $companies = [
            [
                'slug' => 'aqua-fishing-academy',
                'name' => 'Aqua Fishing Academy',
                'keywords' => "fishing\nacademy\nkids fishing\npractice trips\npalm jumeirah",
                'priority' => 20,
                'is_default' => 0,
            ],
            [
                'slug' => 'afa-events',
                'name' => 'AFA Events',
                'keywords' => "events\nbirthday\ncorporate\nprivate coaching\nsea trips",
                'priority' => 10,
                'is_default' => 0,
            ],
        ];

        foreach ($companies as $company) {
            $payload = [
                'name' => $company['name'],
                'status' => 'active',
                'timezone' => 'Asia/Dubai',
                'locale' => 'en',
                'updated_at' => $now,
            ];

            foreach ([
                'wa_phone_number_id' => $sharedWhatsAppPhoneNumberId,
                'inbound_keywords_text' => $company['keywords'],
                'inbound_route_priority' => $company['priority'],
                'is_inbound_default' => 0,
                'is_default' => $company['is_default'],
            ] as $column => $value) {
                if (Schema::hasColumn('saas_tenants', $column)) {
                    $payload[$column] = $value;
                }
            }

            DB::table('saas_tenants')->updateOrInsert(
                ['slug' => $company['slug']],
                array_merge($payload, ['created_at' => $now])
            );
        }
    }

    private function brandCurrentAdminTenantCatalog(): void
    {
        $tenantId = (int) DB::table('saas_tenants')->where('slug', 'fast-logistics')->value('id');
        if ($tenantId <= 0) {
            return;
        }

        $now = now();
        DB::table('saas_tenants')->where('id', $tenantId)->update([
            'name' => 'Aqua Fish Admin Panel',
            'updated_at' => $now,
        ]);

        $courseNames = [
            'JFB-FASTLOGISTICS' => 'Aqua Fish - Junior Fishing Basics',
            'WPT-FASTLOGISTICS' => 'Aqua Fish - Weekly Practice Trips',
            'FFE-FASTLOGISTICS' => 'Aqua Fish - Family Fishing Experience',
            'WPT-PROFILE-4' => 'Aqua Fish - Weekly Practice Profile',
        ];

        foreach ($courseNames as $code => $name) {
            DB::table('academy_courses')
                ->where('tenant_id', $tenantId)
                ->where('code', $code)
                ->update([
                    'name' => $name,
                    'description' => $name . ' for admin panel testing.',
                    'updated_at' => $now,
                ]);
        }

        $packageNames = [
            'KSP' => 'Aqua Fish - Kids Starter Pack',
            'WPTP' => 'Aqua Fish - Weekly Practice Trip',
            'FDP' => 'Aqua Fish - Family Day Package',
            'WPTP-PROFILE-4' => 'Aqua Fish - Weekly Practice Profile Package',
        ];

        foreach ($packageNames as $code => $name) {
            DB::table('academy_packages')
                ->where('tenant_id', $tenantId)
                ->where('code', $code)
                ->update([
                    'name' => $name,
                    'description' => $name . ' for admin panel testing.',
                    'updated_at' => $now,
                ]);
        }

        $planNames = [
            '4START' => 'Aqua Fish - 4 Session Starter Plan',
            '1TRIP' => 'Aqua Fish - Single Practice Trip',
            'FAMILY1' => 'Aqua Fish - Family One Day Plan',
            '2TRIP-PROFILE-4' => 'Aqua Fish - Two Practice Trips Profile',
        ];

        foreach ($planNames as $code => $name) {
            DB::table('academy_plans')
                ->where('tenant_id', $tenantId)
                ->where('code', $code)
                ->update([
                    'name' => $name,
                    'description' => $name . ' for admin panel testing.',
                    'updated_at' => $now,
                ]);
        }
    }

    private function seedTenant(int $tenantId, string $tenantSlug, string $tenantName, int $companyIndex): void
    {
        $now = now();
        $adminUserId = (int) (DB::table('users')
            ->where('tenant_id', $tenantId)
            ->where('is_admin', 1)
            ->orderBy('id')
            ->value('id') ?? 0);

        $courses = $this->seedCourses($tenantId, $tenantName, $companyIndex, $now);
        $packages = $this->seedPackages($tenantId, $courses, $companyIndex, $now);
        $plans = $this->seedPlans($tenantId, $packages, $companyIndex, $now);
        $sourceIds = $this->seedSources($tenantId, $now);
        $stageIds = $this->ensureStages($tenantId, $now);
        $contactsAndLeads = $this->seedContactsLeadsAndAttribution($tenantId, $tenantSlug, $sourceIds, $stageIds, $adminUserId, $now);
        $sessions = $this->seedSessions($tenantId, $adminUserId, $courses, $companyIndex, $now);
        $sales = $this->seedSales($tenantId, $contactsAndLeads, $courses, $packages, $adminUserId, $now);
        $this->seedBookings($tenantId, $contactsAndLeads, $sales, $packages, $plans, $sessions, $adminUserId, $now);
        $this->seedPayments($tenantId, $contactsAndLeads, $sales, $sessions, $adminUserId, $now);

        if ($companyIndex === 0) {
            $this->seedRequestedDemoAccount($tenantId, $sourceIds, $stageIds, $courses, $packages, $plans, $sessions, $adminUserId, $now);
        }
    }

    private function seedCourses(int $tenantId, string $tenantName, int $companyIndex, $now): array
    {
        $items = $companyIndex === 0
            ? [
                ['name' => 'Junior Fishing Basics', 'code' => 'JFB', 'category' => 'Kids', 'level' => 'Beginner', 'duration' => 120, 'capacity' => 12, 'location' => 'Palm Jumeirah', 'emirate' => 'Dubai'],
                ['name' => 'Weekly Practice Trips', 'code' => 'WPT', 'category' => 'Practice', 'level' => 'All Levels', 'duration' => 240, 'capacity' => 18, 'location' => 'Palm Jumeirah', 'emirate' => 'Dubai'],
                ['name' => 'Family Fishing Experience', 'code' => 'FFE', 'category' => 'Family', 'level' => 'Beginner', 'duration' => 180, 'capacity' => 10, 'location' => 'Mina Rashid', 'emirate' => 'Dubai'],
            ]
            : [
                ['name' => 'Advanced Angler Program', 'code' => 'AAP', 'category' => 'Advanced', 'level' => 'Advanced', 'duration' => 180, 'capacity' => 10, 'location' => 'Al Bandar Marina', 'emirate' => 'Abu Dhabi'],
                ['name' => 'Weekend Sea Trips', 'code' => 'WST', 'category' => 'Trips', 'level' => 'Intermediate', 'duration' => 300, 'capacity' => 14, 'location' => 'Al Hamra Marina', 'emirate' => 'Ras Al Khaimah'],
                ['name' => 'Private Coaching', 'code' => 'PCO', 'category' => 'Private', 'level' => 'All Levels', 'duration' => 120, 'capacity' => 4, 'location' => 'Al Khan', 'emirate' => 'Sharjah'],
            ];

        $ids = [];
        foreach ($items as $item) {
            $code = $item['code'] . '-' . strtoupper(Str::slug($tenantName, ''));
            DB::table('academy_courses')->updateOrInsert(
                ['tenant_id' => $tenantId, 'code' => $code],
                [
                    'tenant_id' => $tenantId,
                    'name' => $item['name'],
                    'code' => $code,
                    'category' => $item['category'],
                    'level' => $item['level'],
                    'description' => $item['name'] . ' seeded for platform testing.',
                    'duration_minutes' => $item['duration'],
                    'capacity' => $item['capacity'],
                    'default_location' => $item['location'],
                    'default_emirate' => $item['emirate'],
                    'active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $ids[$item['code']] = (int) DB::table('academy_courses')
                ->where('tenant_id', $tenantId)
                ->where('code', $code)
                ->value('id');
        }

        return $ids;
    }

    private function seedPackages(int $tenantId, array $courses, int $companyIndex, $now): array
    {
        $items = $companyIndex === 0
            ? [
                ['course' => 'JFB', 'name' => 'Kids Starter Pack', 'code' => 'KSP', 'price' => 850, 'duration' => 120, 'capacity' => 12, 'location' => 'Palm Jumeirah', 'emirate' => 'Dubai'],
                ['course' => 'WPT', 'name' => 'Weekly Practice Trip', 'code' => 'WPTP', 'price' => 350, 'duration' => 240, 'capacity' => 18, 'location' => 'Palm Jumeirah', 'emirate' => 'Dubai'],
                ['course' => 'FFE', 'name' => 'Family Day Package', 'code' => 'FDP', 'price' => 1200, 'duration' => 180, 'capacity' => 10, 'location' => 'Mina Rashid', 'emirate' => 'Dubai'],
            ]
            : [
                ['course' => 'AAP', 'name' => 'Advanced Monthly Pack', 'code' => 'AMP', 'price' => 1600, 'duration' => 180, 'capacity' => 10, 'location' => 'Al Bandar Marina', 'emirate' => 'Abu Dhabi'],
                ['course' => 'WST', 'name' => 'Weekend Sea Trip', 'code' => 'WSP', 'price' => 650, 'duration' => 300, 'capacity' => 14, 'location' => 'Al Hamra Marina', 'emirate' => 'Ras Al Khaimah'],
                ['course' => 'PCO', 'name' => 'Private Coaching Pack', 'code' => 'PCP', 'price' => 950, 'duration' => 120, 'capacity' => 4, 'location' => 'Al Khan', 'emirate' => 'Sharjah'],
            ];

        $ids = [];
        foreach ($items as $item) {
            DB::table('academy_packages')->updateOrInsert(
                ['tenant_id' => $tenantId, 'code' => $item['code']],
                [
                    'tenant_id' => $tenantId,
                    'course_id' => $courses[$item['course']] ?? null,
                    'name' => $item['name'],
                    'code' => $item['code'],
                    'description' => $item['name'] . ' seeded for sales and booking tests.',
                    'category' => 'AFA Demo',
                    'price' => $item['price'],
                    'currency' => 'AED',
                    'duration_minutes' => $item['duration'],
                    'capacity' => $item['capacity'],
                    'location' => $item['location'],
                    'emirate' => $item['emirate'],
                    'venue_type' => 'Marina',
                    'meeting_point' => $item['location'] . ' reception',
                    'terms_and_conditions' => 'Demo terms for schedule, payment, and cancellation testing.',
                    'whatsapp_cta_text' => 'I want to book ' . $item['name'],
                    'image_path' => null,
                    'active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $ids[$item['code']] = (int) DB::table('academy_packages')
                ->where('tenant_id', $tenantId)
                ->where('code', $item['code'])
                ->value('id');
        }

        return $ids;
    }

    private function seedPlans(int $tenantId, array $packages, int $companyIndex, $now): array
    {
        $items = $companyIndex === 0
            ? [
                ['package' => 'KSP', 'name' => '4 Session Starter Plan', 'code' => '4START', 'sessions' => 4, 'validity' => 45, 'price' => 850],
                ['package' => 'WPTP', 'name' => 'Single Practice Trip', 'code' => '1TRIP', 'sessions' => 1, 'validity' => 14, 'price' => 350],
                ['package' => 'FDP', 'name' => 'Family One Day Plan', 'code' => 'FAMILY1', 'sessions' => 1, 'validity' => 30, 'price' => 1200],
            ]
            : [
                ['package' => 'AMP', 'name' => 'Advanced 6 Session Plan', 'code' => 'ADV6', 'sessions' => 6, 'validity' => 60, 'price' => 1600],
                ['package' => 'WSP', 'name' => 'Weekend Trip Plan', 'code' => 'WEEKEND1', 'sessions' => 1, 'validity' => 21, 'price' => 650],
                ['package' => 'PCP', 'name' => 'Private Coaching 3 Pack', 'code' => 'PRIVATE3', 'sessions' => 3, 'validity' => 45, 'price' => 950],
            ];

        $ids = [];
        foreach ($items as $item) {
            DB::table('academy_plans')->updateOrInsert(
                ['tenant_id' => $tenantId, 'code' => $item['code']],
                [
                    'tenant_id' => $tenantId,
                    'package_id' => $packages[$item['package']] ?? null,
                    'name' => $item['name'],
                    'code' => $item['code'],
                    'description' => $item['name'] . ' seeded for payment and booking tests.',
                    'sessions_count' => $item['sessions'],
                    'validity_days' => $item['validity'],
                    'price' => $item['price'],
                    'currency' => 'AED',
                    'billing_cycle' => 'one_time',
                    'active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $ids[$item['code']] = (int) DB::table('academy_plans')
                ->where('tenant_id', $tenantId)
                ->where('code', $item['code'])
                ->value('id');
        }

        return $ids;
    }

    private function seedSources(int $tenantId, $now): array
    {
        $sources = [
            'website' => ['Website Form', 'website'],
            'facebook' => ['Facebook Lead Ads', 'facebook'],
            'google' => ['Google Ads', 'google'],
            'whatsapp' => ['WhatsApp Direct', 'whatsapp'],
        ];

        $ids = [];
        foreach ($sources as $key => [$name, $type]) {
            DB::table('crm_lead_sources')->updateOrInsert(
                ['tenant_id' => $tenantId, 'name' => $name],
                [
                    'tenant_id' => $tenantId,
                    'name' => $name,
                    'type' => $type,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $ids[$key] = (int) DB::table('crm_lead_sources')
                ->where('tenant_id', $tenantId)
                ->where('name', $name)
                ->value('id');
        }

        return $ids;
    }

    private function ensureStages(int $tenantId, $now): array
    {
        $existing = DB::table('crm_lead_stages')
            ->where('tenant_id', $tenantId)
            ->orderBy('position')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (count($existing) > 0) {
            return $existing;
        }

        $defaults = [
            ['name' => 'New', 'position' => 1, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Qualified', 'position' => 2, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Quoted', 'position' => 3, 'is_won' => 0, 'is_lost' => 0],
            ['name' => 'Booked', 'position' => 4, 'is_won' => 0, 'is_lost' => 0],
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

    private function seedContactsLeadsAndAttribution(int $tenantId, string $tenantSlug, array $sourceIds, array $stageIds, int $adminUserId, $now): array
    {
        $rows = [
            ['name' => 'Redouan Taghi', 'phone' => '+971501812795', 'source' => 'website', 'utm' => 'website', 'status' => 'open'],
            ['name' => 'Mohammed AlThani', 'phone' => '+971505502555', 'source' => 'facebook', 'utm' => 'facebook', 'status' => 'open'],
            ['name' => 'Rashid Almalik', 'phone' => '+971555060600', 'source' => 'google', 'utm' => 'google', 'status' => 'won'],
            ['name' => 'Timur Akhmetshin', 'phone' => '+971528543859', 'source' => 'whatsapp', 'utm' => 'whatsapp', 'status' => 'open'],
        ];

        $items = [];
        foreach ($rows as $index => $row) {
            $sourceRef = "afa-{$tenantSlug}-student-" . ($index + 1);
            $phone = $this->tenantPhone($row['phone'], $tenantId, $index);
            DB::table('contacts')->updateOrInsert(
                ['tenant_id' => $tenantId, 'source_id' => $sourceRef],
                [
                    'tenant_id' => $tenantId,
                    'owner_user_id' => $adminUserId ?: null,
                    'source_id' => $sourceRef,
                    'status' => 'lead',
                    'language' => 'en',
                    'wa_id' => ltrim($phone, '+'),
                    'phone_e164' => $phone,
                    'name' => $row['name'],
                    'lastname' => null,
                    'locale' => 'en',
                    'labels' => json_encode(['afa-demo']),
                    'blocked' => 0,
                    'created_at' => $now->copy()->subDays(8 - $index),
                    'updated_at' => $now,
                ]
            );

            $contactId = (int) DB::table('contacts')
                ->where('tenant_id', $tenantId)
                ->where('source_id', $sourceRef)
                ->value('id');

            $leadTitle = 'AFA inquiry - ' . $row['name'];
            DB::table('crm_leads')->updateOrInsert(
                ['tenant_id' => $tenantId, 'contact_id' => $contactId, 'title' => $leadTitle],
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contactId,
                    'title' => $leadTitle,
                    'value_decimal' => 350 + ($index * 250),
                    'currency' => 'AED',
                    'stage_id' => $stageIds[min($index, count($stageIds) - 1)] ?? null,
                    'owner_user_id' => $adminUserId ?: null,
                    'source_id' => $sourceIds[$row['source']] ?? null,
                    'expected_close_date' => $now->copy()->addDays(7 + $index)->toDateString(),
                    'status' => $row['status'],
                    'created_at' => $now->copy()->subDays(7 - $index),
                    'updated_at' => $now,
                ]
            );

            $leadId = (int) DB::table('crm_leads')
                ->where('tenant_id', $tenantId)
                ->where('contact_id', $contactId)
                ->where('title', $leadTitle)
                ->value('id');

            DB::table('crm_lead_attributions')->updateOrInsert(
                ['tenant_id' => $tenantId, 'tracking_token' => "afa-demo-{$tenantSlug}-{$index}"],
                [
                    'tenant_id' => $tenantId,
                    'lead_id' => $leadId,
                    'contact_id' => $contactId,
                    'tracking_token' => "afa-demo-{$tenantSlug}-{$index}",
                    'source_channel' => $row['source'],
                    'source_platform' => $row['source'] === 'google' ? 'google_ads' : ($row['source'] === 'facebook' ? 'meta_ads' : $row['source']),
                    'campaign' => 'AFA Summer Fishing',
                    'utm_source' => $row['utm'],
                    'utm_medium' => $row['source'] === 'website' ? 'organic' : 'paid',
                    'utm_campaign' => 'afa_summer_fishing',
                    'utm_term' => $row['source'] === 'google' ? 'kids fishing dubai' : null,
                    'utm_content' => 'whatsapp_cta',
                    'gclid' => $row['source'] === 'google' ? 'demo-gclid-' . $index : null,
                    'fbclid' => $row['source'] === 'facebook' ? 'demo-fbclid-' . $index : null,
                    'landing_url' => 'https://example.test/afa?utm_source=' . $row['utm'],
                    'referrer_url' => $row['source'] === 'website' ? 'https://example.test/' : null,
                    'whatsapp_prefill' => 'Hello, I want to book fishing class',
                    'raw_payload_json' => json_encode(['seed' => true, 'source' => $row['source']]),
                    'created_at' => $now->copy()->subDays(7 - $index),
                    'updated_at' => $now,
                ]
            );

            $items[] = [
                'contact_id' => $contactId,
                'lead_id' => $leadId,
                'name' => $row['name'],
                'phone' => $phone,
                'age' => [13, 9, 9, 8][$index] ?? 10,
                'guardian_name' => ['Selma Taghi', 'Marwan AlThani', 'Fatema Alblouki', 'Elena Ulyanova'][$index] ?? null,
                'guardian_phone' => $phone,
            ];
        }

        return $items;
    }

    private function seedSessions(int $tenantId, int $adminUserId, array $courses, int $companyIndex, $now): array
    {
        $items = $companyIndex === 0
            ? [
                ['course' => 'WPT', 'title' => 'Weekly Practice Trips', 'subject' => 'Practice Sessions', 'date' => $now->copy()->next('Friday'), 'start' => '13:30', 'end' => '17:30', 'location' => 'Palm Jumeirah', 'emirate' => 'Dubai', 'staff' => 'Malaka & Nadu'],
                ['course' => 'JFB', 'title' => 'Junior Fishing Basics', 'subject' => 'Kids Basics', 'date' => $now->copy()->next('Saturday'), 'start' => '09:00', 'end' => '11:00', 'location' => 'Palm Jumeirah', 'emirate' => 'Dubai', 'staff' => 'Coach Sara'],
            ]
            : [
                ['course' => 'AAP', 'title' => 'Advanced Angler Program', 'subject' => 'Advanced Techniques', 'date' => $now->copy()->next('Friday'), 'start' => '15:00', 'end' => '18:00', 'location' => 'Al Bandar Marina', 'emirate' => 'Abu Dhabi', 'staff' => 'Coach Ahmed'],
                ['course' => 'WST', 'title' => 'Weekend Sea Trips', 'subject' => 'Sea Trip', 'date' => $now->copy()->next('Sunday'), 'start' => '07:00', 'end' => '12:00', 'location' => 'Al Hamra Marina', 'emirate' => 'Ras Al Khaimah', 'staff' => 'Captain Omar'],
            ];

        $ids = [];
        foreach ($items as $item) {
            DB::table('class_sessions')->updateOrInsert(
                ['tenant_id' => $tenantId, 'class_title' => $item['title'], 'session_date' => $item['date']->toDateString()],
                [
                    'tenant_id' => $tenantId,
                    'created_by' => $adminUserId ?: null,
                    'class_title' => $item['title'],
                    'subject' => $item['subject'],
                    'duration_minutes' => $item['date'] ? 240 : 120,
                    'session_date' => $item['date']->toDateString(),
                    'start_time' => $item['start'],
                    'end_time' => $item['end'],
                    'location' => $item['location'],
                    'emirate' => $item['emirate'],
                    'staff_label' => $item['staff'],
                    'day_of_week' => (int) $item['date']->dayOfWeek,
                    'recurrence_rule' => 'weekly',
                    'recurrence_end_date' => $now->copy()->addWeeks(8)->toDateString(),
                    'capacity' => 18,
                    'status' => 'scheduled',
                    'notes' => 'Seeded weekly class session.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $ids[$item['course']] = (int) DB::table('class_sessions')
                ->where('tenant_id', $tenantId)
                ->where('class_title', $item['title'])
                ->where('session_date', $item['date']->toDateString())
                ->value('id');
        }

        return $ids;
    }

    private function seedSales(int $tenantId, array $contactsAndLeads, array $courses, array $packages, int $adminUserId, $now): array
    {
        $packageIds = array_values($packages);
        $courseIds = array_values($courses);
        $ids = [];

        foreach ($contactsAndLeads as $index => $item) {
            $finalAmount = [350, 850, 1200, 650][$index] ?? 350;
            $studentId = $this->ensureStudentForContact($tenantId, $item, $now);
            DB::table('academy_sales')->updateOrInsert(
                ['tenant_id' => $tenantId, 'lead_id' => $item['lead_id']],
                array_filter([
                    'tenant_id' => $tenantId,
                    'lead_id' => $item['lead_id'],
                    'contact_id' => $item['contact_id'],
                    'student_id' => $studentId,
                    'course_id' => $courseIds[$index % max(count($courseIds), 1)] ?? null,
                    'package_id' => $packageIds[$index % max(count($packageIds), 1)] ?? null,
                    'salesperson_user_id' => $adminUserId ?: null,
                    'stage' => $index === 0 ? 'quoted' : ($index === 1 ? 'booked' : 'won'),
                    'status' => $index >= 2 ? 'won' : 'open',
                    'quoted_amount' => $finalAmount,
                    'discount_amount' => $index === 1 ? 50 : 0,
                    'final_amount' => $index === 1 ? $finalAmount - 50 : $finalAmount,
                    'currency' => 'AED',
                    'quoted_at' => $now->copy()->subDays(3 - min($index, 3))->toDateString(),
                    'closed_at' => $index >= 2 ? $now->copy()->subDay()->toDateString() : null,
                    'close_reason' => $index >= 2 ? 'Confirmed by WhatsApp' : null,
                    'notes' => 'Seeded AFA sale for testing.',
                    'created_at' => $now->copy()->subDays(3),
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );

            $ids[] = (int) DB::table('academy_sales')
                ->where('tenant_id', $tenantId)
                ->where('lead_id', $item['lead_id'])
                ->value('id');
        }

        return $ids;
    }

    private function seedBookings(int $tenantId, array $contactsAndLeads, array $saleIds, array $packages, array $plans, array $sessions, int $adminUserId, $now): void
    {
        $packageIds = array_values($packages);
        $planIds = array_values($plans);
        $sessionIds = array_values($sessions);

        foreach ($contactsAndLeads as $index => $item) {
            $sessionId = $sessionIds[$index % max(count($sessionIds), 1)] ?? null;
            $paymentStatus = $index === 0 ? 'unpaid' : ($index === 1 ? 'partial' : 'paid');
            $studentId = $this->ensureStudentForContact($tenantId, $item, $now);

            DB::table('academy_bookings')->updateOrInsert(
                ['tenant_id' => $tenantId, 'lead_id' => $item['lead_id'], 'student_name' => $item['name']],
                array_filter([
                    'tenant_id' => $tenantId,
                    'lead_id' => $item['lead_id'],
                    'contact_id' => $item['contact_id'],
                    'student_id' => $studentId,
                    'sale_id' => $saleIds[$index] ?? null,
                    'package_id' => $packageIds[$index % max(count($packageIds), 1)] ?? null,
                    'plan_id' => $planIds[$index % max(count($planIds), 1)] ?? null,
                    'class_session_id' => $sessionId,
                    'assigned_user_id' => $adminUserId ?: null,
                    'student_name' => $item['name'],
                    'student_phone' => $item['phone'],
                    'age' => $item['age'],
                    'guardian_name' => $item['guardian_name'],
                    'guardian_phone' => $item['guardian_phone'],
                    'status' => $index === 3 ? 'pending' : 'confirmed',
                    'payment_status' => $paymentStatus,
                    'booking_date' => $now->copy()->addDays($index + 1)->toDateString(),
                    'notes' => 'Seeded booking; use this to test roster and payments.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );

            if ($sessionId) {
                DB::table('class_session_roster_entries')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'class_session_id' => $sessionId, 'student_name' => $item['name']],
                    array_filter([
                        'tenant_id' => $tenantId,
                        'class_session_id' => $sessionId,
                        'student_id' => $studentId,
                        'student_name' => $item['name'],
                        'student_phone' => $item['phone'],
                        'age' => $item['age'],
                        'guardian_name' => $item['guardian_name'],
                        'guardian_phone' => $item['guardian_phone'],
                        'social_media_flag' => $index % 2 === 1,
                        'payment_status' => $paymentStatus === 'refunded' ? 'unpaid' : $paymentStatus,
                        'payment_note' => $paymentStatus === 'paid' ? 'Paid' : ($paymentStatus === 'partial' ? 'Partial payment' : 'Unpaid - 350'),
                        'remarks' => 'Seeded roster entry',
                        'sort_order' => $index,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], fn ($value) => $value !== null)
                );
            }
        }
    }

    private function seedPayments(int $tenantId, array $contactsAndLeads, array $saleIds, array $sessions, int $adminUserId, $now): void
    {
        $sessionIds = array_values($sessions);
        foreach ($contactsAndLeads as $index => $item) {
            $amount = [350, 400, 1200, 650][$index] ?? 350;
            $status = $index === 0 ? 'pending' : ($index === 1 ? 'partial' : 'paid');
            $studentId = $this->ensureStudentForContact($tenantId, $item, $now);

            DB::table('academy_payments')->updateOrInsert(
                ['tenant_id' => $tenantId, 'sale_id' => $saleIds[$index] ?? null, 'reference_no' => "AFA-DEMO-PAY-{$tenantId}-{$index}"],
                array_filter([
                    'tenant_id' => $tenantId,
                    'sale_id' => $saleIds[$index] ?? null,
                    'lead_id' => $item['lead_id'],
                    'contact_id' => $item['contact_id'],
                    'student_id' => $studentId,
                    'class_session_id' => $sessionIds[$index % max(count($sessionIds), 1)] ?? null,
                    'received_by_user_id' => $adminUserId ?: null,
                    'amount' => $amount,
                    'currency' => 'AED',
                    'status' => $status,
                    'method' => $index === 2 ? 'bank_transfer' : ($index === 3 ? 'payment_link' : 'manual'),
                    'reference_no' => "AFA-DEMO-PAY-{$tenantId}-{$index}",
                    'due_date' => $now->copy()->addDays($index + 2)->toDateString(),
                    'received_at' => $status === 'paid' ? $now->copy()->subDay() : null,
                    'notes' => 'Seeded payment; replace with SDK flow later.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );
        }
    }

    private function ensureStudentForContact(int $tenantId, array $item, $now): ?int
    {
        if (!Schema::hasTable('academy_students')) {
            return null;
        }

        DB::table('academy_students')->updateOrInsert(
            ['tenant_id' => $tenantId, 'contact_id' => $item['contact_id'], 'display_name' => $item['name']],
            [
                'tenant_id' => $tenantId,
                'contact_id' => $item['contact_id'],
                'first_name' => $item['name'],
                'last_name' => null,
                'display_name' => $item['name'],
                'age' => $item['age'] ?? null,
                'student_phone' => $item['phone'] ?? null,
                'guardian_name' => $item['guardian_name'] ?? null,
                'guardian_phone' => $item['guardian_phone'] ?? ($item['phone'] ?? null),
                'skill_level' => 'Demo',
                'status' => 'active',
                'notes' => 'Seeded student profile.',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) DB::table('academy_students')
            ->where('tenant_id', $tenantId)
            ->where('contact_id', $item['contact_id'])
            ->where('display_name', $item['name'])
            ->value('id');
    }

    private function seedRequestedDemoAccount(
        int $tenantId,
        array $sourceIds,
        array $stageIds,
        array $courses,
        array $packages,
        array $plans,
        array $sessions,
        int $adminUserId,
        $now
    ): void {
        $phone = '+971552570361';
        $sourceRef = 'afa-requested-profile-971552570361';

        DB::table('contacts')->updateOrInsert(
            ['tenant_id' => $tenantId, 'source_id' => $sourceRef],
            [
                'tenant_id' => $tenantId,
                'owner_user_id' => $adminUserId ?: null,
                'source_id' => $sourceRef,
                'status' => 'customer',
                'language' => 'en',
                'wa_id' => '971552570361',
                'phone_e164' => $phone,
                'name' => 'Rizwan AFA Demo',
                'lastname' => null,
                'locale' => 'en',
                'labels' => json_encode(['afa-demo', 'profile-feed']),
                'blocked' => 0,
                'created_at' => $now->copy()->subDays(6),
                'updated_at' => $now,
            ]
        );

        $contactId = (int) DB::table('contacts')
            ->where('tenant_id', $tenantId)
            ->where('source_id', $sourceRef)
            ->value('id');

        $leadTitle = 'AFA inquiry - Rizwan weekly classes';
        DB::table('crm_leads')->updateOrInsert(
            ['tenant_id' => $tenantId, 'contact_id' => $contactId, 'title' => $leadTitle],
            [
                'tenant_id' => $tenantId,
                'contact_id' => $contactId,
                'title' => $leadTitle,
                'value_decimal' => 700,
                'currency' => 'AED',
                'stage_id' => $stageIds[3] ?? $stageIds[0] ?? null,
                'owner_user_id' => $adminUserId ?: null,
                'source_id' => $sourceIds['whatsapp'] ?? null,
                'expected_close_date' => $now->copy()->addDays(3)->toDateString(),
                'status' => 'open',
                'created_at' => $now->copy()->subDays(5),
                'updated_at' => $now,
            ]
        );

        $leadId = (int) DB::table('crm_leads')
            ->where('tenant_id', $tenantId)
            ->where('contact_id', $contactId)
            ->where('title', $leadTitle)
            ->value('id');

        DB::table('crm_lead_attributions')->updateOrInsert(
            ['tenant_id' => $tenantId, 'tracking_token' => 'afa-profile-feed-971552570361'],
            [
                'tenant_id' => $tenantId,
                'lead_id' => $leadId,
                'contact_id' => $contactId,
                'tracking_token' => 'afa-profile-feed-971552570361',
                'source_channel' => 'whatsapp',
                'source_platform' => 'website',
                'campaign' => 'AFA Contact Profile Demo',
                'utm_source' => 'website',
                'utm_medium' => 'whatsapp_cta',
                'utm_campaign' => 'afa_profile_feed',
                'utm_term' => 'weekly practice trips',
                'utm_content' => 'hello_rizwan',
                'landing_url' => 'https://example.test/afa?utm_source=website&utm_campaign=afa_profile_feed',
                'referrer_url' => 'https://example.test/',
                'whatsapp_prefill' => 'Hello Rizwan, I want weekly practice trips',
                'raw_payload_json' => json_encode(['seed' => true, 'phone' => '971552570361']),
                'created_at' => $now->copy()->subDays(5),
                'updated_at' => $now,
            ]
        );

        DB::table('academy_sales')->updateOrInsert(
            ['tenant_id' => $tenantId, 'lead_id' => $leadId],
            [
                'tenant_id' => $tenantId,
                'lead_id' => $leadId,
                'contact_id' => $contactId,
                'course_id' => $courses['WPT'] ?? null,
                'package_id' => $packages['WPTP'] ?? null,
                'salesperson_user_id' => $adminUserId ?: null,
                'stage' => 'booked',
                'status' => 'open',
                'quoted_amount' => 700,
                'discount_amount' => 0,
                'final_amount' => 700,
                'currency' => 'AED',
                'quoted_at' => $now->copy()->subDays(4)->toDateString(),
                'closed_at' => null,
                'close_reason' => null,
                'notes' => 'Requested demo account feed for contact profile testing.',
                'created_at' => $now->copy()->subDays(4),
                'updated_at' => $now,
            ]
        );

        $saleId = (int) DB::table('academy_sales')
            ->where('tenant_id', $tenantId)
            ->where('lead_id', $leadId)
            ->value('id');

        $studentId = $this->ensureStudentForContact($tenantId, [
            'contact_id' => $contactId,
            'name' => 'Rizwan',
            'phone' => $phone,
            'age' => 14,
            'guardian_name' => 'Rizwan Parent',
            'guardian_phone' => $phone,
        ], $now);

        if ($studentId && Schema::hasColumn('academy_sales', 'student_id')) {
            DB::table('academy_sales')->where('id', $saleId)->update(['student_id' => $studentId, 'updated_at' => $now]);
        }

        $sessionId = $sessions['WPT'] ?? array_values($sessions)[0] ?? null;
        DB::table('academy_bookings')->updateOrInsert(
            ['tenant_id' => $tenantId, 'lead_id' => $leadId, 'student_name' => 'Rizwan'],
            array_filter([
                'tenant_id' => $tenantId,
                'lead_id' => $leadId,
                'contact_id' => $contactId,
                'student_id' => $studentId,
                'sale_id' => $saleId,
                'package_id' => $packages['WPTP'] ?? null,
                'plan_id' => $plans['1TRIP'] ?? null,
                'class_session_id' => $sessionId,
                'assigned_user_id' => $adminUserId ?: null,
                'student_name' => 'Rizwan',
                'student_phone' => $phone,
                'age' => 14,
                'guardian_name' => 'Rizwan Parent',
                'guardian_phone' => $phone,
                'status' => 'confirmed',
                'payment_status' => 'partial',
                'booking_date' => $now->copy()->addDays(2)->toDateString(),
                'notes' => 'Profile feed seed: confirmed weekly practice class.',
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now,
            ], fn ($value) => $value !== null)
        );

        if ($sessionId) {
            DB::table('class_session_roster_entries')->updateOrInsert(
                ['tenant_id' => $tenantId, 'class_session_id' => $sessionId, 'student_name' => 'Rizwan'],
                array_filter([
                    'tenant_id' => $tenantId,
                    'class_session_id' => $sessionId,
                    'student_id' => $studentId,
                    'student_name' => 'Rizwan',
                    'student_phone' => $phone,
                    'age' => 14,
                    'guardian_name' => 'Rizwan Parent',
                    'guardian_phone' => $phone,
                    'social_media_flag' => true,
                    'payment_status' => 'partial',
                    'payment_note' => 'Partial paid; AED 350 overdue',
                    'remarks' => 'Seeded for customer profile feed.',
                    'sort_order' => 1,
                    'created_at' => $now->copy()->subDays(3),
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );
        }

        DB::table('academy_payments')->updateOrInsert(
            ['tenant_id' => $tenantId, 'sale_id' => $saleId, 'reference_no' => 'INV-971552570361-001'],
            array_filter([
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'lead_id' => $leadId,
                'contact_id' => $contactId,
                'student_id' => $studentId,
                'class_session_id' => $sessionId,
                'received_by_user_id' => $adminUserId ?: null,
                'amount' => 350,
                'currency' => 'AED',
                'status' => 'partial',
                'method' => 'payment_link',
                'reference_no' => 'INV-971552570361-001',
                'due_date' => $now->copy()->subDay()->toDateString(),
                'received_at' => null,
                'notes' => 'Outstanding invoice visible in Overdues tab.',
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now,
            ], fn ($value) => $value !== null)
        );

        DB::table('academy_payments')->updateOrInsert(
            ['tenant_id' => $tenantId, 'sale_id' => $saleId, 'reference_no' => 'RCPT-971552570361-001'],
            array_filter([
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'lead_id' => $leadId,
                'contact_id' => $contactId,
                'student_id' => $studentId,
                'class_session_id' => $sessionId,
                'received_by_user_id' => $adminUserId ?: null,
                'amount' => 350,
                'currency' => 'AED',
                'status' => 'paid',
                'method' => 'cash',
                'reference_no' => 'RCPT-971552570361-001',
                'due_date' => $now->copy()->subDays(3)->toDateString(),
                'received_at' => $now->copy()->subDays(2),
                'notes' => 'Paid deposit visible in Payments tab.',
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now,
            ], fn ($value) => $value !== null)
        );

        $this->seedAdditionalRequestedFamilyStudents((object) [
            'id' => $contactId,
            'tenant_id' => $tenantId,
            'name' => 'Rizwan AFA Demo',
            'phone_e164' => $phone,
            'wa_id' => '971552570361',
        ], $adminUserId, $now);

        $visibleContacts = DB::table('contacts')
            ->where(function ($query) {
                $query->where('wa_id', '971552570361')
                    ->orWhere('phone_e164', '971552570361')
                    ->orWhere('phone_e164', '+971552570361');
            })
            ->get(['id', 'tenant_id', 'name', 'phone_e164', 'wa_id']);

        foreach ($visibleContacts as $visibleContact) {
            if ((int) $visibleContact->id === $contactId) {
                continue;
            }

            $this->seedRequestedVisibleContactFeed($visibleContact, $adminUserId, $now);
        }
    }

    private function seedRequestedVisibleContactFeed(object $contact, int $adminUserId, $now): void
    {
        $tenantId = (int) $contact->tenant_id;
        $phone = '+971552570361';
        $assetCodeSuffix = 'PROFILE-' . $tenantId;
        $courseName = 'Weekly Practice Trips Profile ' . $tenantId;
        $packageName = 'Weekly Practice Trip Profile ' . $tenantId;
        $planName = 'Two Practice Trips Profile ' . $tenantId;

        DB::table('academy_courses')->updateOrInsert(
            ['tenant_id' => $tenantId, 'code' => 'WPT-' . $assetCodeSuffix],
            [
                'tenant_id' => $tenantId,
                'name' => $courseName,
                'code' => 'WPT-' . $assetCodeSuffix,
                'category' => 'Practice',
                'level' => 'All Levels',
                'description' => 'Profile feed course for the requested WhatsApp account.',
                'duration_minutes' => 240,
                'capacity' => 18,
                'default_location' => 'Palm Jumeirah',
                'default_emirate' => 'Dubai',
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $courseId = (int) DB::table('academy_courses')
            ->where('tenant_id', $tenantId)
            ->where('code', 'WPT-' . $assetCodeSuffix)
            ->value('id');

        DB::table('academy_packages')->updateOrInsert(
            ['tenant_id' => $tenantId, 'code' => 'WPTP-' . $assetCodeSuffix],
            [
                'tenant_id' => $tenantId,
                'course_id' => $courseId,
                'name' => $packageName,
                'code' => 'WPTP-' . $assetCodeSuffix,
                'description' => 'Profile feed package for classes, payments, and invoices.',
                'category' => 'AFA Demo',
                'price' => 700,
                'currency' => 'AED',
                'duration_minutes' => 240,
                'capacity' => 18,
                'location' => 'Palm Jumeirah',
                'emirate' => 'Dubai',
                'venue_type' => 'Marina',
                'meeting_point' => 'Palm Jumeirah reception',
                'terms_and_conditions' => 'Demo package for contact profile testing.',
                'whatsapp_cta_text' => 'I want to book Weekly Practice Trip',
                'image_path' => null,
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $packageId = (int) DB::table('academy_packages')
            ->where('tenant_id', $tenantId)
            ->where('code', 'WPTP-' . $assetCodeSuffix)
            ->value('id');

        DB::table('academy_plans')->updateOrInsert(
            ['tenant_id' => $tenantId, 'code' => '2TRIP-' . $assetCodeSuffix],
            [
                'tenant_id' => $tenantId,
                'package_id' => $packageId,
                'name' => $planName,
                'code' => '2TRIP-' . $assetCodeSuffix,
                'description' => 'Profile feed payment plan.',
                'sessions_count' => 2,
                'validity_days' => 30,
                'price' => 700,
                'currency' => 'AED',
                'billing_cycle' => 'one_time',
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $planId = (int) DB::table('academy_plans')
            ->where('tenant_id', $tenantId)
            ->where('code', '2TRIP-' . $assetCodeSuffix)
            ->value('id');

        DB::table('class_sessions')->updateOrInsert(
            ['tenant_id' => $tenantId, 'class_title' => 'Weekly Practice Trips', 'session_date' => $now->copy()->next('Friday')->toDateString()],
            [
                'tenant_id' => $tenantId,
                'created_by' => $adminUserId ?: null,
                'class_title' => 'Weekly Practice Trips',
                'subject' => 'Practice Sessions',
                'duration_minutes' => 240,
                'session_date' => $now->copy()->next('Friday')->toDateString(),
                'start_time' => '13:30',
                'end_time' => '17:30',
                'location' => 'Palm Jumeirah',
                'emirate' => 'Dubai',
                'staff_label' => 'Malaka & Nadu',
                'day_of_week' => (int) $now->copy()->next('Friday')->dayOfWeek,
                'recurrence_rule' => 'weekly',
                'recurrence_end_date' => $now->copy()->addWeeks(8)->toDateString(),
                'capacity' => 18,
                'status' => 'scheduled',
                'notes' => 'Profile feed class for requested WhatsApp account.',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $sessionId = (int) DB::table('class_sessions')
            ->where('tenant_id', $tenantId)
            ->where('class_title', 'Weekly Practice Trips')
            ->where('session_date', $now->copy()->next('Friday')->toDateString())
            ->value('id');

        DB::table('crm_lead_stages')->updateOrInsert(
            ['tenant_id' => $tenantId, 'name' => 'New'],
            [
                'tenant_id' => $tenantId,
                'position' => 1,
                'is_won' => 0,
                'is_lost' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('crm_lead_sources')->updateOrInsert(
            ['tenant_id' => $tenantId, 'name' => 'WhatsApp Direct'],
            [
                'tenant_id' => $tenantId,
                'name' => 'WhatsApp Direct',
                'type' => 'whatsapp',
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $stageId = (int) DB::table('crm_lead_stages')
            ->where('tenant_id', $tenantId)
            ->where('name', 'New')
            ->value('id');

        $sourceId = (int) DB::table('crm_lead_sources')
            ->where('tenant_id', $tenantId)
            ->where('name', 'WhatsApp Direct')
            ->value('id');

        $leadTitle = 'AFA profile feed - 971552570361';
        DB::table('crm_leads')->updateOrInsert(
            ['tenant_id' => $tenantId, 'contact_id' => (int) $contact->id, 'title' => $leadTitle],
            [
                'tenant_id' => $tenantId,
                'contact_id' => (int) $contact->id,
                'title' => $leadTitle,
                'value_decimal' => 700,
                'currency' => 'AED',
                'stage_id' => $stageId ?: null,
                'owner_user_id' => $adminUserId ?: null,
                'source_id' => $sourceId ?: null,
                'expected_close_date' => $now->copy()->addDays(3)->toDateString(),
                'status' => 'open',
                'created_at' => $now->copy()->subDays(5),
                'updated_at' => $now,
            ]
        );

        $leadId = (int) DB::table('crm_leads')
            ->where('tenant_id', $tenantId)
            ->where('contact_id', (int) $contact->id)
            ->where('title', $leadTitle)
            ->value('id');

        DB::table('academy_sales')->updateOrInsert(
            ['tenant_id' => $tenantId, 'lead_id' => $leadId],
            [
                'tenant_id' => $tenantId,
                'lead_id' => $leadId,
                'contact_id' => (int) $contact->id,
                'course_id' => $courseId,
                'package_id' => $packageId,
                'salesperson_user_id' => $adminUserId ?: null,
                'stage' => 'booked',
                'status' => 'open',
                'quoted_amount' => 700,
                'discount_amount' => 0,
                'final_amount' => 700,
                'currency' => 'AED',
                'quoted_at' => $now->copy()->subDays(4)->toDateString(),
                'closed_at' => null,
                'close_reason' => null,
                'notes' => 'Visible profile feed for requested WhatsApp account.',
                'created_at' => $now->copy()->subDays(4),
                'updated_at' => $now,
            ]
        );

        $saleId = (int) DB::table('academy_sales')
            ->where('tenant_id', $tenantId)
            ->where('lead_id', $leadId)
            ->value('id');

        $studentId = $this->ensureStudentForContact($tenantId, [
            'contact_id' => (int) $contact->id,
            'name' => 'Rizwan',
            'phone' => $phone,
            'age' => 14,
            'guardian_name' => $contact->name ?: 'Rizwan Parent',
            'guardian_phone' => $phone,
        ], $now);

        if ($studentId && Schema::hasColumn('academy_sales', 'student_id')) {
            DB::table('academy_sales')->where('id', $saleId)->update(['student_id' => $studentId, 'updated_at' => $now]);
        }

        DB::table('academy_bookings')->updateOrInsert(
            ['tenant_id' => $tenantId, 'lead_id' => $leadId, 'student_name' => 'Rizwan'],
            array_filter([
                'tenant_id' => $tenantId,
                'lead_id' => $leadId,
                'contact_id' => (int) $contact->id,
                'student_id' => $studentId,
                'sale_id' => $saleId,
                'package_id' => $packageId,
                'plan_id' => $planId,
                'class_session_id' => $sessionId,
                'assigned_user_id' => $adminUserId ?: null,
                'student_name' => 'Rizwan',
                'student_phone' => $phone,
                'age' => 14,
                'guardian_name' => 'Rizwan Parent',
                'guardian_phone' => $phone,
                'status' => 'confirmed',
                'payment_status' => 'partial',
                'booking_date' => $now->copy()->addDays(2)->toDateString(),
                'notes' => 'Visible profile feed booking.',
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now,
            ], fn ($value) => $value !== null)
        );

        DB::table('academy_payments')->updateOrInsert(
            ['tenant_id' => $tenantId, 'sale_id' => $saleId, 'reference_no' => 'INV-971552570361-VISIBLE'],
            array_filter([
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'lead_id' => $leadId,
                'contact_id' => (int) $contact->id,
                'student_id' => $studentId,
                'class_session_id' => $sessionId,
                'received_by_user_id' => $adminUserId ?: null,
                'amount' => 350,
                'currency' => 'AED',
                'status' => 'partial',
                'method' => 'payment_link',
                'reference_no' => 'INV-971552570361-VISIBLE',
                'due_date' => $now->copy()->subDay()->toDateString(),
                'received_at' => null,
                'notes' => 'Visible overdue invoice.',
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now,
            ], fn ($value) => $value !== null)
        );

        DB::table('academy_payments')->updateOrInsert(
            ['tenant_id' => $tenantId, 'sale_id' => $saleId, 'reference_no' => 'RCPT-971552570361-VISIBLE'],
            array_filter([
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'lead_id' => $leadId,
                'contact_id' => (int) $contact->id,
                'student_id' => $studentId,
                'class_session_id' => $sessionId,
                'received_by_user_id' => $adminUserId ?: null,
                'amount' => 350,
                'currency' => 'AED',
                'status' => 'paid',
                'method' => 'cash',
                'reference_no' => 'RCPT-971552570361-VISIBLE',
                'due_date' => $now->copy()->subDays(3)->toDateString(),
                'received_at' => $now->copy()->subDays(2),
                'notes' => 'Visible paid receipt.',
                'created_at' => $now->copy()->subDays(3),
                'updated_at' => $now,
            ], fn ($value) => $value !== null)
        );

        $this->seedAdditionalRequestedFamilyStudents($contact, $adminUserId, $now);
    }

    private function seedAdditionalRequestedFamilyStudents(object $contact, int $adminUserId, $now): void
    {
        if (!Schema::hasTable('academy_students')) {
            return;
        }

        $tenantId = (int) $contact->tenant_id;
        $contactId = (int) $contact->id;
        $guardianName = $contact->name ?: 'Rizwan Parent';
        $guardianPhone = '+971552570361';

        $rows = [
            [
                'name' => 'Ayaan',
                'age' => 9,
                'course_hint' => 'Junior Fishing Basics',
                'package_hint' => 'Kids Starter Pack',
                'plan_hint' => '4 Session Starter Plan',
                'amount' => 850,
                'status' => 'pending',
                'method' => 'payment_link',
                'due_offset' => 2,
                'skill' => 'Beginner',
            ],
            [
                'name' => 'Mariam',
                'age' => 12,
                'course_hint' => 'Family Fishing Experience',
                'package_hint' => 'Family Day Package',
                'plan_hint' => 'Family One Day Plan',
                'amount' => 1200,
                'status' => 'paid',
                'method' => 'card',
                'due_offset' => -1,
                'skill' => 'Intermediate',
            ],
        ];

        foreach ($rows as $index => $row) {
            $studentId = $this->ensureStudentForContact($tenantId, [
                'contact_id' => $contactId,
                'name' => $row['name'],
                'phone' => $guardianPhone,
                'age' => $row['age'],
                'guardian_name' => $guardianName,
                'guardian_phone' => $guardianPhone,
            ], $now);

            if ($studentId) {
                DB::table('academy_students')->where('id', $studentId)->update([
                    'skill_level' => $row['skill'],
                    'notes' => 'Additional child under guardian 971552570361 for multi-student testing.',
                    'updated_at' => $now,
                ]);
            }

            $courseId = (int) (DB::table('academy_courses')
                ->where('tenant_id', $tenantId)
                ->where('name', 'like', '%' . $row['course_hint'] . '%')
                ->value('id') ?: DB::table('academy_courses')->where('tenant_id', $tenantId)->orderBy('id')->value('id'));

            $packageId = (int) (DB::table('academy_packages')
                ->where('tenant_id', $tenantId)
                ->where('name', 'like', '%' . $row['package_hint'] . '%')
                ->value('id') ?: DB::table('academy_packages')->where('tenant_id', $tenantId)->orderBy('id')->value('id'));

            $planId = (int) (DB::table('academy_plans')
                ->where('tenant_id', $tenantId)
                ->where('name', 'like', '%' . $row['plan_hint'] . '%')
                ->value('id') ?: DB::table('academy_plans')->where('tenant_id', $tenantId)->orderBy('id')->value('id'));

            $sessionId = (int) (DB::table('class_sessions')
                ->where('tenant_id', $tenantId)
                ->where('class_title', 'like', '%' . $row['course_hint'] . '%')
                ->orderBy('session_date')
                ->value('id') ?: DB::table('class_sessions')->where('tenant_id', $tenantId)->orderBy('session_date')->value('id'));

            $leadTitle = 'AFA multi-student feed - ' . $row['name'];
            DB::table('crm_leads')->updateOrInsert(
                ['tenant_id' => $tenantId, 'contact_id' => $contactId, 'title' => $leadTitle],
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contactId,
                    'title' => $leadTitle,
                    'value_decimal' => $row['amount'],
                    'currency' => 'AED',
                    'stage_id' => DB::table('crm_lead_stages')->where('tenant_id', $tenantId)->orderBy('position')->value('id'),
                    'owner_user_id' => $adminUserId ?: null,
                    'source_id' => DB::table('crm_lead_sources')->where('tenant_id', $tenantId)->where('type', 'whatsapp')->value('id'),
                    'expected_close_date' => $now->copy()->addDays(5 + $index)->toDateString(),
                    'status' => $row['status'] === 'paid' ? 'won' : 'open',
                    'created_at' => $now->copy()->subDays(4 - $index),
                    'updated_at' => $now,
                ]
            );

            $leadId = (int) DB::table('crm_leads')
                ->where('tenant_id', $tenantId)
                ->where('contact_id', $contactId)
                ->where('title', $leadTitle)
                ->value('id');

            DB::table('academy_sales')->updateOrInsert(
                ['tenant_id' => $tenantId, 'lead_id' => $leadId],
                array_filter([
                    'tenant_id' => $tenantId,
                    'lead_id' => $leadId,
                    'contact_id' => $contactId,
                    'student_id' => $studentId,
                    'course_id' => $courseId ?: null,
                    'package_id' => $packageId ?: null,
                    'salesperson_user_id' => $adminUserId ?: null,
                    'stage' => $row['status'] === 'paid' ? 'won' : 'quoted',
                    'status' => $row['status'] === 'paid' ? 'won' : 'open',
                    'quoted_amount' => $row['amount'],
                    'discount_amount' => 0,
                    'final_amount' => $row['amount'],
                    'currency' => 'AED',
                    'quoted_at' => $now->copy()->subDays(3)->toDateString(),
                    'closed_at' => $row['status'] === 'paid' ? $now->copy()->subDay()->toDateString() : null,
                    'notes' => 'Multi-student family feed for 971552570361.',
                    'created_at' => $now->copy()->subDays(3),
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );

            $saleId = (int) DB::table('academy_sales')
                ->where('tenant_id', $tenantId)
                ->where('lead_id', $leadId)
                ->value('id');

            DB::table('academy_bookings')->updateOrInsert(
                ['tenant_id' => $tenantId, 'lead_id' => $leadId, 'student_name' => $row['name']],
                array_filter([
                    'tenant_id' => $tenantId,
                    'lead_id' => $leadId,
                    'contact_id' => $contactId,
                    'student_id' => $studentId,
                    'sale_id' => $saleId,
                    'package_id' => $packageId ?: null,
                    'plan_id' => $planId ?: null,
                    'class_session_id' => $sessionId ?: null,
                    'assigned_user_id' => $adminUserId ?: null,
                    'student_name' => $row['name'],
                    'student_phone' => $guardianPhone,
                    'age' => $row['age'],
                    'guardian_name' => $guardianName,
                    'guardian_phone' => $guardianPhone,
                    'status' => 'confirmed',
                    'payment_status' => $row['status'] === 'paid' ? 'paid' : 'unpaid',
                    'booking_date' => $now->copy()->addDays(3 + $index)->toDateString(),
                    'notes' => $row['name'] . ' linked to ' . $row['course_hint'] . '.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );

            if ($sessionId) {
                DB::table('class_session_roster_entries')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'class_session_id' => $sessionId, 'student_name' => $row['name']],
                    array_filter([
                        'tenant_id' => $tenantId,
                        'class_session_id' => $sessionId,
                        'student_id' => $studentId,
                        'student_name' => $row['name'],
                        'student_phone' => $guardianPhone,
                        'age' => $row['age'],
                        'guardian_name' => $guardianName,
                        'guardian_phone' => $guardianPhone,
                        'social_media_flag' => true,
                        'payment_status' => $row['status'] === 'paid' ? 'paid' : 'unpaid',
                        'payment_note' => $row['status'] === 'paid' ? 'Paid' : 'Invoice pending',
                        'remarks' => 'Multi-student roster seed.',
                        'sort_order' => 10 + $index,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], fn ($value) => $value !== null)
                );
            }

            $reference = 'INV-971552570361-' . strtoupper($row['name']);
            DB::table('academy_payments')->updateOrInsert(
                ['tenant_id' => $tenantId, 'sale_id' => $saleId, 'reference_no' => $reference],
                array_filter([
                    'tenant_id' => $tenantId,
                    'sale_id' => $saleId,
                    'lead_id' => $leadId,
                    'contact_id' => $contactId,
                    'student_id' => $studentId,
                    'class_session_id' => $sessionId ?: null,
                    'received_by_user_id' => $adminUserId ?: null,
                    'amount' => $row['amount'],
                    'currency' => 'AED',
                    'status' => $row['status'],
                    'method' => $row['method'],
                    'reference_no' => $reference,
                    'due_date' => $now->copy()->addDays($row['due_offset'])->toDateString(),
                    'received_at' => $row['status'] === 'paid' ? $now->copy()->subDay() : null,
                    'notes' => 'Student-specific invoice/payment for ' . $row['name'] . '.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ], fn ($value) => $value !== null)
            );
        }
    }

    private function tenantPhone(string $basePhone, int $tenantId, int $index): string
    {
        $digits = preg_replace('/\D+/', '', $basePhone) ?: '971500000000';
        $suffix = str_pad((string) (($tenantId % 100) * 10 + $index), 3, '0', STR_PAD_LEFT);
        return '+' . substr($digits, 0, -3) . $suffix;
    }
}
