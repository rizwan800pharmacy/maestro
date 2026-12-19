<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('disk', 40);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64)->index();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt_text', 300)->nullable();
            $table->string('copyright_holder')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('media_usages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('media_asset_id')->constrained()->cascadeOnDelete();
            $table->string('resource_type', 80);
            $table->string('resource_id', 64);
            $table->string('field', 80);
            $table->timestamps();
            $table->unique(['media_asset_id', 'resource_type', 'resource_id', 'field']);
        });

        $now = now();
        DB::table('permissions')->insert(['key' => 'cms.media.manage', 'name' => 'Manage CMS media', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert([
            ['role_key' => 'platform_admin', 'permission_key' => 'cms.media.manage'],
            ['role_key' => 'content_editor', 'permission_key' => 'cms.media.manage'],
        ]);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'cms.media.manage')->delete();
        DB::table('permissions')->where('key', 'cms.media.manage')->delete();
        Schema::dropIfExists('media_usages');
        Schema::dropIfExists('media_assets');
    }
};
