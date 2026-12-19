<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('marketing_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status', 30)->default('draft');
            $table->string('channel', 50)->default('website');
            $table->string('source', 120)->nullable();
            $table->string('medium', 120)->nullable();
            $table->string('content', 180)->nullable();
            $table->decimal('budget', 12, 2)->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->jsonb('settings')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['status', 'channel']);
        });

        Schema::table('marketing_forms', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->nullable()->after('created_by')->constrained('marketing_campaigns')->nullOnDelete();
        });

        DB::table('permissions')->insertOrIgnore([
            ['key' => 'marketing.campaigns.manage', 'name' => 'Manage marketing campaigns', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('role_permissions')->insertOrIgnore([
            ['role_key' => 'platform_admin', 'permission_key' => 'marketing.campaigns.manage'],
        ]);
    }

    public function down(): void
    {
        Schema::table('marketing_forms', fn (Blueprint $table) => $table->dropConstrainedForeignId('campaign_id'));
        DB::table('role_permissions')->where('permission_key', 'marketing.campaigns.manage')->delete();
        DB::table('permissions')->where('key', 'marketing.campaigns.manage')->delete();
        Schema::dropIfExists('marketing_campaigns');
    }
};
