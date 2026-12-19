<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('academy_plans')) {
            Schema::create('academy_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('package_id')->nullable();
                $table->string('name', 191);
                $table->string('code', 100)->nullable();
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('sessions_count')->default(0);
                $table->unsignedSmallInteger('validity_days')->default(0);
                $table->decimal('price', 10, 2)->default(0);
                $table->char('currency', 3)->default('AED');
                $table->string('billing_cycle', 50)->default('one_time');
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'active'], 'academy_plans_tenant_active_idx');
                $table->unique(['tenant_id', 'code'], 'academy_plans_tenant_code_unique');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('package_id')->references('id')->on('academy_packages')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('academy_bookings')) {
            Schema::create('academy_bookings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->unsignedBigInteger('contact_id')->nullable();
                $table->unsignedBigInteger('sale_id')->nullable();
                $table->unsignedBigInteger('package_id')->nullable();
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->unsignedBigInteger('class_session_id')->nullable();
                $table->unsignedBigInteger('assigned_user_id')->nullable();
                $table->string('student_name', 191);
                $table->string('student_phone', 50)->nullable();
                $table->unsignedTinyInteger('age')->nullable();
                $table->string('guardian_name', 191)->nullable();
                $table->string('guardian_phone', 50)->nullable();
                $table->string('status', 50)->default('pending');
                $table->string('payment_status', 50)->default('unpaid');
                $table->date('booking_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status'], 'academy_bookings_tenant_status_idx');
                $table->index(['tenant_id', 'class_session_id'], 'academy_bookings_tenant_session_idx');
                $table->index(['tenant_id', 'payment_status'], 'academy_bookings_tenant_payment_idx');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('lead_id')->references('id')->on('crm_leads')->nullOnDelete();
                $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
                $table->foreign('sale_id')->references('id')->on('academy_sales')->nullOnDelete();
                $table->foreign('package_id')->references('id')->on('academy_packages')->nullOnDelete();
                $table->foreign('plan_id')->references('id')->on('academy_plans')->nullOnDelete();
                $table->foreign('class_session_id')->references('id')->on('class_sessions')->nullOnDelete();
                $table->foreign('assigned_user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('crm_lead_attributions')) {
            Schema::create('crm_lead_attributions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->unsignedBigInteger('contact_id')->nullable();
                $table->string('tracking_token', 100)->nullable();
                $table->string('source_channel', 50)->default('website');
                $table->string('source_platform', 100)->nullable();
                $table->string('campaign', 191)->nullable();
                $table->string('utm_source', 191)->nullable();
                $table->string('utm_medium', 191)->nullable();
                $table->string('utm_campaign', 191)->nullable();
                $table->string('utm_term', 191)->nullable();
                $table->string('utm_content', 191)->nullable();
                $table->string('gclid', 191)->nullable();
                $table->string('fbclid', 191)->nullable();
                $table->string('landing_url', 500)->nullable();
                $table->string('referrer_url', 500)->nullable();
                $table->string('whatsapp_prefill', 500)->nullable();
                $table->json('raw_payload_json')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'source_channel'], 'crm_attr_tenant_channel_idx');
                $table->index(['tenant_id', 'utm_source'], 'crm_attr_tenant_utm_source_idx');
                $table->unique(['tenant_id', 'tracking_token'], 'crm_attr_tenant_token_unique');
                $table->foreign('tenant_id')->references('id')->on('saas_tenants')->cascadeOnDelete();
                $table->foreign('lead_id')->references('id')->on('crm_leads')->nullOnDelete();
                $table->foreign('contact_id')->references('id')->on('contacts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_attributions');
        Schema::dropIfExists('academy_bookings');
        Schema::dropIfExists('academy_plans');
    }
};
