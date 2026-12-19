<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('reference', 40)->unique();
            $table->foreignId('customer_requirement_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->unsignedInteger('revision')->default(1);
            $table->decimal('capacity_sqm', 14, 2);
            $table->decimal('rate', 14, 2);
            $table->string('rate_period', 20);
            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2);
            $table->string('currency', 3)->default('AED');
            $table->date('valid_until');
            $table->text('terms')->nullable();
            $table->string('status', 32)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_requirement_id', 'status']);
            $table->index(['supplier_organization_id', 'status']);
        });
        $now = now();
        DB::table('permissions')->insert(['key' => 'quotations.manage', 'name' => 'Manage quotations', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'quotations.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'quotations.manage')->delete();
        DB::table('permissions')->where('key', 'quotations.manage')->delete();
        Schema::dropIfExists('quotations');
    }
};
