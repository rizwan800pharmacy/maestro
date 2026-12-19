<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('academy_payments')) {
            Schema::create('academy_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('sale_id')->nullable();
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->unsignedBigInteger('contact_id')->nullable();
                $table->unsignedBigInteger('class_session_id')->nullable();
                $table->unsignedBigInteger('received_by_user_id')->nullable();
                $table->decimal('amount', 10, 2)->default(0);
                $table->char('currency', 3)->default('AED');
                $table->string('status', 50)->default('pending');
                $table->string('method', 50)->default('manual');
                $table->string('reference_no', 191)->nullable();
                $table->date('due_date')->nullable();
                $table->dateTime('received_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status'], 'academy_payments_tenant_status_idx');
                $table->index(['tenant_id', 'due_date'], 'academy_payments_tenant_due_date_idx');
                $table->index(['tenant_id', 'sale_id'], 'academy_payments_tenant_sale_idx');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('sale_id')->references('id')->on('academy_sales')->nullOnDelete();
                $table->foreign('lead_id')->references('id')->on('crm_leads')->nullOnDelete();
                $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
                $table->foreign('class_session_id')->references('id')->on('class_sessions')->nullOnDelete();
                $table->foreign('received_by_user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('academy_payments');
    }
};
