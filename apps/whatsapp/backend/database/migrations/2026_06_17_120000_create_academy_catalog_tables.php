<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('academy_courses')) {
            Schema::create('academy_courses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->string('name', 191);
                $table->string('code', 100)->nullable();
                $table->string('category', 100)->nullable();
                $table->string('level', 50)->nullable();
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_minutes')->default(0);
                $table->unsignedSmallInteger('capacity')->default(0);
                $table->string('default_location', 191)->nullable();
                $table->string('default_emirate', 100)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'active'], 'academy_courses_tenant_active_idx');
                $table->unique(['tenant_id', 'code'], 'academy_courses_tenant_code_unique');
                $table->unique(['tenant_id', 'name'], 'academy_courses_tenant_name_unique');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('academy_packages')) {
            Schema::create('academy_packages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('course_id')->nullable();
                $table->string('name', 191);
                $table->string('code', 100)->nullable();
                $table->text('description')->nullable();
                $table->string('category', 100)->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->char('currency', 3)->default('AED');
                $table->unsignedSmallInteger('duration_minutes')->default(0);
                $table->unsignedSmallInteger('capacity')->default(0);
                $table->string('location', 191)->nullable();
                $table->string('emirate', 100)->nullable();
                $table->string('venue_type', 100)->nullable();
                $table->string('meeting_point', 191)->nullable();
                $table->text('terms_and_conditions')->nullable();
                $table->string('whatsapp_cta_text', 191)->nullable();
                $table->string('image_path', 255)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'active'], 'academy_packages_tenant_active_idx');
                $table->unique(['tenant_id', 'code'], 'academy_packages_tenant_code_unique');
                $table->unique(['tenant_id', 'name'], 'academy_packages_tenant_name_unique');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('course_id')->references('id')->on('academy_courses')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_packages');
        Schema::dropIfExists('academy_courses');
    }
};
