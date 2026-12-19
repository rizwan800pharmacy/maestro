<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insert([
            ['key' => 'supplier.portal.read', 'name' => 'View supplier portal', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'supplier.catalog.write', 'name' => 'Manage own warehouse catalog', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('roles')->insert(['key' => 'supplier_owner', 'name' => 'Supplier owner', 'organization_type' => 'supplier', 'system' => true, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert([
            ['role_key' => 'supplier_owner', 'permission_key' => 'organization.read'],
            ['role_key' => 'supplier_owner', 'permission_key' => 'organization.team.manage'],
            ['role_key' => 'supplier_owner', 'permission_key' => 'supplier.portal.read'],
            ['role_key' => 'supplier_owner', 'permission_key' => 'supplier.catalog.write'],
        ]);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('role_key', 'supplier_owner')->delete();
        DB::table('roles')->where('key', 'supplier_owner')->delete();
        DB::table('permissions')->whereIn('key', ['supplier.portal.read', 'supplier.catalog.write'])->delete();
    }
};
