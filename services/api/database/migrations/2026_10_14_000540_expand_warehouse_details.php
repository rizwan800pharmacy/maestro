<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->decimal('clear_height', 10, 2)->nullable();
            $table->string('clear_height_unit', 10)->nullable();
            $table->decimal('warehouse_area', 14, 2)->nullable();
            $table->string('warehouse_area_unit', 10)->nullable();
            $table->decimal('open_storage_area', 14, 2)->nullable();
            $table->string('open_storage_area_unit', 10)->nullable();
            $table->string('operation_type', 20)->nullable();
            $table->string('price_unit', 20)->default('sqm');
            $table->decimal('handling_fee', 14, 2)->default(0);
            $table->decimal('other_charges', 14, 2)->default(0);
            $table->boolean('air_conditioned')->default(false);
            $table->string('address', 500)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->unsignedInteger('pallet_positions')->nullable();
            $table->unsignedSmallInteger('loading_docks')->nullable();
            $table->string('operating_hours', 120)->nullable();
            $table->boolean('fire_safety_system')->default(false);
            $table->boolean('security_24_7')->default(false);
            $table->boolean('backup_power')->default(false);
            $table->jsonb('storage_categories')->default('[]');
            $table->jsonb('carrier_types')->default('[]');
            $table->jsonb('services')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->dropColumn(['description', 'clear_height', 'clear_height_unit', 'warehouse_area', 'warehouse_area_unit', 'open_storage_area', 'open_storage_area_unit', 'operation_type', 'price_unit', 'handling_fee', 'other_charges', 'air_conditioned', 'address', 'latitude', 'longitude', 'contact_phone', 'pallet_positions', 'loading_docks', 'operating_hours', 'fire_safety_system', 'security_24_7', 'backup_power', 'storage_categories', 'carrier_types', 'services']);
        });
    }
};
