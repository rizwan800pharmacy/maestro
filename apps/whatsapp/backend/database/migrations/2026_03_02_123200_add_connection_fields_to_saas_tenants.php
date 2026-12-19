<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saas_tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('saas_tenants', 'is_default')) {
                $table->boolean('is_default')->default(false)->after('status');
                $table->index('is_default');
            }

            if (!Schema::hasColumn('saas_tenants', 'db_mode')) {
                $table->enum('db_mode', ['shared', 'dedicated'])->default('shared')->after('locale');
            }
            if (!Schema::hasColumn('saas_tenants', 'db_host')) {
                $table->string('db_host')->nullable()->after('db_mode');
            }
            if (!Schema::hasColumn('saas_tenants', 'db_port')) {
                $table->unsignedSmallInteger('db_port')->nullable()->after('db_host');
            }
            if (!Schema::hasColumn('saas_tenants', 'db_name')) {
                $table->string('db_name')->nullable()->after('db_port');
            }
            if (!Schema::hasColumn('saas_tenants', 'db_user')) {
                $table->string('db_user')->nullable()->after('db_name');
            }
            if (!Schema::hasColumn('saas_tenants', 'db_password_enc')) {
                $table->text('db_password_enc')->nullable()->after('db_user');
            }
            if (!Schema::hasColumn('saas_tenants', 'db_options')) {
                $table->json('db_options')->nullable()->after('db_password_enc');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saas_tenants', function (Blueprint $table) {
            if (Schema::hasColumn('saas_tenants', 'db_options')) {
                $table->dropColumn('db_options');
            }
            if (Schema::hasColumn('saas_tenants', 'db_password_enc')) {
                $table->dropColumn('db_password_enc');
            }
            if (Schema::hasColumn('saas_tenants', 'db_user')) {
                $table->dropColumn('db_user');
            }
            if (Schema::hasColumn('saas_tenants', 'db_name')) {
                $table->dropColumn('db_name');
            }
            if (Schema::hasColumn('saas_tenants', 'db_port')) {
                $table->dropColumn('db_port');
            }
            if (Schema::hasColumn('saas_tenants', 'db_host')) {
                $table->dropColumn('db_host');
            }
            if (Schema::hasColumn('saas_tenants', 'db_mode')) {
                $table->dropColumn('db_mode');
            }
            if (Schema::hasColumn('saas_tenants', 'is_default')) {
                $table->dropIndex('saas_tenants_is_default_index');
                $table->dropColumn('is_default');
            }
        });
    }
};
