<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_installations', function (Blueprint $table): void {
            $table->string('installation_id', 191)->nullable()->after('user_id');
            $table->string('build_number', 32)->nullable();
            $table->unique(['user_id', 'installation_id']);
        });

        DB::table('platform_settings')->updateOrInsert(
            ['group' => 'mobile', 'key' => 'application'],
            ['value' => json_encode([
                'maintenance_mode' => false,
                'minimum_version' => ['ios' => '1.0.0', 'android' => '1.0.0'],
                'latest_version' => ['ios' => '1.0.0', 'android' => '1.0.0'],
                'store_url' => ['ios' => '', 'android' => ''],
                'update_message' => 'A newer LOGISTI app is available.',
                'force_update_message' => 'Please update LOGISTI to continue.',
            ]), 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        Schema::table('device_installations', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'installation_id']);
            $table->dropColumn(['installation_id', 'build_number']);
        });
        DB::table('platform_settings')->where(['group' => 'mobile', 'key' => 'application'])->delete();
    }
};
