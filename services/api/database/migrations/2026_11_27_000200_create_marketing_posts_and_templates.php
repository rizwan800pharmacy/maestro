<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('marketing_templates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name');
            $table->string('channel', 40);
            $table->string('subject')->nullable();
            $table->text('body');
            $table->jsonb('variables')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['channel', 'status']);
        });

        Schema::create('marketing_posts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('campaign_id')->nullable()->constrained('marketing_campaigns')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('marketing_templates')->nullOnDelete();
            $table->string('title');
            $table->string('channel', 40);
            $table->text('body');
            $table->string('subject')->nullable();
            $table->jsonb('media')->nullable();
            $table->timestampTz('scheduled_at')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['channel', 'status', 'scheduled_at']);
        });

        $now = now();
        DB::table('permissions')->insertOrIgnore([
            ['key' => 'marketing.posts.manage', 'name' => 'Manage marketing posts', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'marketing.templates.manage', 'name' => 'Manage marketing templates', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('role_permissions')->insertOrIgnore([
            ['role_key' => 'platform_admin', 'permission_key' => 'marketing.posts.manage'],
            ['role_key' => 'platform_admin', 'permission_key' => 'marketing.templates.manage'],
        ]);
    }

    public function down(): void
    {
        DB::table('role_permissions')->whereIn('permission_key', ['marketing.posts.manage', 'marketing.templates.manage'])->delete();
        DB::table('permissions')->whereIn('key', ['marketing.posts.manage', 'marketing.templates.manage'])->delete();
        Schema::dropIfExists('marketing_posts');
        Schema::dropIfExists('marketing_templates');
    }
};
