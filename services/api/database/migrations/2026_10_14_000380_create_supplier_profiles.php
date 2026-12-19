<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('contact_name', 160);
            $table->string('contact_email');
            $table->string('contact_phone', 40)->nullable();
            $table->string('trade_license_number', 100)->nullable();
            $table->string('tax_registration_number', 100)->nullable();
            $table->string('onboarding_status', 32)->default('draft');
            $table->timestampTz('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('permissions')->insert(['key' => 'suppliers.manage', 'name' => 'Manage supplier organizations', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('role_permissions')->insert(['role_key' => 'platform_admin', 'permission_key' => 'suppliers.manage']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission_key', 'suppliers.manage')->delete();
        DB::table('permissions')->where('key', 'suppliers.manage')->delete();
        Schema::dropIfExists('supplier_profiles');
    }
};
