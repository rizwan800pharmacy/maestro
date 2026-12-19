<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insert(['key' => 'customers.manage', 'name' => 'Manage customer organizations', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'customers.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'customers.manage')->delete();
        DB::table('permissions')->where('key', 'customers.manage')->delete();
    }
};
