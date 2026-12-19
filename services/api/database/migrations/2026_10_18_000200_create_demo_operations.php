<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id(); $table->string('public_id', 26)->unique(); $table->string('code', 60)->unique();
            $table->enum('discount_type', ['fixed', 'percent']); $table->decimal('discount_value', 12, 2);
            $table->decimal('minimum_amount', 12, 2)->default(0); $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0); $table->dateTime('starts_at')->nullable(); $table->dateTime('expires_at')->nullable();
            $table->boolean('active')->default(true); $table->timestamps();
        });
        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->id(); $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete(); $table->foreignId('customer_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->decimal('amount', 12, 2); $table->timestamps(); $table->unique(['coupon_id', 'booking_id']);
        });
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id(); $table->string('public_id', 26)->unique(); $table->foreignId('booking_id')->constrained('bookings');
            $table->string('number', 60)->unique(); $table->decimal('subtotal', 12, 2); $table->decimal('tax_amount', 12, 2)->default(0); $table->decimal('total_amount', 12, 2);
            $table->string('currency', 3)->default('AED'); $table->enum('status', ['draft', 'issued', 'paid', 'void'])->default('issued'); $table->timestamps();
        });
        Schema::create('supplier_payouts', function (Blueprint $table): void {
            $table->id(); $table->string('public_id', 26)->unique(); $table->foreignId('booking_id')->constrained('bookings'); $table->foreignId('supplier_organization_id')->constrained('organizations');
            $table->decimal('gross_amount', 12, 2); $table->decimal('commission_amount', 12, 2)->default(0); $table->decimal('net_amount', 12, 2); $table->string('currency', 3)->default('AED');
            $table->enum('status', ['pending', 'approved', 'paid', 'reconciled'])->default('pending'); $table->string('reference', 80)->nullable(); $table->timestamps();
        });
        Schema::create('warehouse_availability', function (Blueprint $table): void {
            $table->id(); $table->string('public_id', 26)->unique(); $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete(); $table->date('date'); $table->decimal('reserved_capacity_sqm', 12, 2)->default(0); $table->decimal('available_capacity_sqm', 12, 2)->default(0); $table->timestamps(); $table->unique(['warehouse_id', 'date']);
        });
        Schema::create('supplier_documents', function (Blueprint $table): void {
            $table->id(); $table->string('public_id', 26)->unique(); $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete(); $table->string('name'); $table->string('type', 60); $table->string('url', 1000); $table->date('expires_at')->nullable(); $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending'); $table->text('notes')->nullable(); $table->timestamps();
        });
        Schema::create('home_banners', function (Blueprint $table): void {
            $table->id(); $table->string('public_id', 26)->unique(); $table->string('title'); $table->text('body')->nullable(); $table->string('image_url', 1000)->nullable(); $table->string('link_url', 1000)->nullable(); $table->unsignedInteger('sort_order')->default(0); $table->boolean('active')->default(true); $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['home_banners', 'supplier_documents', 'warehouse_availability', 'supplier_payouts', 'invoices', 'coupon_redemptions', 'coupons'] as $table) Schema::dropIfExists($table);
    }
};
