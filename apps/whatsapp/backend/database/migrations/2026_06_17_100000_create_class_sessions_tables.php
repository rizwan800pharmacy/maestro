<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('class_sessions')) {
            Schema::create('class_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('class_title', 191);
                $table->string('subject', 191)->nullable();
                $table->unsignedSmallInteger('duration_minutes')->default(0);
                $table->date('session_date');
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->string('location', 191)->nullable();
                $table->string('emirate', 100)->nullable();
                $table->string('staff_label', 191)->nullable();
                $table->unsignedTinyInteger('day_of_week')->nullable();
                $table->string('recurrence_rule', 191)->nullable();
                $table->date('recurrence_end_date')->nullable();
                $table->unsignedSmallInteger('capacity')->default(0);
                $table->string('status', 50)->default('scheduled');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'session_date'], 'class_sessions_tenant_date_idx');
                $table->index(['tenant_id', 'emirate', 'session_date'], 'class_sessions_tenant_emirate_date_idx');
                $table->index(['tenant_id', 'day_of_week', 'session_date'], 'class_sessions_tenant_day_date_idx');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('class_session_roster_entries')) {
            Schema::create('class_session_roster_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->foreignId('class_session_id')->constrained('class_sessions')->cascadeOnDelete();
                $table->string('student_name', 191);
                $table->string('student_phone', 50)->nullable();
                $table->unsignedTinyInteger('age')->nullable();
                $table->string('guardian_name', 191)->nullable();
                $table->string('guardian_phone', 50)->nullable();
                $table->boolean('social_media_flag')->default(false);
                $table->string('payment_status', 50)->default('unpaid');
                $table->string('payment_note', 191)->nullable();
                $table->text('remarks')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['tenant_id', 'class_session_id', 'sort_order'], 'class_session_roster_tenant_session_sort_idx');
                $table->index(['tenant_id', 'payment_status'], 'class_session_roster_tenant_payment_idx');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_session_roster_entries');
        Schema::dropIfExists('class_sessions');
    }
};
