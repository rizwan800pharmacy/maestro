<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('provider', 30);
            $table->string('name');
            $table->string('provider_account_id')->nullable();
            $table->string('credential_reference');
            $table->string('status', 30)->default('active');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->unique(['provider', 'provider_account_id']);
        });
        Schema::create('social_posts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('page_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('status', 30)->default('draft');
            $table->timestampTz('scheduled_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('social_post_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('social_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->string('link_url', 2048)->nullable();
            $table->foreignId('media_asset_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_post_id')->nullable();
            $table->string('status', 30)->default('draft');
            $table->jsonb('metrics')->nullable();
            $table->timestamps();
            $table->unique(['social_post_id', 'social_account_id']);
        });
        Schema::create('social_publish_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('social_post_variant_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('attempt');
            $table->string('status', 30);
            $table->string('provider_request_id')->nullable();
            $table->text('error')->nullable();
            $table->jsonb('response')->nullable();
            $table->timestampTz('attempted_at');
            $table->unique(['social_post_variant_id', 'attempt']);
        });
        $now = now();
        $permissions = [['key' => 'social.accounts.manage', 'name' => 'Manage social accounts'], ['key' => 'social.posts.write', 'name' => 'Write social posts'], ['key' => 'social.posts.approve', 'name' => 'Approve social posts'], ['key' => 'social.posts.publish', 'name' => 'Publish social posts']];
        DB::table('permissions')->insert(array_map(fn ($p) => [...$p, 'created_at' => $now, 'updated_at' => $now], $permissions));
        DB::table('role_permissions')->insert(array_map(fn ($p) => ['role_key' => 'platform_admin', 'permission_key' => $p['key']], $permissions));
    }

    public function down(): void
    {
        Schema::dropIfExists('social_publish_attempts');
        Schema::dropIfExists('social_post_variants');
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('social_accounts');
        DB::table('role_permissions')->whereIn('permission_key', ['social.accounts.manage', 'social.posts.write', 'social.posts.approve', 'social.posts.publish'])->delete();
        DB::table('permissions')->whereIn('key', ['social.accounts.manage', 'social.posts.write', 'social.posts.approve', 'social.posts.publish'])->delete();
    }
};
