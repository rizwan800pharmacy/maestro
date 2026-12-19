<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 60);
            $table->string('key', 100);
            $table->jsonb('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['group', 'key']);
        });

        Schema::create('backup_runs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('status', 32)->default('pending');
            $table->string('destination', 32);
            $table->string('path')->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('permissions')->insert(['key' => 'platform.settings.manage', 'name' => 'Manage platform settings', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'platform.settings.manage']);

        $defaults = [
            ['group' => 'backups', 'key' => 'configuration', 'value' => json_encode(['enabled' => false, 'driver' => 'local', 'schedule' => '0 2 * * *', 'retention_days' => 30, 'local_path' => 'storage/app/backups', 's3' => ['bucket' => null, 'region' => 'me-central-1', 'endpoint' => null, 'path_prefix' => 'backups', 'credential_reference' => null]])],
            ['group' => 'email', 'key' => 'configuration', 'value' => json_encode(['enabled' => true, 'provider' => 'smtp', 'from_address' => 'no-reply@logisti.ae', 'from_name' => 'LOGISTI', 'credential_reference' => 'env:MAIL_*'])],
            ['group' => 'notifications', 'key' => 'channels', 'value' => json_encode(['email' => true, 'sms' => false, 'whatsapp' => false, 'push' => false, 'in_app' => true])],
            ['group' => 'notifications', 'key' => 'providers', 'value' => json_encode(['sms' => ['provider' => null, 'credential_reference' => null], 'whatsapp' => ['provider' => 'meta_cloud', 'credential_reference' => null], 'push' => ['provider' => 'fcm_apns', 'credential_reference' => null]])],
            ['group' => 'features', 'key' => 'flags', 'value' => json_encode(['cms' => true, 'bookings' => false, 'payments' => false, 'supplier_portal' => false, 'mobile_push' => false, 'social_publishing' => false])],
        ];
        DB::table('platform_settings')->insert(array_map(fn (array $item) => [...$item, 'created_at' => $now, 'updated_at' => $now], $defaults));
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'platform.settings.manage')->delete();
        DB::table('permissions')->where('key', 'platform.settings.manage')->delete();
        Schema::dropIfExists('backup_runs');
        Schema::dropIfExists('platform_settings');
    }
};
