<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $planId = DB::table('saas_plans')->where('code', 'legacy-default')->value('id');
        if (!$planId) {
            return;
        }

        $now = now();
        foreach (['CRM_LEADS', 'CRM_PIPELINE', 'CRM_SOURCES'] as $featureKey) {
            DB::table('saas_plan_features')->updateOrInsert(
                ['plan_id' => $planId, 'feature_key' => $featureKey],
                ['enabled' => 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }

    public function down(): void
    {
        $planId = DB::table('saas_plans')->where('code', 'legacy-default')->value('id');
        if (!$planId) {
            return;
        }

        DB::table('saas_plan_features')
            ->where('plan_id', $planId)
            ->whereIn('feature_key', ['CRM_LEADS', 'CRM_PIPELINE', 'CRM_SOURCES'])
            ->delete();
    }
};
