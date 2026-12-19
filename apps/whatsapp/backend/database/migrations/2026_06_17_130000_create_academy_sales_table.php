<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('academy_sales')) {
            Schema::create('academy_sales', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->unsignedBigInteger('contact_id')->nullable();
                $table->unsignedBigInteger('course_id')->nullable();
                $table->unsignedBigInteger('package_id')->nullable();
                $table->unsignedBigInteger('salesperson_user_id')->nullable();
                $table->string('stage', 50)->default('new');
                $table->string('status', 50)->default('open');
                $table->decimal('quoted_amount', 10, 2)->default(0);
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('final_amount', 10, 2)->default(0);
                $table->char('currency', 3)->default('AED');
                $table->date('quoted_at')->nullable();
                $table->date('closed_at')->nullable();
                $table->string('close_reason', 191)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'stage'], 'academy_sales_tenant_stage_idx');
                $table->index(['tenant_id', 'status'], 'academy_sales_tenant_status_idx');
                $table->index(['tenant_id', 'salesperson_user_id'], 'academy_sales_tenant_salesperson_idx');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('lead_id')->references('id')->on('crm_leads')->nullOnDelete();
                $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
                $table->foreign('course_id')->references('id')->on('academy_courses')->nullOnDelete();
                $table->foreign('package_id')->references('id')->on('academy_packages')->nullOnDelete();
                $table->foreign('salesperson_user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_sales');
    }
};
