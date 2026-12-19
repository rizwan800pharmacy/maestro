<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $featureKey = 'OMNI_VOICE_AIRCALL';
        $eligibleCodes = ['essential', 'professional'];

        $allPlans = DB::table('saas_plans')->select('id', 'code')->get();
        foreach ($allPlans as $plan) {
            $enabled = in_array((string) $plan->code, $eligibleCodes, true) ? 1 : 0;

            DB::table('saas_plan_features')->updateOrInsert(
                ['plan_id' => (int) $plan->id, 'feature_key' => $featureKey],
                ['enabled' => $enabled, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    public function down(): void
    {
        $featureKey = 'OMNI_VOICE_AIRCALL';
        $eligibleCodes = ['essential', 'professional'];
        $planIds = DB::table('saas_plans')
            ->whereIn('code', $eligibleCodes)
            ->pluck('id')
            ->all();

        if (empty($planIds)) {
            return;
        }

        DB::table('saas_plan_features')
            ->where('feature_key', $featureKey)
            ->whereIn('plan_id', $planIds)
            ->delete();
    }
};

