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

        DB::table('saas_plan_features')->updateOrInsert(
            ['plan_id' => $planId, 'feature_key' => 'INTEGRATION_WEBHOOKS'],
            ['enabled' => 1, 'updated_at' => now(), 'created_at' => now()]
        );
    }

    public function down(): void
    {
        $planId = DB::table('saas_plans')->where('code', 'legacy-default')->value('id');
        if (!$planId) {
            return;
        }

        DB::table('saas_plan_features')
            ->where('plan_id', $planId)
            ->where('feature_key', 'INTEGRATION_WEBHOOKS')
            ->delete();
    }
};

