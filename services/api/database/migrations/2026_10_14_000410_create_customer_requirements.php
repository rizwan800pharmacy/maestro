<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_requirements', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('title', 180);
            $table->string('emirate', 80);
            $table->string('city', 120)->nullable();
            $table->string('storage_type', 50);
            $table->decimal('required_capacity_sqm', 14, 2);
            $table->date('required_from')->nullable();
            $table->date('required_until')->nullable();
            $table->text('goods_description')->nullable();
            $table->text('handling_requirements')->nullable();
            $table->string('status', 32)->default('draft');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['customer_organization_id', 'status']);
            $table->index(['emirate', 'storage_type', 'status']);
        });

        $now = now();
        DB::table('permissions')->insert(['key' => 'enquiries.manage', 'name' => 'Manage customer enquiries', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'enquiries.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'enquiries.manage')->delete();
        DB::table('permissions')->where('key', 'enquiries.manage')->delete();
        Schema::dropIfExists('customer_requirements');
    }
};
