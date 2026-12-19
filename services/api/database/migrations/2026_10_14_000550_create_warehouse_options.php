<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouse_options', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('group', 50);
            $table->string('key', 80);
            $table->string('label', 160);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['group', 'key']);
            $table->index(['group', 'active', 'sort_order']);
        });
        $now = now();
        $groups = [
            'storage_type' => ['ambient' => 'Ambient', 'cold' => 'Cold', 'frozen' => 'Frozen', 'open_yard' => 'Open yard', 'fulfilment' => 'Fulfilment'],
            'operation_type' => ['leasing' => 'Space leasing', 'logistics' => 'Managed logistics', 'both' => 'Both'],
            'storage_category' => ['cool' => 'Cool', 'frozen' => 'Frozen', 'bonded' => 'Bonded', 'high_value' => 'High value', 'pharmaceutical' => 'Pharmaceutical', 'open_yard' => 'Open yard', 'chemicals' => 'Chemicals', 'food_beverage' => 'Food & beverages', 'general_goods' => 'General goods'],
            'carrier_type' => ['bulk_break_bulk' => 'Bulk & break bulk', 'fcl_20_standard' => 'FCL 20ft standard', 'fcl_40_standard' => 'FCL 40ft standard', 'fcl_40_high_cube' => 'FCL 40ft high cube', 'fcl_20_refrigerated' => 'FCL 20ft refrigerated', 'fcl_40_refrigerated' => 'FCL 40ft refrigerated', 'lcl_total_cbm' => 'LCL by total CBM', 'lcl_total_kg' => 'LCL by total kg', 'lcl_unit_cbm' => 'LCL by unit CBM', 'lcl_unit_kg' => 'LCL by unit kg'],
            'service' => ['unload_20ft' => 'Unload 20ft container', 'unload_40ft' => 'Unload 40ft container', 'box_picking' => 'Box picking', 'palletizing' => 'Palletizing', 'wrapping' => 'Wrapping', 'transport' => 'Transport', 'cross_docking' => 'Cross docking'],
            'rate_period' => ['day' => 'Per day', 'week' => 'Per week', 'month' => 'Per month', 'year' => 'Per year'],
            'price_unit' => ['sqm' => 'Per sqm', 'sq_ft' => 'Per sq ft', 'pallet' => 'Per pallet', 'cbm' => 'Per CBM'],
            'area_unit' => ['sqm' => 'sqm', 'sq_ft' => 'sq ft'], 'height_unit' => ['meter' => 'metres', 'foot' => 'feet'],
            'emirate' => ['abu_dhabi' => 'Abu Dhabi', 'dubai' => 'Dubai', 'sharjah' => 'Sharjah', 'ajman' => 'Ajman', 'umm_al_quwain' => 'Umm Al Quwain', 'ras_al_khaimah' => 'Ras Al Khaimah', 'fujairah' => 'Fujairah'],
        ];
        foreach ($groups as $group => $options) {
            foreach ($options as $key => $label) {
                DB::table('warehouse_options')->insert(['public_id' => (string) str()->ulid(), 'group' => $group, 'key' => $key, 'label' => $label, 'sort_order' => array_search($key, array_keys($options), true), 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_options');
    }
};
