<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->string('key', 64)->primary();
            $table->string('name');
            $table->string('organization_type', 32)->nullable();
            $table->boolean('system')->default(true);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->string('role_key', 64);
            $table->string('permission_key', 100);
            $table->foreign('role_key')->references('key')->on('roles')->cascadeOnDelete();
            $table->foreign('permission_key')->references('key')->on('permissions')->cascadeOnDelete();
            $table->primary(['role_key', 'permission_key']);
        });

        $now = now();
        DB::table('permissions')->insert([
            ['key' => 'organization.read', 'name' => 'View organization', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'organization.team.manage', 'name' => 'Manage organization team', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'cms.content.read', 'name' => 'View CMS content', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'cms.content.write', 'name' => 'Create and edit CMS content', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'cms.content.review', 'name' => 'Review CMS content', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'cms.content.publish', 'name' => 'Publish CMS content', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('roles')->insert([
            ['key' => 'customer_owner', 'name' => 'Customer owner', 'organization_type' => 'customer', 'system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'customer_member', 'name' => 'Customer member', 'organization_type' => 'customer', 'system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'platform_admin', 'name' => 'Platform administrator', 'organization_type' => 'platform', 'system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'content_editor', 'name' => 'Content editor', 'organization_type' => 'platform', 'system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('role_permissions')->insert([
            ['role_key' => 'customer_owner', 'permission_key' => 'organization.read'],
            ['role_key' => 'customer_owner', 'permission_key' => 'organization.team.manage'],
            ['role_key' => 'customer_member', 'permission_key' => 'organization.read'],
            ['role_key' => 'platform_admin', 'permission_key' => 'organization.read'],
            ['role_key' => 'platform_admin', 'permission_key' => 'organization.team.manage'],
            ['role_key' => 'platform_admin', 'permission_key' => 'cms.content.read'],
            ['role_key' => 'platform_admin', 'permission_key' => 'cms.content.write'],
            ['role_key' => 'platform_admin', 'permission_key' => 'cms.content.review'],
            ['role_key' => 'platform_admin', 'permission_key' => 'cms.content.publish'],
            ['role_key' => 'content_editor', 'permission_key' => 'cms.content.read'],
            ['role_key' => 'content_editor', 'permission_key' => 'cms.content.write'],
        ]);

        Schema::table('memberships', function (Blueprint $table): void {
            $table->foreign('role_key')->references('key')->on('roles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('memberships', fn (Blueprint $table) => $table->dropForeign(['role_key']));
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
