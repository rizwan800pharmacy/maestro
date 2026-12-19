<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $planId = DB::table('saas_plans')->where('code', 'legacy-default')->value('id');
        if (!$planId) {
            $planId = DB::table('saas_plans')->insertGetId([
                'code' => 'legacy-default',
                'name' => 'Legacy Default Plan',
                'price_monthly' => 0,
                'is_active' => 1,
                'limits_json' => json_encode(['source' => 'bootstrap-seed']),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $featureKeys = [
            'PANEL_INBOX',
            'PANEL_TEMPLATES',
            'PANEL_ASSIGNMENTS',
            'PANEL_TAGS',
            'CRM_CONTACTS',
            'CRM_NOTES',
            'CRM_OPT_INS',
        ];

        foreach ($featureKeys as $featureKey) {
            DB::table('saas_plan_features')->updateOrInsert(
                ['plan_id' => $planId, 'feature_key' => $featureKey],
                ['enabled' => 1, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        $defaultTenantId = DB::table('saas_tenants')
            ->where('is_default', 1)
            ->orWhere('slug', 'default')
            ->orderByDesc('is_default')
            ->value('id');

        if (!$defaultTenantId) {
            return;
        }

        DB::table('saas_tenant_subscriptions')->updateOrInsert(
            ['tenant_id' => $defaultTenantId, 'plan_id' => $planId, 'status' => 'active'],
            [
                'starts_at' => $now,
                'ends_at' => null,
                'billing_meta_json' => json_encode(['source' => 'bootstrap-seed']),
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
    }

    public function down(): void
    {
        $planId = DB::table('saas_plans')->where('code', 'legacy-default')->value('id');
        if (!$planId) {
            return;
        }

        DB::table('saas_tenant_subscriptions')->where('plan_id', $planId)->delete();
        DB::table('saas_plan_features')->where('plan_id', $planId)->delete();
        DB::table('saas_plans')->where('id', $planId)->delete();
    }
};
