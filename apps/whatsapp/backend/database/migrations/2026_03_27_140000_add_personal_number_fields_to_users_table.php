<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'personal_number')) {
                $table->boolean('personal_number')
                    ->default(false)
                    ->after('capacity_limit');
            }
            if (!Schema::hasColumn('users', 'mobile_number')) {
                $table->string('mobile_number', 30)
                    ->nullable()
                    ->after('personal_number');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            // Composite uniqueness by tenant for personal mobile number.
            // Null values are allowed.
            try {
                $table->unique(['tenant_id', 'mobile_number'], 'users_tenant_mobile_unique');
            } catch (\Throwable $e) {
                // no-op if index already exists
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            try {
                $table->dropUnique('users_tenant_mobile_unique');
            } catch (\Throwable $e) {
                // no-op
            }

            $dropColumns = [];
            if (Schema::hasColumn('users', 'mobile_number')) {
                $dropColumns[] = 'mobile_number';
            }
            if (Schema::hasColumn('users', 'personal_number')) {
                $dropColumns[] = 'personal_number';
            }
            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};

