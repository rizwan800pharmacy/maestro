<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_contracts', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('customer_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignId('supplier_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('status', 32)->default('draft');
            $table->string('billing_frequency', 24)->default('monthly');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->decimal('recurring_amount', 14, 2)->default(0);
            $table->decimal('deposit_amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('AED');
            $table->unsignedSmallInteger('grace_days')->default(0);
            $table->unsignedSmallInteger('cancellation_notice_days')->default(30);
            $table->boolean('auto_renew')->default(false);
            $table->date('next_invoice_date')->nullable();
            $table->jsonb('terms')->default('{}');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['supplier_organization_id', 'status']);
            $table->index(['customer_organization_id', 'status']);
        });

        Schema::create('billing_invoices', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('contract_id')->constrained('booking_contracts')->restrictOnDelete();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->string('number', 60)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date');
            $table->string('status', 32)->default('draft');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('discount_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('amount_paid', 14, 2)->default(0);
            $table->string('currency', 3)->default('AED');
            $table->timestampTz('issued_at')->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->timestamps();
            $table->unique(['contract_id', 'period_start', 'period_end']);
            $table->index(['status', 'due_date']);
        });

        Schema::create('finance_ledger_entries', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained('booking_contracts')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('billing_invoices')->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('entry_type', 32);
            $table->string('direction', 16);
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('AED');
            $table->string('reference', 120)->nullable();
            $table->string('description', 500)->nullable();
            $table->jsonb('metadata')->default('{}');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'entry_type']);
            $table->index(['booking_id', 'created_at']);
            $table->index(['invoice_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_ledger_entries');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('booking_contracts');
    }
};
