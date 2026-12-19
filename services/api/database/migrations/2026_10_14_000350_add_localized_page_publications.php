<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_versions', function (Blueprint $table): void {
            $table->dropUnique(['locale', 'slug']);
            $table->index(['locale', 'slug']);
        });

        Schema::create('page_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('page_version_id')->constrained('page_versions')->restrictOnDelete();
            $table->string('locale', 10);
            $table->string('slug');
            $table->timestampTz('published_at');
            $table->foreignId('published_by')->constrained('users');
            $table->timestamps();
            $table->unique(['page_id', 'locale']);
            $table->unique(['locale', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_publications');
        Schema::table('page_versions', function (Blueprint $table): void {
            $table->dropIndex(['locale', 'slug']);
            $table->unique(['locale', 'slug']);
        });
    }
};
