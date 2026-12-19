<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id')
            ?? DB::table('saas_tenants')->where('slug', 'default')->value('id')
            ?? 1);

        $items = [
            ['name' => 'Orders',    'slug' => 'orders',    'description' => 'Order support'],
            ['name' => 'Inquiry',   'slug' => 'inquiry',   'description' => 'General inquiries'],
            ['name' => 'Insurance', 'slug' => 'insurance', 'description' => 'Insurance verification'],
        ];
        foreach ($items as $it) {
            DB::table('departments')->updateOrInsert(
                ['tenant_id' => $tenantId, 'slug' => $it['slug']],
                ['tenant_id' => $tenantId, 'name' => $it['name'], 'description' => $it['description'], 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
