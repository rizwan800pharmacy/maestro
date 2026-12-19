<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('type', 40)->default('page');
            $table->string('status', 32)->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('published_version_id')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('page_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('locale', 10);
            $table->string('title');
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->jsonb('blocks');
            $table->jsonb('seo')->default('{}');
            $table->foreignId('created_by')->constrained('users');
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['page_id', 'version', 'locale']);
            $table->unique(['locale', 'slug']);
        });
        Schema::table('pages', fn (Blueprint $table) => $table->foreign('published_version_id')->references('id')->on('page_versions')->nullOnDelete());
        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('source_path')->unique();
            $table->string('destination_url');
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        Schema::table('pages', fn (Blueprint $table) => $table->dropForeign(['published_version_id']));
        Schema::dropIfExists('page_versions');
        Schema::dropIfExists('pages');
    }
};
