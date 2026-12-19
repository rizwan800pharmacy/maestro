<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->updateOrInsert(
            ['key' => 'platform.users.manage'],
            ['name' => 'Manage platform users and roles', 'created_at' => $now, 'updated_at' => $now]
        );

        $roles = [
            'platform_viewer' => 'Viewer',
            'platform_accounts' => 'Accounts',
            'platform_assistant' => 'Assistant',
        ];
        foreach ($roles as $key => $name) {
            DB::table('roles')->updateOrInsert(
                ['key' => $key],
                ['name' => $name, 'organization_type' => 'platform', 'system' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $allPermissions = DB::table('permissions')->pluck('key')->all();
        $rolePermissions = [
            'platform_admin' => $allPermissions,
            'platform_viewer' => array_values(array_filter($allPermissions, fn (string $key) => $key === 'organization.read' || $key === 'cms.content.read')),
            'platform_accounts' => array_values(array_filter($allPermissions, fn (string $key) => in_array($key, [
                'organization.read', 'customers.manage', 'suppliers.manage', 'enquiries.manage',
                'quotations.manage', 'bookings.manage', 'finance.manage',
            ], true))),
            'platform_assistant' => array_values(array_filter($allPermissions, fn (string $key) => in_array($key, [
                'organization.read', 'customers.manage', 'suppliers.manage', 'enquiries.manage',
                'quotations.manage', 'bookings.manage', 'catalog.manage', 'notifications.manage',
                'cms.content.read', 'cms.content.write', 'cms.media.manage', 'crm.leads.manage',
            ], true))),
        ];

        foreach ($rolePermissions as $role => $permissions) {
            foreach ($permissions as $permission) {
                DB::table('role_permissions')->updateOrInsert([
                    'role_key' => $role,
                    'permission_key' => $permission,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('role_permissions')->whereIn('role_key', ['platform_viewer', 'platform_accounts', 'platform_assistant'])->delete();
        DB::table('roles')->whereIn('key', ['platform_viewer', 'platform_accounts', 'platform_assistant'])->delete();
        DB::table('role_permissions')->where('permission_key', 'platform.users.manage')->delete();
        DB::table('permissions')->where('key', 'platform.users.manage')->delete();
    }
};
