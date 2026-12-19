<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table): void {
            $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name'); $table->string('provider'); $table->string('model')->nullable();
            $table->string('status')->default('draft'); $table->json('settings')->nullable(); $table->timestamps();
        });
        Schema::create('ai_agents', function (Blueprint $table): void {
            $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
            $table->string('name'); $table->string('slug'); $table->string('status')->default('draft');
            $table->text('system_prompt')->nullable(); $table->json('tool_config')->nullable(); $table->timestamps();
            $table->unique(['organization_id', 'slug']);
        });
        Schema::create('ai_knowledge_sources', function (Blueprint $table): void {
            $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title'); $table->string('source_type')->default('text'); $table->longText('content')->nullable();
            $table->string('status')->default('draft'); $table->json('metadata')->nullable(); $table->timestamps();
        });
        Schema::create('automation_workflows', function (Blueprint $table): void {
            $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name'); $table->string('slug'); $table->text('description')->nullable();
            $table->string('status')->default('draft'); $table->string('trigger_type')->default('manual');
            $table->json('definition')->nullable(); $table->foreignId('published_version_id')->nullable(); $table->timestamps();
            $table->unique(['organization_id', 'slug']);
        });
        Schema::create('automation_workflow_runs', function (Blueprint $table): void {
            $table->id(); $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('workflow_id')->constrained('automation_workflows')->cascadeOnDelete();
            $table->string('status')->default('queued'); $table->json('input')->nullable(); $table->json('output')->nullable(); $table->text('error')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_workflow_runs'); Schema::dropIfExists('automation_workflows');
        Schema::dropIfExists('ai_knowledge_sources'); Schema::dropIfExists('ai_agents'); Schema::dropIfExists('ai_providers');
    }
};
