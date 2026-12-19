<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insert(['key' => 'cms.redirects.manage', 'name' => 'Manage website redirects', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'cms.redirects.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'cms.redirects.manage')->delete();
        DB::table('permissions')->where('key', 'cms.redirects.manage')->delete();
    }
};
