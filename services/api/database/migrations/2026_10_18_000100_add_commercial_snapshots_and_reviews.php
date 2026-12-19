<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table): void {
            $table->decimal('inbound_charge', 14, 2)->default(0)->after('subtotal');
            $table->decimal('outbound_charge', 14, 2)->default(0)->after('inbound_charge');
            $table->decimal('service_charges', 14, 2)->default(0)->after('outbound_charge');
            $table->decimal('other_charges', 14, 2)->default(0)->after('service_charges');
            $table->decimal('discount_amount', 14, 2)->default(0)->after('other_charges');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->decimal('rate', 14, 2)->default(0)->after('capacity_sqm');
            $table->string('rate_period', 20)->default('month')->after('rate');
            $table->decimal('subtotal', 14, 2)->default(0)->after('end_date');
            $table->decimal('inbound_charge', 14, 2)->default(0)->after('subtotal');
            $table->decimal('outbound_charge', 14, 2)->default(0)->after('inbound_charge');
            $table->decimal('service_charges', 14, 2)->default(0)->after('outbound_charge');
            $table->decimal('other_charges', 14, 2)->default(0)->after('service_charges');
            $table->decimal('discount_amount', 14, 2)->default(0)->after('other_charges');
            $table->decimal('tax_amount', 14, 2)->default(0)->after('discount_amount');
        });

        Schema::create('quotation_negotiations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('quotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('party', 20);
            $table->decimal('proposed_amount', 14, 2);
            $table->string('currency', 3)->default('AED');
            $table->text('message')->nullable();
            $table->string('status', 24)->default('pending');
            $table->timestamps();
            $table->index(['quotation_id', 'created_at']);
        });

        Schema::create('warehouse_reviews', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 160)->nullable();
            $table->text('comment')->nullable();
            $table->string('status', 24)->default('published');
            $table->timestamps();
            $table->index(['warehouse_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_reviews');
        Schema::dropIfExists('quotation_negotiations');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['rate', 'rate_period', 'subtotal', 'inbound_charge', 'outbound_charge', 'service_charges', 'other_charges', 'discount_amount', 'tax_amount']));
        Schema::table('quotations', fn (Blueprint $table) => $table->dropColumn(['inbound_charge', 'outbound_charge', 'service_charges', 'other_charges', 'discount_amount']));
    }
};
