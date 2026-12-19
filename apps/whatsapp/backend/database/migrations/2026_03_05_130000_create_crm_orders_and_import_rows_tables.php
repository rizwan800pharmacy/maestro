<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('crm_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('contact_id');
            $table->string('source_system', 64);
            $table->string('external_order_id', 191);
            $table->string('order_no', 191)->nullable();
            $table->string('status', 64)->nullable();
            $table->string('currency', 3)->default('AED');
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->timestamp('placed_at')->nullable();
            $table->json('payload_json')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'source_system', 'external_order_id'], 'crm_orders_tenant_source_external_unique');
            $table->index(['tenant_id', 'contact_id', 'placed_at'], 'crm_orders_tenant_contact_placed_idx');
            $table->index(['tenant_id', 'status'], 'crm_orders_tenant_status_idx');
            $table->foreign('contact_id')->references('id')->on('contacts')->cascadeOnDelete();
        });

        Schema::create('crm_order_import_rows', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('source_system', 64);
            $table->string('idempotency_key', 191);
            $table->string('external_order_id', 191)->nullable();
            $table->string('status', 32)->default('pending'); // pending|processed|failed
            $table->text('error_message')->nullable();
            $table->json('raw_payload');
            $table->json('normalized_payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'source_system', 'idempotency_key'], 'crm_order_import_rows_tenant_source_idem_unique');
            $table->index(['tenant_id', 'source_system', 'status'], 'crm_order_import_rows_tenant_source_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_order_import_rows');
        Schema::dropIfExists('crm_orders');
    }
};

