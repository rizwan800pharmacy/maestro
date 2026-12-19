<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $tenantId = (int) (DB::table('saas_tenants')->where('is_default', 1)->value('id')
            ?? DB::table('saas_tenants')->where('slug', 'default')->value('id') ?? 1);

        $departments = [
            ['name' => 'Customer Success', 'slug' => 'customer-success', 'description' => 'Customer questions, account support and follow-up.'],
            ['name' => 'Supplier Operations', 'slug' => 'supplier-operations', 'description' => 'Supplier onboarding, listings and warehouse operations.'],
            ['name' => 'Bookings & Payments', 'slug' => 'bookings-payments', 'description' => 'Booking requests, offers, payments and confirmations.'],
            ['name' => 'LOGISTI Admin', 'slug' => 'logisti-admin', 'description' => 'Escalations and platform administration.'],
        ];

        $departmentIds = [];
        foreach ($departments as $department) {
            DB::table('departments')->updateOrInsert(
                ['tenant_id' => $tenantId, 'slug' => $department['slug']],
                ['tenant_id' => $tenantId, 'name' => $department['name'], 'description' => $department['description'], 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
            );
            $departmentIds[$department['slug']] = (int) DB::table('departments')
                ->where('tenant_id', $tenantId)->where('slug', $department['slug'])->value('id');
        }

        $agents = [
            ['name' => 'LOGISTI Support Admin', 'email' => 'support.admin@logisti.local', 'slug' => 'logisti-admin', 'supervisor' => true, 'admin' => true, 'password' => 'LogistiSupport123!'],
            ['name' => 'Customer Success Agent', 'email' => 'agent.customer@logisti.local', 'slug' => 'customer-success', 'supervisor' => false, 'admin' => false, 'password' => 'LogistiAgent123!'],
            ['name' => 'Supplier Operations Agent', 'email' => 'agent.supplier@logisti.local', 'slug' => 'supplier-operations', 'supervisor' => false, 'admin' => false, 'password' => 'LogistiAgent123!'],
            ['name' => 'Bookings & Payments Agent', 'email' => 'agent.bookings@logisti.local', 'slug' => 'bookings-payments', 'supervisor' => false, 'admin' => false, 'password' => 'LogistiAgent123!'],
        ];

        foreach ($agents as $agent) {
            DB::table('users')->updateOrInsert(
                ['email' => $agent['email']],
                [
                    'tenant_id' => $tenantId,
                    'name' => $agent['name'],
                    'password' => Hash::make($agent['password']),
                    'department_id' => $departmentIds[$agent['slug']] ?? null,
                    'presence' => 'online',
                    'capacity_limit' => $agent['supervisor'] ? 20 : 8,
                    'is_supervisor' => $agent['supervisor'],
                    'is_admin' => $agent['admin'],
                    'is_super_admin' => false,
                    'mode' => 'both',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('users')->whereIn('email', [
            'support.admin@logisti.local', 'agent.customer@logisti.local',
            'agent.supplier@logisti.local', 'agent.bookings@logisti.local',
        ])->delete();
        DB::table('departments')->whereIn('slug', ['customer-success', 'supplier-operations', 'bookings-payments', 'logisti-admin'])->delete();
    }
};
