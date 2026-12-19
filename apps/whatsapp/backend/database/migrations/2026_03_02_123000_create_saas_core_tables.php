<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_tenants', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('status')->default('active');
            $table->string('timezone', 64)->default('Asia/Dubai');
            $table->string('locale', 16)->default('en');
            $table->timestamps();
        });

        Schema::create('saas_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('limits_json')->nullable();
            $table->timestamps();
        });

        Schema::create('saas_plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained('saas_plans')->cascadeOnDelete();
            $table->string('feature_key');
            $table->boolean('enabled')->default(false);
            $table->timestamps();

            $table->unique(['plan_id', 'feature_key']);
            $table->index(['feature_key', 'enabled']);
        });

        Schema::create('saas_tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('saas_tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('saas_plans')->cascadeOnDelete();
            $table->string('status')->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('billing_meta_json')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'starts_at', 'ends_at']);
        });

        Schema::create('saas_tenant_feature_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('saas_tenants')->cascadeOnDelete();
            $table->string('feature_key');
            $table->boolean('enabled')->default(false);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['tenant_id', 'feature_key']);
            $table->index(['feature_key', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_tenant_feature_overrides');
        Schema::dropIfExists('saas_tenant_subscriptions');
        Schema::dropIfExists('saas_plan_features');
        Schema::dropIfExists('saas_plans');
        Schema::dropIfExists('saas_tenants');
    }
};
