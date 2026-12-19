<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id')
            ?? DB::table('saas_tenants')->where('slug', 'default')->value('id')
            ?? 1);

        // one supervisor + a couple agents
        $ordersDeptId = DB::table('departments')->where('tenant_id', $tenantId)->where('slug','orders')->value('id');
        $inquiryDeptId = DB::table('departments')->where('tenant_id', $tenantId)->where('slug','inquiry')->value('id');
        $insuranceDeptId = DB::table('departments')->where('tenant_id', $tenantId)->where('slug','insurance')->value('id');

        DB::table('users')->updateOrInsert(
            ['tenant_id' => $tenantId, 'email' => 'admin@800whatsapp.local'],
            [
                'tenant_id' => $tenantId,
                'name' => 'Admin Supervisor',
                'password' => Hash::make('password'),
                'department_id' => $ordersDeptId,
                'presence' => 'online',
                'capacity_limit' => 10,
                'is_supervisor' => true,
                'is_admin' => true,
                'created_at' => now(), 'updated_at' => now()
            ]
        );

        DB::table('users')->updateOrInsert(
            ['tenant_id' => $tenantId, 'email' => 'agent.orders@800whatsapp.local'],
            [
                'tenant_id' => $tenantId,
                'name' => 'Orders Agent',
                'password' => Hash::make('password'),
                'department_id' => $ordersDeptId,
                'presence' => 'online',
                'capacity_limit' => 5,
                'is_supervisor' => false,
                'created_at' => now(), 'updated_at' => now()
            ]
        );

        DB::table('users')->updateOrInsert(
            ['tenant_id' => $tenantId, 'email' => 'agent.inquiry@800whatsapp.local'],
            [
                'tenant_id' => $tenantId,
                'name' => 'Inquiry Agent',
                'password' => Hash::make('password'),
                'department_id' => $inquiryDeptId,
                'presence' => 'online',
                'capacity_limit' => 5,
                'is_supervisor' => false,
                'created_at' => now(), 'updated_at' => now()
            ]
        );

        DB::table('users')->updateOrInsert(
            ['tenant_id' => $tenantId, 'email' => 'agent.insurance@800whatsapp.local'],
            [
                'tenant_id' => $tenantId,
                'name' => 'Insurance Agent',
                'password' => Hash::make('password'),
                'department_id' => $insuranceDeptId,
                'presence' => 'online',
                'capacity_limit' => 5,
                'is_supervisor' => false,
                'created_at' => now(), 'updated_at' => now()
            ]
        );
    }
}
