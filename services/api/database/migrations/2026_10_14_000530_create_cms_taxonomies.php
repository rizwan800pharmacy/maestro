<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('cms_tags', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });
        Schema::create('cms_category_page', function (Blueprint $table): void {
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cms_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['page_id', 'cms_category_id']);
        });
        Schema::create('cms_page_tag', function (Blueprint $table): void {
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cms_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['page_id', 'cms_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_page_tag');
        Schema::dropIfExists('cms_category_page');
        Schema::dropIfExists('cms_tags');
        Schema::dropIfExists('cms_categories');
    }
};
