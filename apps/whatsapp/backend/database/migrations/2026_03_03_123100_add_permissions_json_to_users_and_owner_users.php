<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'permissions_json')) {
                $table->json('permissions_json')->nullable()->after('is_super_admin');
            }
        });

        if (Schema::hasTable('owner_users')) {
            Schema::table('owner_users', function (Blueprint $table) {
                if (!Schema::hasColumn('owner_users', 'permissions_json')) {
                    $table->json('permissions_json')->nullable()->after('is_super_admin');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('owner_users') && Schema::hasColumn('owner_users', 'permissions_json')) {
            Schema::table('owner_users', function (Blueprint $table) {
                $table->dropColumn('permissions_json');
            });
        }

        if (Schema::hasColumn('users', 'permissions_json')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('permissions_json');
            });
        }
    }
};

