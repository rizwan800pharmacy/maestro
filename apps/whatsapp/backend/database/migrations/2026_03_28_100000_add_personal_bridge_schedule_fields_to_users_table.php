<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'personal_bridge_enabled')) {
                $table->boolean('personal_bridge_enabled')
                    ->default(false)
                    ->after('mobile_number');
            }
            if (!Schema::hasColumn('users', 'personal_bridge_start_time')) {
                $table->time('personal_bridge_start_time')
                    ->nullable()
                    ->after('personal_bridge_enabled');
            }
            if (!Schema::hasColumn('users', 'personal_bridge_end_time')) {
                $table->time('personal_bridge_end_time')
                    ->nullable()
                    ->after('personal_bridge_start_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $dropColumns = [];
            if (Schema::hasColumn('users', 'personal_bridge_end_time')) {
                $dropColumns[] = 'personal_bridge_end_time';
            }
            if (Schema::hasColumn('users', 'personal_bridge_start_time')) {
                $dropColumns[] = 'personal_bridge_start_time';
            }
            if (Schema::hasColumn('users', 'personal_bridge_enabled')) {
                $dropColumns[] = 'personal_bridge_enabled';
            }

            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
