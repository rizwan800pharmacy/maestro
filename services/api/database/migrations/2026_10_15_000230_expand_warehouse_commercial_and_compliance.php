<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->decimal('inbound_handling_fee', 14, 2)->default(0)->after('handling_fee');
            $table->decimal('outbound_handling_fee', 14, 2)->default(0)->after('inbound_handling_fee');
            $table->jsonb('security_features')->default('[]')->after('services');
            $table->jsonb('certifications')->default('[]')->after('security_features');
        });
        DB::table('warehouses')->update(['inbound_handling_fee' => DB::raw('handling_fee'), 'outbound_handling_fee' => DB::raw('handling_fee')]);
        DB::table('warehouses')->select('id', 'storage_type', 'security_24_7', 'fire_safety_system')->orderBy('id')->each(function ($warehouse): void {
            $security = array_values(array_filter([$warehouse->security_24_7 ? 'cctv' : null, $warehouse->security_24_7 ? 'access_control' : null, $warehouse->fire_safety_system ? 'fire_alarm' : null]));
            $certifications = array_values(array_filter(['civil_defence', in_array($warehouse->storage_type, ['cold', 'frozen'], true) ? 'haccp' : null]));
            DB::table('warehouses')->where('id', $warehouse->id)->update(['security_features' => json_encode($security), 'certifications' => json_encode($certifications)]);
        });
        $now = now();
        $groups = [
            'security_feature' => ['cctv' => 'CCTV surveillance', 'fire_alarm' => 'Fire alarm', 'burglar_alarm' => 'Burglar protection', 'access_control' => 'Controlled access', 'guarded_gate' => 'Guarded gate', 'perimeter_fence' => 'Perimeter fencing'],
            'certification' => ['civil_defence' => 'Civil Defence approval', 'haccp' => 'HACCP', 'iso_9001' => 'ISO 9001', 'iso_22000' => 'ISO 22000', 'gdp' => 'GDP', 'municipality_food' => 'Food authority approval', 'customs_bonded' => 'Customs bonded licence'],
        ];
        foreach ($groups as $group => $options) {
            foreach ($options as $key => $label) {
                DB::table('warehouse_options')->updateOrInsert(['group' => $group, 'key' => $key], ['public_id' => (string) str()->ulid(), 'label' => $label, 'active' => true, 'sort_order' => array_search($key, array_keys($options), true), 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        DB::table('warehouse_options')->whereIn('group', ['security_feature', 'certification'])->delete();
        Schema::table('warehouses', fn (Blueprint $table) => $table->dropColumn(['inbound_handling_fee', 'outbound_handling_fee', 'security_features', 'certifications']));
    }
};
