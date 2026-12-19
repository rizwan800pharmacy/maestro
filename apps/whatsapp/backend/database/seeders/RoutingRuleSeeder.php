<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoutingRuleSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id')
            ?? DB::table('saas_tenants')->where('slug', 'default')->value('id')
            ?? 1);

        $map = [
            'ROUTE_ORDERS'    => 'orders',
            'ROUTE_INQUIRY'   => 'inquiry',
            'ROUTE_INSURANCE' => 'insurance',
        ];
        foreach ($map as $key => $slug) {
            $deptId = DB::table('departments')->where('tenant_id', $tenantId)->where('slug', $slug)->value('id');
            if ($deptId) {
                DB::table('routing_rules')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'route_key' => $key],
                    ['tenant_id' => $tenantId, 'department_id' => $deptId, 'description' => "Route to {$slug}", 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
