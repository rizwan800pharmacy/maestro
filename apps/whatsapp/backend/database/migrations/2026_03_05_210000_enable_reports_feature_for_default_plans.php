<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $planIds = DB::table('saas_plans')
            ->whereIn('code', ['legacy-default', 'legacy'])
            ->pluck('id');

        foreach ($planIds as $planId) {
            DB::table('saas_plan_features')->updateOrInsert(
                ['plan_id' => (int) $planId, 'feature_key' => 'CRM_REPORTS'],
                ['enabled' => 1, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    public function down(): void
    {
        $planIds = DB::table('saas_plans')
            ->whereIn('code', ['legacy-default', 'legacy'])
            ->pluck('id');

        if ($planIds->isEmpty()) {
            return;
        }

        DB::table('saas_plan_features')
            ->whereIn('plan_id', $planIds->all())
            ->where('feature_key', 'CRM_REPORTS')
            ->delete();
    }
};

