<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 40)->unique();
            $table->foreignId('quotation_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('customer_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignId('supplier_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->decimal('capacity_sqm', 14, 2);
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_amount', 14, 2);
            $table->string('currency', 3)->default('AED');
            $table->string('status', 32)->default('requested');
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_organization_id', 'status']);
            $table->index(['supplier_organization_id', 'status']);
            $table->index(['warehouse_id', 'start_date', 'end_date']);
        });
        $now = now();
        DB::table('permissions')->insert(['key' => 'bookings.manage', 'name' => 'Manage bookings', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'bookings.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'bookings.manage')->delete();
        DB::table('permissions')->where('key', 'bookings.manage')->delete();
        Schema::dropIfExists('bookings');
    }
};
