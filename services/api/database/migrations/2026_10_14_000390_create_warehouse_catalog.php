<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('supplier_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('name', 180);
            $table->string('emirate', 80);
            $table->string('city', 120);
            $table->string('storage_type', 50);
            $table->decimal('total_capacity_sqm', 14, 2);
            $table->decimal('available_capacity_sqm', 14, 2);
            $table->decimal('indicative_rate', 14, 2)->nullable();
            $table->string('rate_period', 20)->default('month');
            $table->string('status', 32)->default('draft');
            $table->text('review_notes')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['supplier_organization_id', 'status']);
            $table->index(['emirate', 'storage_type', 'status']);
        });

        $now = now();
        DB::table('permissions')->insert(['key' => 'catalog.manage', 'name' => 'Manage warehouse catalog', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'catalog.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'catalog.manage')->delete();
        DB::table('permissions')->where('key', 'catalog.manage')->delete();
        Schema::dropIfExists('warehouses');
    }
};
